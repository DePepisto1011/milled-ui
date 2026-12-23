/**
 * Milled – KI-Bausteine (Alpine-Komponenten)
 *
 * autoCollapse: Auf-/Zuklappen mit Gedächtnis (Reasoning, Agent Progress, Chat Tool).
 * approval:     Freigabe-Karte, die Fragen nacheinander stellt (Approval Card).
 *
 * Status-Wörter (ARCHITECTURE-CONTRACT 4.3): Prozess pending | running | done | error | skipped | awaiting-input (dazu stopped für
 * einen abgebrochenen Plan oder Denkvorgang), Dateien ready | uploading | done | error, Prompt ready | submitted | streaming | error.
 * Die Blade-Komponenten bilden alte Werte (complete, active, streaming, submitting …) auf diese Wörter ab; data-status trägt immer
 * das neue Wort.
 */
import { ATTACHMENT_ICONS, attachmentKind } from '../../lib/attachment.js';
import { formatFileSize, validateFiles } from '../../lib/calendar.js';
import { focusAfterHide } from '../../lib/focus.js';
import { boundValue } from '../../lib/forms.js';
import { t } from '../../lib/i18n.js';
import { onMorphed } from '../../lib/livewire.js';
import { bindHidden } from '../../lib/publish.js';
import { edgeActive, moveActive, typeahead, visibleOptions } from '../../lib/select-menu.js';
import { joinSpoken, levelsFromBytes, speechRecognitionClass, voiceErrorKey } from '../../lib/voice.js';

/**
 * Auf- und Zuklappen, das dem Status folgt.
 *
 * Der Server (z. B. Livewire) ändert nur data-status am Element. Wechselt der Status auf einen Wert aus collapseOn, klappt der
 * Block zu (der Lauf ist fertig, nur die Kopfzeile bleibt); wechselt er auf einen Wert aus openOn, klappt er auf.
 * Hat der Nutzer selbst auf- oder zugeklappt, bleibt seine Wahl bestehen: automatisch wird dann nichts mehr verändert.
 *
 * Mit collapseDelay (Millisekunden) klappt er erst nach dieser Zeit zu, damit man das Ergebnis noch kurz sieht; -1 = nie von selbst.
 * Liegt der Fokus gerade im Inhalt, wartet das Zuklappen, bis der Fokus ihn verlässt (focusout am Element: onFocusOut()).
 *
 * Mit announce sagt die Komponente jeden Statuswechsel einmal an (announcement, Text aus data-label am Element), z. B. wenn ein
 * Werkzeugaufruf auf Freigabe wartet oder fehlschlägt (Befund C6-56).
 *
 * @param {{open?: boolean, status?: string, collapseOn?: string[], openOn?: string[], collapseDelay?: number, announce?: boolean}} options
 */
export function autoCollapse({ open = false, status = '', collapseOn = [], openOn = [], collapseDelay = 0, announce = false } = {}) {
    return {
        open,
        status,
        announcement: '',
        userToggled: false,
        observer: null,
        timer: null,
        pendingCollapse: false,

        init() {
            this.observer = new MutationObserver(() => {
                const next = this.$el.dataset.status ?? '';
                if (next === this.status) {
                    return;
                }
                this.status = next;
                if (announce) {
                    this.announcement = this.$el.dataset.label ?? '';
                }
                this.cancelCollapse();
                if (this.userToggled) {
                    return;
                }
                if (collapseOn.includes(next)) {
                    if (collapseDelay < 0) {
                        return;
                    }
                    if (collapseDelay > 0) {
                        this.timer = setTimeout(() => this.tryCollapse(), collapseDelay);
                    } else {
                        this.tryCollapse();
                    }
                } else if (openOn.includes(next)) {
                    this.open = true;
                }
            });
            this.observer.observe(this.$el, { attributes: true, attributeFilter: ['data-status'] });
        },

        /** Gestoppt oder fehlgeschlagen: ein laufender Schritt darin gilt als unterbrochen (kein aria-current, Befund C6-11). */
        get interrupted() {
            return this.status === 'stopped' || this.status === 'error';
        },

        toggle() {
            this.userToggled = true;
            this.open = !this.open;
        },

        /** Zuklappen, sofern es noch gilt; liegt der Fokus im Inhalt, wird gewartet, damit er nie verschwindet. */
        tryCollapse() {
            this.timer = null;
            if (this.userToggled || !collapseOn.includes(this.status)) {
                return;
            }
            if (this.focusInside()) {
                this.pendingCollapse = true;
                return;
            }
            this.open = false;
        },

        cancelCollapse() {
            clearTimeout(this.timer);
            this.timer = null;
            this.pendingCollapse = false;
        },

        /** Der Fokus hat den Block verlassen: ein wartendes Zuklappen jetzt ausführen. */
        onFocusOut() {
            if (this.pendingCollapse) {
                this.$nextTick(() => this.tryCollapse());
            }
        },

        /** Steckt der Fokus in einem aufklappbaren Inhalt dieser Komponente? */
        focusInside() {
            if (typeof document === 'undefined') {
                return false;
            }
            const active = document.activeElement;
            return !!active && this.$el.contains(active) && !!active.closest('.milled-agent__content, .milled-reasoning__content, .milled-tool__content');
        },

        destroy() {
            this.observer?.disconnect();
            this.cancelCollapse();
        },
    };
}

/**
 * Welche Aufgabe ist die aktuelle? Die früheste laufende oder auf Freigabe wartende; eine laufende Aufgabe in einem gestoppten
 * oder fehlgeschlagenen Plan gilt als unterbrochen und zählt nicht.
 *
 * @param {string[]} statuses Zustände der Aufgaben in Reihenfolge
 * @param {string} runStatus Zustand des Plans
 * @returns {number} Index oder -1
 */
export function currentTaskIndex(statuses, runStatus) {
    const interrupted = runStatus === 'stopped' || runStatus === 'error';
    // requires-action und active sind die alten Wörter (Alias), falls fremdes Markup sie noch trägt
    return statuses.findIndex((status) => status === 'awaiting-input' || status === 'requires-action' || ((status === 'running' || status === 'active') && !interrupted));
}

/**
 * Ansagen aus einer Liste von Änderungen sammeln: jede geänderte Aufgabe einmal ("B: erledigt. C: läuft"), dazu der Status des
 * ganzen Plans, wenn er sich geändert hat. Unveränderte Werte schweigen.
 *
 * @param {{target: {dataset?: Record<string, string>, classList?: {contains: (name: string) => boolean}}, oldValue?: string|null}[]} records
 * @param {object} plan Wurzel des Plans (dataset.status, dataset.label)
 * @returns {string}
 */
export function progressAnnouncement(records, plan) {
    const parts = [];
    const seen = new Set();
    for (const record of records) {
        const target = record.target;
        if (!target?.dataset || seen.has(target) || record.oldValue === target.dataset.status) {
            continue;
        }
        if (target === plan) {
            seen.add(target);
            if (target.dataset.label) {
                parts.push(target.dataset.label);
            }
        } else if (target.classList?.contains('milled-agent__task')) {
            seen.add(target);
            parts.push(`${target.dataset.title}: ${target.dataset.label}`);
        }
    }
    return parts.join('. ');
}

/**
 * Agent Progress: wie autoCollapse, dazu kennt er die aktuelle Aufgabe (currentIndex; die Aufgaben binden aria-current="step"
 * per x-bind an isCurrent($el), damit es einen Livewire-Morph übersteht, Befund C6-19) und sagt Zustandsänderungen einmal an
 * ("Rechnungen prüfen: erledigt. Bericht schreiben: läuft"), auch die des ganzen Plans. Das erste Rendern bleibt still.
 */
export function agentProgress(options = {}) {
    const base = autoCollapse(options);
    return {
        ...base,
        announcement: '',
        currentIndex: -1,
        taskObserver: null,
        stopMorph: null,

        init() {
            base.init.call(this);
            this.markCurrent();
            this.taskObserver = new MutationObserver((records) => this.onChange(records));
            this.taskObserver.observe(this.$el, { subtree: true, childList: true, attributes: true, attributeFilter: ['data-status'], attributeOldValue: true });
            this.stopMorph = onMorphed(this.$el, () => this.markCurrent());
        },

        tasks() {
            return Array.from(this.$el.querySelectorAll('.milled-agent__task'));
        },

        /** Index der aktuellen Aufgabe neu bestimmen (die Bindung aria-current folgt). */
        markCurrent() {
            const tasks = this.tasks();
            this.currentIndex = currentTaskIndex(tasks.map((task) => task.dataset.status), this.$el.dataset.status ?? '');
        },

        /** Ist diese Aufgabe die aktuelle? (für x-bind:aria-current an jeder Aufgabe) */
        isCurrent(task) {
            return this.currentIndex >= 0 && this.tasks()[this.currentIndex] === task;
        },

        onChange(records) {
            this.markCurrent();
            const text = progressAnnouncement(records, this.$el);
            if (text !== '') {
                this.announcement = text;
            }
        },

        destroy() {
            base.destroy.call(this);
            this.taskObserver?.disconnect();
            this.stopMorph?.();
        },
    };
}

/**
 * Freigabe-Karte: Fragen nacheinander, je Frage eine Auswahl (eine oder mehrere Optionen) und optional ein eigener Text.
 * "Weiter" ist immer möglich, "Überspringen" lässt die Frage unbeantwortet. Nach der letzten Frage meldet das Ereignis
 * milled-approval { answers: { id: { selected: [...], custom: '…'|null } }, skipped: [ids] }.
 *
 * Weiter ist erst möglich, wenn eine Frage mit Optionen oder eigener Antwort beantwortet ist (choices); eine Frage ohne
 * Auswahl ist eine Freigabe und immer bestätigbar. Tastatur: 1 bis 9 wählt eine Option, Enter (auf einer Option oder im
 * Textfeld) und Strg/Cmd+Enter überall in der Karte sind "Weiter". Nach dem Weiterblättern springt der Fokus zur nächsten Frage.
 *
 * @param {{id: string, multiple?: boolean, choices?: boolean, skippable?: boolean, options?: string[]}[]} questions
 */
export function approval(questions = []) {
    return {
        index: 0,
        answers: {},
        custom: {},
        skipped: [],
        done: false,
        dismissed: false,

        init() {
            questions.forEach((q) => {
                this.answers[q.id] = q.multiple ? [] : '';
                this.custom[q.id] = '';
            });
        },

        get last() {
            return this.index >= questions.length - 1;
        },

        get current() {
            return questions[this.index] ?? {};
        },

        /** Darf die aktuelle Frage übersprungen werden? */
        get skippable() {
            return this.current.skippable !== false;
        },

        isAnswered(question) {
            if (!question || question.choices === false) {
                return true;
            }
            const picked = question.multiple ? (this.answers[question.id] ?? []).length > 0 : (this.answers[question.id] ?? '') !== '';
            return picked || (this.custom[question.id] ?? '').trim() !== '';
        },

        /** Weiter ist möglich: die Frage ist beantwortet oder eine reine Freigabe. */
        get canContinue() {
            return this.isAnswered(this.current);
        },

        /** Wie viele andere Fragen sind (bei der letzten Frage) unbeantwortet geblieben? */
        get skippedCount() {
            return questions.filter((q, i) => i !== this.index && (this.skipped.includes(q.id) || (q.choices !== false && !this.isAnswered(q)))).length;
        },

        /** Zur nächsten Frage; bei der letzten wird abgeschlossen. skip = Frage unbeantwortet lassen. */
        advance(skip = false) {
            const question = questions[this.index];
            if (skip && question) {
                this.skipped.push(question.id);
                this.answers[question.id] = question.multiple ? [] : '';
                this.custom[question.id] = '';
            }
            if (this.last) {
                // Die Fragen verschwinden mit dem fokussierten Knopf: der Fokus geht auf die Erfolgsmeldung (Befund C6-30)
                const restore = focusAfterHide(this.$el, () => this.$refs?.done);
                this.done = true;
                this.$dispatch('milled-approval', { answers: this.result(), skipped: [...this.skipped] });
                this.$nextTick(restore);
                return;
            }
            this.index++;
            this.$nextTick(() => this.focusCurrent());
        },

        /** Fokus auf die gewählte oder erste Option der gezeigten Frage. */
        focusCurrent() {
            const box = this.$el?.querySelector?.(`[data-question="${this.index}"]`);
            (box?.querySelector('input:checked') ?? box?.querySelector('input'))?.focus();
        },

        /** Eine Option per Position wählen (1 = erste). Gibt zurück, ob es sie gab. */
        pick(position) {
            const question = this.current;
            const value = (question.options ?? [])[position - 1];
            if (value === undefined) {
                return false;
            }
            if (question.multiple) {
                const list = this.answers[question.id];
                this.answers[question.id] = list.includes(value) ? list.filter((item) => item !== value) : [...list, value];
            } else {
                this.answers[question.id] = value;
            }
            return true;
        },

        onKey(event) {
            if (event.isComposing || event.defaultPrevented) {
                return;
            }
            const target = event.target;
            const typing = target?.tagName === 'TEXTAREA' || (target?.tagName === 'INPUT' && !['radio', 'checkbox'].includes(target.type));
            if (event.key === 'Enter' && (event.ctrlKey || event.metaKey || target?.tagName === 'INPUT')) {
                // Enter auf einer Option oder im Textfeld und Strg/Cmd+Enter überall: Weiter, sobald es möglich ist
                event.preventDefault();
                if (this.canContinue) {
                    this.advance(false);
                }
                return;
            }
            if (!typing && /^[1-9]$/.test(event.key) && !event.ctrlKey && !event.metaKey && !event.altKey && this.pick(Number(event.key))) {
                event.preventDefault();
            }
        },

        /** Woher der Fokus in die Karte kam: dorthin geht er nach dem Schließen zurück. */
        returnTo: null,

        onFocusIn(event) {
            const from = event?.relatedTarget;
            if (from && !this.$el.contains?.(from)) {
                this.returnTo = from;
            }
        },

        dismiss() {
            // Die ganze Karte verschwindet: Fokus zurück, woher er kam, sonst auf den nächsten fokussierbaren Vorfahren (C6-30)
            const restore = focusAfterHide(this.$el, [() => this.returnTo, () => this.$el.parentElement?.closest?.('[tabindex]')]);
            this.dismissed = true;
            this.$dispatch('milled-approval-dismiss', {});
            this.$nextTick(restore);
        },

        result() {
            const out = {};
            questions.forEach((q) => {
                if (this.skipped.includes(q.id)) {
                    return;
                }
                const selected = q.multiple ? [...this.answers[q.id]] : (this.answers[q.id] ? [this.answers[q.id]] : []);
                const custom = (this.custom[q.id] ?? '').trim();
                out[q.id] = { selected, custom: custom || null };
            });
            return out;
        },
    };
}

/** Höhe der weichen Ränder des Verlaufs (= scroll-padding-block in ai.css, damit Fokusringe am Rand nicht verdeckt werden). */
export const CONVERSATION_FADE = 'var(--milled-space-6)';

/** Selektor für Inhalt, der gerade entsteht (macht den Verlauf aria-busy). */
export const CONVERSATION_BUSY_SELECTOR = '[aria-busy="true"], .milled-tool[data-status="pending"]';

/**
 * Unterhaltung mit "Stick to bottom": Neue Nachrichten und wachsende Antworten halten den Verlauf unten, solange der Nutzer
 * nicht nach oben gescrollt hat. Scrollt er weg, erscheint ein Knopf "Nach unten". Auch von außen auslösbar:
 * window.dispatchEvent(new CustomEvent('milled-conversation-scroll')), z. B. wenn der Nutzer eine Nachricht sendet.
 *
 * Refs: viewport (scrollender Bereich), content (Inhalt, wird auf Änderungen beobachtet).
 *
 * Oben und unten blenden weiche Ränder aus, sobald dort noch Inhalt verborgen ist (CSS-Variablen --milled-fade-top und -bottom,
 * gebunden per x-bind:style an fades, damit sie einen Livewire-Morph überstehen, Befund C6-64).
 *
 * Screenreader: Der Verlauf ist role="log". Solange darin eine Antwort entsteht (ein Nachfahre mit aria-busy="true", z. B.
 * <milled:markdown streaming> oder <milled:reasoning status="running">, oder ein Werkzeugaufruf mit status pending), ist er selbst
 * aria-busy, damit Screenreader die wachsende Antwort nicht stückweise ansagen (Befund C6-07). Das Prop busy (data-busy) setzt
 * aria-busy zusätzlich von Hand.
 *
 * @param {{threshold?: number, initial?: 'instant'|'smooth', resize?: 'instant'|'smooth'}} options
 *   threshold: so nah (px) am Ende gilt der Verlauf als "unten"; initial: Scrollen beim ersten Anzeigen; resize: Scrollen, wenn
 *   unten Inhalt dazukommt (weich ruckelt bei schnell wachsenden Antworten leicht, deshalb ist sofort der Standard)
 */
export function conversation({ threshold = 64, initial = 'instant', resize = 'instant' } = {}) {
    return {
        atBottom: true,
        scrolling: false,
        mutations: null,
        resizes: null,
        timer: null,
        stopMorph: null,
        /** weiche Ränder (CSS-Werte) */
        fades: { '--milled-fade-top': '0px', '--milled-fade-bottom': '0px' },
        /** aria-busy des Verlaufs: von Hand (data-busy) oder weil gerade eine Antwort entsteht */
        busy: false,

        init() {
            this.scrollToBottom(initial === 'smooth');
            this.updateFades();
            this.updateBusy();
            const follow = () => {
                if (this.atBottom) {
                    this.scrollToBottom(resize === 'smooth');
                }
                this.updateFades();
                this.updateBusy();
            };
            this.mutations = new MutationObserver(follow);
            this.mutations.observe(this.$refs.content, { childList: true, subtree: true, characterData: true, attributes: true, attributeFilter: ['aria-busy', 'data-status'] });
            if (typeof ResizeObserver !== 'undefined') {
                this.resizes = new ResizeObserver(follow);
                this.resizes.observe(this.$refs.content);
            }
            this.stopMorph = onMorphed(this.$el, () => this.updateBusy());
        },

        /** Weiche Ränder nur dort, wo oberhalb oder unterhalb noch Inhalt liegt. */
        updateFades() {
            const el = this.$refs.viewport;
            if (!el) {
                return;
            }
            const overflowing = el.scrollHeight > el.clientHeight + 1;
            const top = overflowing && el.scrollTop > 1 ? CONVERSATION_FADE : '0px';
            const bottom = overflowing && el.scrollHeight - el.scrollTop - el.clientHeight > 1 ? CONVERSATION_FADE : '0px';
            if (top !== this.fades['--milled-fade-top'] || bottom !== this.fades['--milled-fade-bottom']) {
                this.fades = { '--milled-fade-top': top, '--milled-fade-bottom': bottom };
            }
        },

        /** aria-busy neu bestimmen: Prop busy (data-busy am Verlauf) oder entstehender Inhalt. */
        updateBusy() {
            const manual = this.$refs.viewport?.dataset?.busy === 'true';
            const growing = !!this.$refs.content?.querySelector?.(CONVERSATION_BUSY_SELECTOR);
            this.busy = manual || growing;
        },

        /** Knopf "Nach unten": er blendet sich danach selbst aus, der Fokus geht auf den Verlauf (Befund C6-64). */
        jumpToBottom() {
            const restore = focusAfterHide(this.$refs.scroll, this.$refs.viewport, { preventScroll: true });
            this.scrollToBottom();
            this.$nextTick(restore);
        },

        onScroll() {
            this.updateFades();
            if (this.scrolling) {
                return;
            }
            const el = this.$refs.viewport;
            this.atBottom = el.scrollHeight - el.scrollTop - el.clientHeight <= threshold;
        },

        /** Nach unten springen; smooth = weich scrollen (bei "Bewegung reduzieren" immer sofort). */
        scrollToBottom(smooth = true) {
            const el = this.$refs.viewport;
            const reduced = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
            this.atBottom = true;
            this.scrolling = true;
            el.scrollTo({ top: el.scrollHeight, behavior: smooth && !reduced ? 'smooth' : 'auto' });
            clearTimeout(this.timer);
            this.timer = setTimeout(() => {
                this.scrolling = false;
            }, smooth && !reduced ? 450 : 30);
        },

        destroy() {
            this.mutations?.disconnect();
            this.resizes?.disconnect();
            this.stopMorph?.();
            clearTimeout(this.timer);
        },
    };
}

/**
 * Anhang-Stapel (<milled:chat-attachment-group stack>): Ein Klick auf den Stapel öffnet die Liste, "Einklappen" legt sie
 * zusammen. Beide Knöpfe blenden sich dabei selbst aus; der Fokus geht deshalb auf "Einklappen" bzw. zurück auf den Stapel
 * (Befund C6-44). Die Anzahl zählt der Server (Prop count); ohne count zählt die Komponente die Anhänge und zählt nach jedem
 * Livewire-Update neu. Solange der Stapel zu ist, sind die Anhänge inert (ihre Knöpfe lägen unter dem Stapel-Knopf, C6-43).
 *
 * Refs: items (Wrapper der Anhänge), toggle (Stapel-Knopf), collapse (Einklappen).
 *
 * @param {{count?: number|null}} options
 */
export function attachmentGroup({ count = null } = {}) {
    return {
        open: false,
        count: count ?? 0,
        stopMorph: null,

        init() {
            if (count === null) {
                this.recount();
                this.stopMorph = onMorphed(this.$el, () => this.recount());
            }
        },

        recount() {
            this.count = this.$refs.items?.querySelectorAll?.('.milled-attach').length ?? 0;
        },

        expand() {
            const restore = focusAfterHide(this.$refs.toggle, [() => this.$refs.collapse, () => this.$refs.items?.querySelector?.('button, a[href]')]);
            this.open = true;
            this.$nextTick(restore);
        },

        collapse() {
            const restore = focusAfterHide(this.$refs.collapse, this.$refs.toggle);
            this.open = false;
            this.$nextTick(restore);
        },

        destroy() {
            this.stopMorph?.();
        },
    };
}

/**
 * Ein Anhang (<milled:chat-attachment>): meldet Entfernen und Wiederholen als Ereignis. Entfernt der Server den Anhang danach,
 * geht der Fokus auf den nächsten Anhang, sonst auf den vorigen, sonst auf die Textfläche eines umgebenden Eingabefelds
 * (Befund C6-44/C6-40); sonst bliebe er auf <body>.
 */
export function attachment() {
    return {
        restore: null,

        remove(name) {
            const siblings = (direction) => {
                let node = this.$el[direction];
                while (node && !node.classList?.contains('milled-attach')) {
                    node = node[direction];
                }
                return node?.querySelector?.('.milled-attach__actions button, .milled-attach__actions a[href]') ?? null;
            };
            const next = siblings('nextElementSibling');
            const previous = siblings('previousElementSibling');
            const field = this.$el.closest?.('.milled-prompt-input')?.querySelector?.('textarea') ?? null;
            this.restore = focusAfterHide(this.$el, [next, previous, field]);
            this.$dispatch('milled-attachment-remove', { name });
        },

        retry(name) {
            this.$dispatch('milled-attachment-retry', { name });
        },

        destroy() {
            this.restore?.();
        },
    };
}

/** Unter dieser Dauer (ms) gilt ein Druck auf den Mikrofon-Knopf als Antippen (Umschalter) statt als Halten. */
export const VOICE_TAP_MS = 300;

/**
 * Eingabefeld für Chats: wachsende Textfläche, Senden mit Enter, Anhänge (Dateiwahl, Ziehen, Einfügen) und optional eine
 * Warteschlange, solange eine Antwort läuft.
 *
 * Ereignisse (an window, mit detail):
 *   milled-prompt-submit  { text, files, queued }   Nachricht senden (queued = aus der Warteschlange)
 *   milled-prompt-queue   { text, files }           Nachricht in die Warteschlange gelegt (nur mit queue)
 *   milled-prompt-stop    {}                        Stoppen gedrückt
 * Von außen: milled-prompt { text } füllt das Feld (z. B. Vorschläge aus prompt-suggestion).
 * Liegt das Eingabefeld in einem <form>, wird dieses zusätzlich abgeschickt (requestSubmit) und das Feld nicht selbst geleert:
 * das entscheidet dann der Server (Livewire setzt die Eigenschaft zurück). Ohne Formular leert Milled das Feld selbst.
 *
 * Status (data-status, vom Server): ready | submitted | streaming | error (submitting gilt als submitted).
 *
 * Spracheingabe (voice): Der Mikrofon-Knopf neben Senden nimmt auf, solange er gedrückt ist (auch Leertaste/Enter gehalten);
 * ein kurzes Antippen (unter 300 ms) schaltet die Aufnahme dagegen ein, ein zweites aus (Befund C6-37). Der erkannte Text
 * erscheint live im Feld und bleibt danach stehen. Ereignisse an window:
 *   milled-prompt-voice-start {}  Aufnahme beginnt;  milled-prompt-voice-end { text }  Aufnahme beendet (text = erkannter Text)
 *
 * Livewire: Höhe der Textfläche (fieldStyle) und Wellenanzeige (meterLive) sind gebundener Zustand und überstehen einen Morph
 * (Befunde C6-17, C6-18); nach einem Morph wird die Höhe neu gemessen.
 *
 * Refs: field (textarea), picker (versteckte Dateiwahl), send (Bereich mit Senden/Stoppen), files, queue, wave.
 *
 * @param {{submitOnEnter?: boolean, maxRows?: number, accept?: string, maxFiles?: number, maxSize?: number, queue?: boolean, voice?: boolean, voiceLang?: string, kinds?: Record<string, string>}} options
 *   kinds: Typnamen je Dateiart (z. B. { pdf: 'PDF-Dokument' }) für die Anhänge im Feld
 */
export function promptInput({ submitOnEnter = true, maxRows = 8, accept = '', maxFiles = 0, maxSize = 0, queue = false, voice = false, voiceLang = '', kinds = {} } = {}) {
    let queueId = 0;
    return {
        text: '',
        files: [],
        errors: [],
        queued: [],
        status: 'ready',
        dragging: false,
        observer: null,
        stopMorph: null,
        /** gebundene Höhe der Textfläche */
        fieldStyle: {},
        /** Spracheingabe: wird gerade aufgenommen / gibt es sie im Browser / misst die Welle den Pegel */
        listening: false,
        voiceSupported: false,
        meterLive: false,
        recognition: null,
        spokenBase: '',
        meter: null,
        pressedAt: 0,
        latched: false,
        ignoreRelease: false,

        init() {
            this.status = this.readStatus();
            this.voiceSupported = voice && speechRecognitionClass(window) !== null;
            this.text = this.$refs.field.value;
            this.$nextTick(() => this.resize());
            // Der Server ändert nur data-status; danach läuft eine wartende Nachricht von selbst los. Verschwindet dabei der
            // fokussierte Senden- oder Stoppen-Knopf, geht der Fokus in die Textfläche (Befund C6-35).
            this.observer = new MutationObserver(() => {
                const before = this.status;
                const restore = focusAfterHide(this.$refs.send, this.$refs.field);
                this.status = this.readStatus();
                this.$nextTick(restore);
                if (before !== 'ready' && this.status === 'ready' && this.queued.length > 0) {
                    const next = this.queued.shift();
                    this.$dispatch('milled-prompt-submit', { text: next.text, files: next.files, queued: true });
                }
            });
            this.observer.observe(this.$el, { attributes: true, attributeFilter: ['data-status'] });
            this.stopMorph = onMorphed(this.$el, () => {
                this.text = this.$refs.field.value;
                this.resize();
            });
        },

        /** Status vom Server; das alte Wort submitting gilt als submitted. */
        readStatus() {
            const status = this.$el.dataset.status || 'ready';
            return status === 'submitting' ? 'submitted' : status;
        },

        get busy() {
            return this.status === 'streaming' || this.status === 'submitted';
        },

        get hasContent() {
            return this.text.trim() !== '' || this.files.length > 0;
        },

        /** Der Sendeknopf ist aktiv: Inhalt vorhanden und (nicht beschäftigt oder Warteschlange erlaubt). */
        get canSend() {
            return this.hasContent && (this.status === 'ready' || this.status === 'error' || (queue && this.status === 'streaming'));
        },

        /** Statt Senden Stoppen zeigen: es läuft eine Antwort und es gibt nichts Neues zu senden. */
        get showStop() {
            return this.status === 'streaming' && !this.hasContent;
        },

        onInput() {
            this.text = this.$refs.field.value;
            this.resize();
        },

        /** Höhe an den Text anpassen, höchstens maxRows Zeilen. Der Wert steht im gebundenen fieldStyle (übersteht den Morph). */
        resize() {
            const field = this.$refs.field;
            if (!field?.style) {
                return;
            }
            field.style.height = 'auto';
            const style = getComputedStyle(field);
            const line = parseFloat(style.lineHeight) || 24;
            const padding = (parseFloat(style.paddingTop) || 0) + (parseFloat(style.paddingBottom) || 0);
            const limit = line * maxRows + padding;
            const next = { height: `${Math.min(field.scrollHeight, limit)}px`, overflowY: field.scrollHeight > limit ? 'auto' : 'hidden' };
            // Sofort setzen (die Bindung greift erst im nächsten Takt und nur bei geändertem Wert) und als Zustand merken
            field.style.height = next.height;
            field.style.overflowY = next.overflowY;
            this.fieldStyle = next;
        },

        onKeydown(event) {
            // IME: Safari meldet das Enter, das eine Komposition beendet, mit isComposing=false und keyCode 229 (Befund C6-38)
            if (event.key !== 'Enter' || event.isComposing || event.keyCode === 229) {
                return;
            }
            const modifier = event.ctrlKey || event.metaKey;
            // Auf Touch-Tastaturen ist Enter ein Zeilenumbruch, gesendet wird mit dem Knopf
            if (!modifier && window.matchMedia?.('(pointer: coarse)').matches) {
                return;
            }
            if ((submitOnEnter && !event.shiftKey) || (!submitOnEnter && modifier)) {
                event.preventDefault();
                this.submit();
            }
        },

        submit() {
            if (!this.canSend) {
                return;
            }
            const restore = focusAfterHide(this.$refs.send, this.$refs.field);
            const payload = { text: this.text.trim(), files: [...this.files] };
            if (queue && this.status === 'streaming') {
                this.queued.push({ ...payload, id: ++queueId });
                this.$dispatch('milled-prompt-queue', payload);
                this.clear();
                this.$nextTick(restore);
                return;
            }
            this.$dispatch('milled-prompt-submit', { ...payload, queued: false });
            const form = this.$el.closest('form');
            if (form) {
                form.requestSubmit();
            } else {
                this.clear();
            }
            this.$nextTick(restore);
        },

        stop() {
            this.$dispatch('milled-prompt-stop', {});
        },

        clear() {
            this.$refs.field.value = '';
            this.text = '';
            this.files = [];
            this.syncPicker();
            this.resize();
            this.$refs.field.dispatchEvent(new Event('input', { bubbles: true }));
        },

        /** Text von außen einsetzen (z. B. angeklickter Vorschlag) und das Feld fokussieren. */
        fill(text) {
            this.$refs.field.value = text;
            this.$refs.field.dispatchEvent(new Event('input', { bubbles: true }));
            this.$refs.field.focus();
            this.$refs.field.setSelectionRange(text.length, text.length);
        },

        // ----- Spracheingabe: gedrückt halten = aufnehmen, loslassen = fertig; kurz antippen = ein/aus -----

        /** Knopf gedrückt (Zeiger, Leertaste oder Enter). Läuft eine angetippte Aufnahme, beendet der Druck sie. */
        pressVoice(event) {
            if (this.listening && this.latched) {
                this.latched = false;
                this.ignoreRelease = true;
                this.stopVoice();
                return;
            }
            this.pressedAt = Date.now();
            this.startVoice(event);
        },

        /** Knopf losgelassen: nach kurzem Antippen läuft die Aufnahme weiter (Umschalter), nach Halten endet sie. */
        releaseVoice() {
            if (this.ignoreRelease) {
                this.ignoreRelease = false;
                return;
            }
            if (!this.listening) {
                return;
            }
            if (Date.now() - this.pressedAt < VOICE_TAP_MS) {
                this.latched = true;
                return;
            }
            this.stopVoice();
        },

        startVoice(event) {
            const Recognition = speechRecognitionClass(window);
            if (!this.voiceSupported || this.listening || !Recognition) {
                return;
            }
            // Auch wenn der Zeiger beim Loslassen woanders steht, soll das Loslassen den Knopf erreichen
            event?.currentTarget?.setPointerCapture?.(event.pointerId);
            this.errors = [];
            this.spokenBase = this.$refs.field.value;
            const recognition = new Recognition();
            recognition.lang = voiceLang || document.documentElement.lang || navigator.language || 'de-DE';
            recognition.interimResults = true;
            recognition.continuous = true;
            recognition.onresult = (result) => {
                const spoken = Array.from(result.results, (entry) => entry[0].transcript).join(' ');
                this.setFieldText(joinSpoken(this.spokenBase, spoken));
            };
            recognition.onerror = (failure) => {
                const key = voiceErrorKey(failure.error);
                if (key) {
                    this.errors = [t(key)];
                }
            };
            recognition.onend = () => {
                this.listening = false;
                this.latched = false;
                this.stopMeter();
                this.recognition = null;
                this.$dispatch('milled-prompt-voice-end', { text: this.$refs.field.value.slice(this.spokenBase.length).trim() });
            };
            this.recognition = recognition;
            this.listening = true;
            this.startMeter();
            this.$dispatch('milled-prompt-voice-start', {});
            try {
                recognition.start();
            } catch {
                this.listening = false;
                this.recognition = null;
            }
        },

        /** Aufnahme beenden; was bis dahin erkannt wurde, bleibt im Feld. */
        stopVoice() {
            this.latched = false;
            this.recognition?.stop();
        },

        /**
         * Wellenanzeige: misst den Mikrofonpegel und setzt ihn je Balken als --level (0–1). Ohne Mikrofonzugriff
         * bleibt die Anzeige ruhig (meterLive = false), die Aufnahme läuft trotzdem. Die Welle trägt wire:ignore, damit Livewire
         * die Pegel nicht löscht; data-live ist an meterLive gebunden.
         */
        async startMeter() {
            const wave = this.$refs.wave;
            const bars = wave ? Array.from(wave.children) : [];
            const Context = window.AudioContext ?? window.webkitAudioContext;
            if (bars.length === 0 || !Context || !navigator.mediaDevices?.getUserMedia) {
                return;
            }
            const session = { stopped: false };
            this.meter = session;
            try {
                const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
                if (session.stopped) {
                    stream.getTracks().forEach((track) => track.stop());
                    return;
                }
                const context = new Context();
                const analyser = context.createAnalyser();
                analyser.fftSize = 128;
                analyser.smoothingTimeConstant = 0.6;
                context.createMediaStreamSource(stream).connect(analyser);
                const bytes = new Uint8Array(analyser.frequencyBinCount);
                this.meterLive = true;
                const draw = () => {
                    if (session.stopped) {
                        return;
                    }
                    analyser.getByteFrequencyData(bytes);
                    // Symmetrisch: Mitte = tiefe Töne (am lautesten), zu den Rändern hin höhere, dazu eine glockenförmige Hüllkurve
                    const center = (bars.length - 1) / 2;
                    const half = levelsFromBytes(bytes, Math.ceil(bars.length / 2));
                    bars.forEach((bar, index) => {
                        const distance = Math.abs(index - center);
                        const envelope = Math.cos((distance / (center + 1)) * (Math.PI / 2)) ** 1.5;
                        bar.style.setProperty('--level', (half[Math.floor(distance)] * envelope * 0.9).toFixed(3));
                    });
                    session.frame = requestAnimationFrame(draw);
                };
                session.cleanup = () => {
                    cancelAnimationFrame(session.frame);
                    stream.getTracks().forEach((track) => track.stop());
                    context.close?.();
                };
                draw();
            } catch {
                // Kein Mikrofonzugriff: die Spracherkennung meldet das selbst
            }
        },

        stopMeter() {
            const session = this.meter;
            this.meter = null;
            this.meterLive = false;
            if (!session) {
                return;
            }
            session.stopped = true;
            session.cleanup?.();
            const wave = this.$refs.wave;
            if (wave) {
                Array.from(wave.children).forEach((bar) => bar.style.removeProperty('--level'));
            }
        },

        /** Feldtext setzen und melden (für wire:model und Größenanpassung). */
        setFieldText(text) {
            this.$refs.field.value = text;
            this.$refs.field.dispatchEvent(new Event('input', { bubbles: true }));
        },

        /** Eine wartende Nachricht entfernen; der Fokus geht auf den nächsten Eintrag oder die Textfläche (Befund C6-40). */
        removeQueued(id, button = null) {
            const index = this.queued.findIndex((item) => item.id === id);
            if (index < 0) {
                return;
            }
            const restore = focusAfterHide(button, [() => this.itemButtons('queue')[index], () => this.itemButtons('queue')[index - 1], this.$refs.field]);
            this.queued.splice(index, 1);
            this.$nextTick(restore);
        },

        /** Entfernen-Knöpfe der Einträge einer Liste (queue oder files), in Reihenfolge. */
        itemButtons(ref) {
            return Array.from(this.$refs[ref]?.querySelectorAll?.('li button') ?? []);
        },

        // ----- Anhänge -----
        openPicker() {
            this.$refs.picker?.click();
        },

        /** Dateiart (für Tönung und Symbol, wie <milled:chat-attachment>); der Name zählt vor dem MIME-Typ. */
        fileKind(file) {
            const byName = attachmentKind(file?.name ?? '');
            return byName !== 'file' ? byName : attachmentKind('', file?.type ?? '');
        },

        fileIcon(file) {
            return ATTACHMENT_ICONS[this.fileKind(file)] ?? ATTACHMENT_ICONS.file;
        },

        /** Typname und Größe, z. B. "PDF-Dokument · 806 KB". */
        fileMeta(file) {
            return [kinds[this.fileKind(file)], formatFileSize(file?.size ?? 0)].filter(Boolean).join(' · ');
        },

        addFiles(list) {
            const incoming = Array.from(list ?? []);
            if (incoming.length === 0) {
                return;
            }
            const room = maxFiles > 0 ? Math.max(0, maxFiles - this.files.length) : 0;
            if (maxFiles > 0 && room === 0) {
                // Alle Plätze belegt: validateFiles versteht 0 als "unbegrenzt", deshalb hier direkt melden
                this.errors = incoming.map((file) => t('upload.count', { file: file.name, max: maxFiles }));
                return;
            }
            const { ok, errors } = validateFiles(incoming, { accept, maxSize, max: maxFiles > 0 ? room : 0 });
            this.errors = errors;
            this.files = [...this.files, ...ok];
            this.syncPicker();
        },

        /** Einen Anhang entfernen; der Fokus geht auf den nächsten Anhang oder die Textfläche (Befund C6-40). */
        removeFile(index, button = null) {
            const restore = focusAfterHide(button, [() => this.itemButtons('files')[index], () => this.itemButtons('files')[index - 1], this.$refs.field]);
            const [removed] = this.files.splice(index, 1);
            this.errors = [];
            this.syncPicker();
            this.$dispatch('milled-attachment-remove', { name: removed?.name });
            this.$nextTick(restore);
        },

        /** Die echte Dateiwahl spiegelt die Liste, damit ein normales Formular die Dateien mitschickt. */
        syncPicker() {
            const picker = this.$refs.picker;
            if (!picker || typeof DataTransfer === 'undefined') {
                return;
            }
            const transfer = new DataTransfer();
            this.files.forEach((file) => transfer.items.add(file));
            picker.files = transfer.files;
        },

        onPick(event) {
            // Die Wahl ersetzt die Liste nicht, sie ergänzt sie; deshalb zuerst die neuen Dateien merken
            const chosen = Array.from(event.target.files ?? []);
            event.target.value = '';
            this.addFiles(chosen);
        },

        /** Zieht man Dateien (nicht markierten Text) über das Feld, wird es zum Ablageziel; gesperrt reagiert es nicht (C6-36). */
        acceptsDrop(event) {
            return !this.$refs.field?.disabled && Array.from(event?.dataTransfer?.types ?? []).includes('Files');
        },

        onDragOver(event) {
            if (!this.acceptsDrop(event)) {
                return;
            }
            event.preventDefault();
            this.dragging = true;
        },

        onDrop(event) {
            this.dragging = false;
            if (!this.acceptsDrop(event)) {
                return;
            }
            event.preventDefault();
            this.addFiles(event.dataTransfer?.files);
        },

        onPaste(event) {
            if (this.$refs.field?.disabled) {
                return;
            }
            const pasted = Array.from(event.clipboardData?.files ?? []);
            if (pasted.length > 0) {
                event.preventDefault();
                this.addFiles(pasted);
            }
        },

        fileSize(bytes) {
            return formatFileSize(bytes);
        },

        /** Aufräumen: auch eine laufende Aufnahme und den Mikrofon-Stream beenden (Befund C6-02). */
        destroy() {
            this.observer?.disconnect();
            this.stopMorph?.();
            this.recognition?.abort?.();
            this.recognition = null;
            this.stopMeter();
        },
    };
}

/**
 * Modellwähler: Liste der Modelle (nach Anbieter gruppiert, durchsuchbar) und je Modell ein Aufwand-Regler.
 *
 * Wechselt man das Modell, gilt dessen Standard-Aufwand; kehrt man zurück, wird die frühere Wahl wiederhergestellt.
 * Hat ein Modell weniger als zwei Aufwand-Stufen, entfällt der Regler. Meldet milled-model-change { model, effort }.
 *
 * Refs: modelInput, effortInput (versteckte Felder für Formulare und wire:model), trigger.
 *
 * @param {{models: {id: string, name: string, provider?: string, efforts?: string[], defaultEffort?: string}[], value?: string, effort?: string}} options
 */
export function modelSelector({ models = [], value = '', effort = '' } = {}) {
    return {
        open: false,
        query: '',
        selected: value || models[0]?.id || '',
        /** gemerkte Aufwand-Wahl je Modell */
        levels: {},

        init() {
            if (effort && this.selected) {
                this.levels[this.selected] = effort;
            }
            // wire:model sitzt am Modell-Feld: Startwert und Livewire-Updates von dort übernehmen (Audit A-09)
            const input = this.$refs.modelInput;
            const read = () => {
                const id = boundValue(input);
                if (id !== '' && id !== this.selected && models.some((model) => model.id === id)) {
                    this.selected = id;
                }
            };
            this.stopHidden = bindHidden(this.$root, input, () => {
                read();
                this.$nextTick(read);
            });
            // Das Aufwand-Feld ist mit effort-model ebenfalls bindbar (Befund C6-28): Server-Wert übernehmen, wenn es ihn gibt
            const effortInput = this.$refs.effortInput;
            const readEffort = () => {
                const name = boundValue(effortInput);
                if (name !== '' && this.efforts.includes(name) && name !== this.effortName) {
                    this.levels[this.selected] = name;
                }
            };
            this.stopEffort = effortInput ? bindHidden(this.$root, effortInput, () => {
                readEffort();
                this.$nextTick(readEffort);
            }) : null;
        },

        destroy() {
            this.stopHidden?.();
            this.stopEffort?.();
        },

        get current() {
            return models.find((model) => model.id === this.selected) ?? null;
        },

        get efforts() {
            return this.current?.efforts ?? [];
        },

        /** Gewählte Stufe des aktuellen Modells (gemerkte Wahl, sonst Standard, sonst die mittlere). */
        get level() {
            const efforts = this.efforts;
            const wanted = this.levels[this.selected] ?? this.current?.defaultEffort;
            const index = efforts.indexOf(wanted);
            return index >= 0 ? index : Math.floor((efforts.length - 1) / 2);
        },

        get effortName() {
            return this.efforts[this.level] ?? '';
        },

        /** Modelle als Optionen der gemeinsamen Listen-Logik (lib/select-menu.js): Suche ohne Akzente, gesperrte werden übersprungen. */
        get options() {
            return models.map((model) => ({ value: model.id, label: model.name, group: model.provider ?? '', disabled: Boolean(model.disabled) }));
        },

        /** Nummern der Modelle, die zur Suche passen (Name oder Anbieter). */
        visible() {
            return visibleOptions(this.options, this.query);
        },

        /** Passt das Modell mit dieser id zur Suche? */
        matches(id) {
            return this.visible().includes(models.findIndex((model) => model.id === id));
        },

        /** Gibt es in der Gruppe noch Treffer? */
        groupHasMatches(provider) {
            return this.visible().some((index) => (models[index].provider ?? '') === provider);
        },

        get noMatches() {
            return this.visible().length === 0;
        },

        toggle() {
            this.open ? this.close(true) : this.show();
        },

        show() {
            this.open = true;
            this.query = '';
            this.$nextTick(() => (this.$refs.search ?? this.$refs.list?.querySelector('[role=option]'))?.focus());
        },

        close(returnFocus = false) {
            this.open = false;
            if (returnFocus) {
                this.$refs.trigger?.focus();
            }
        },

        select(id) {
            this.selected = id;
            this.announce();
            this.close(true);
        },

        setEffort(index) {
            const name = this.efforts[index];
            if (name === undefined) {
                return;
            }
            this.levels[this.selected] = name;
            this.announce();
        },

        /** Enter im Suchfeld wählt den ersten Treffer. */
        pickFirst() {
            Array.from(this.$refs.list.querySelectorAll('[role=option]')).find((item) => item.offsetParent !== null)?.click();
        },

        /** Index des Modells, dessen Option gerade den Fokus hat (-1 = keine). */
        focusedIndex() {
            return models.findIndex((model) => model.id === document.activeElement?.dataset?.id);
        },

        /** Die Option des Modells mit diesem Index fokussieren. */
        focusOption(index) {
            if (index >= 0) {
                this.$refs.list.querySelector(`[role=option][data-id="${CSS.escape(models[index].id)}"]`)?.focus();
            }
        },

        /** Pfeiltasten in der Liste: zum nächsten sichtbaren, nicht gesperrten Eintrag (am Ende vorne weiter). */
        move(direction) {
            this.focusOption(moveActive(this.options, this.visible(), this.focusedIndex(), direction));
        },

        /** Pos1/Ende: erste bzw. letzte wählbare Option (Befund C6-26). */
        edge(last = false) {
            this.focusOption(edgeActive(this.options, this.visible(), last));
        },

        /** Tippen in der Liste springt zur nächsten Option, die so beginnt (nicht im Suchfeld). */
        jumpTo(event) {
            if (event.key.length !== 1 || event.ctrlKey || event.metaKey || event.altKey || event.target?.tagName === 'INPUT') {
                return;
            }
            const next = typeahead(this.options, this.visible(), this.focusedIndex(), event.key);
            if (next >= 0) {
                event.preventDefault();
                this.focusOption(next);
            }
        },

        /** Verlässt der Fokus das Panel (Tab), schließt es (Befund C6-26). */
        onFocusOut(event) {
            const next = event?.relatedTarget;
            if (this.open && next && !this.$root.contains(next)) {
                this.close();
            }
        },

        /** Versteckte Felder nachziehen (für Formulare und wire:model) und das Ereignis senden. */
        announce() {
            this.$nextTick(() => {
                [this.$refs.modelInput, this.$refs.effortInput].forEach((input) => input?.dispatchEvent(new Event('input', { bubbles: true })));
            });
            this.$dispatch('milled-model-change', { model: this.selected, effort: this.effortName || null });
        },
    };
}

/**
 * Milled – KI-Bausteine (Alpine-Komponenten)
 *
 * autoCollapse: Auf-/Zuklappen mit Gedächtnis (Reasoning, Agent Progress, Chat Tool).
 * approval:     Freigabe-Karte, die Fragen nacheinander stellt (Approval Card).
 */
import { formatFileSize, validateFiles } from '../../lib/calendar.js';
import { boundValue } from '../../lib/forms.js';
import { t } from '../../lib/i18n.js';
import { bindHidden } from '../../lib/publish.js';
import { moveActive, visibleOptions } from '../../lib/select-menu.js';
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
 * @param {{open?: boolean, status?: string, collapseOn?: string[], openOn?: string[], collapseDelay?: number}} options
 */
export function autoCollapse({ open = false, status = '', collapseOn = [], openOn = [], collapseDelay = 0 } = {}) {
    return {
        open,
        status,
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
    return statuses.findIndex((status) => status === 'requires-action' || (status === 'active' && !interrupted));
}

/**
 * Agent Progress: wie autoCollapse, dazu markiert er die aktuelle Aufgabe (aria-current="step") und sagt jede
 * Zustandsänderung einer Aufgabe einmal an ("Rechnungen prüfen: erledigt"). Das erste Rendern bleibt still.
 */
export function agentProgress(options = {}) {
    const base = autoCollapse(options);
    return {
        ...base,
        announcement: '',
        taskObserver: null,

        init() {
            base.init.call(this);
            this.markCurrent();
            this.taskObserver = new MutationObserver((records) => this.onChange(records));
            this.taskObserver.observe(this.$el, { subtree: true, attributes: true, attributeFilter: ['data-status'], attributeOldValue: true });
        },

        tasks() {
            return Array.from(this.$el.querySelectorAll('.milled-agent__task'));
        },

        markCurrent() {
            const tasks = this.tasks();
            const index = currentTaskIndex(tasks.map((task) => task.dataset.status), this.$el.dataset.status ?? '');
            tasks.forEach((task, i) => (i === index ? task.setAttribute('aria-current', 'step') : task.removeAttribute('aria-current')));
        },

        onChange(records) {
            this.markCurrent();
            for (const record of records) {
                const task = record.target;
                if (task === this.$el || !task.classList?.contains('milled-agent__task') || record.oldValue === task.dataset.status) {
                    continue;
                }
                this.announcement = `${task.dataset.title}: ${task.dataset.label}`;
            }
        },

        destroy() {
            base.destroy.call(this);
            this.taskObserver?.disconnect();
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
                this.done = true;
                this.$dispatch('milled-approval', { answers: this.result(), skipped: [...this.skipped] });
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

        dismiss() {
            this.dismissed = true;
            this.$dispatch('milled-approval-dismiss', {});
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

/**
 * Unterhaltung mit "Stick to bottom": Neue Nachrichten und wachsende Antworten halten den Verlauf unten, solange der Nutzer
 * nicht nach oben gescrollt hat. Scrollt er weg, erscheint ein Knopf "Nach unten". Auch von außen auslösbar:
 * window.dispatchEvent(new CustomEvent('milled-conversation-scroll')), z. B. wenn der Nutzer eine Nachricht sendet.
 *
 * Refs: viewport (scrollender Bereich), content (Inhalt, wird auf Änderungen beobachtet).
 *
 * Oben und unten blenden weiche Ränder aus, sobald dort noch Inhalt verborgen ist (CSS-Variablen --milled-fade-top und -bottom).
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

        init() {
            this.scrollToBottom(initial === 'smooth');
            this.updateFades();
            const follow = () => {
                if (this.atBottom) {
                    this.scrollToBottom(resize === 'smooth');
                }
                this.updateFades();
            };
            this.mutations = new MutationObserver(follow);
            this.mutations.observe(this.$refs.content, { childList: true, subtree: true, characterData: true });
            if (typeof ResizeObserver !== 'undefined') {
                this.resizes = new ResizeObserver(follow);
                this.resizes.observe(this.$refs.content);
            }
        },

        /** Weiche Ränder nur dort, wo oberhalb oder unterhalb noch Inhalt liegt. */
        updateFades() {
            const el = this.$refs.viewport;
            if (!el?.style?.setProperty) {
                return;
            }
            const overflowing = el.scrollHeight > el.clientHeight + 1;
            el.style.setProperty('--milled-fade-top', overflowing && el.scrollTop > 1 ? '1.75rem' : '0px');
            el.style.setProperty('--milled-fade-bottom', overflowing && el.scrollHeight - el.scrollTop - el.clientHeight > 1 ? '1.75rem' : '0px');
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
            clearTimeout(this.timer);
        },
    };
}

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
 * Spracheingabe (voice): Der Mikrofon-Knopf neben Senden nimmt auf, solange er gedrückt ist (auch Leertaste/Enter gehalten);
 * der erkannte Text erscheint live im Feld und bleibt nach dem Loslassen stehen. Ereignisse an window:
 *   milled-prompt-voice-start {}  Aufnahme beginnt;  milled-prompt-voice-end { text }  Aufnahme beendet (text = erkannter Text)
 *
 * Refs: field (textarea), picker (versteckte Dateiwahl).
 *
 * @param {{submitOnEnter?: boolean, maxRows?: number, accept?: string, maxFiles?: number, maxSize?: number, queue?: boolean, voice?: boolean, voiceLang?: string}} options
 */
export function promptInput({ submitOnEnter = true, maxRows = 8, accept = '', maxFiles = 0, maxSize = 0, queue = false, voice = false, voiceLang = '' } = {}) {
    return {
        text: '',
        files: [],
        errors: [],
        queued: [],
        status: 'ready',
        dragging: false,
        observer: null,
        /** Spracheingabe: wird gerade aufgenommen / gibt es sie im Browser */
        listening: false,
        voiceSupported: false,
        recognition: null,
        spokenBase: '',
        meter: null,

        init() {
            this.status = this.$el.dataset.status || 'ready';
            this.voiceSupported = voice && speechRecognitionClass(window) !== null;
            this.text = this.$refs.field.value;
            this.$nextTick(() => this.resize());
            // Der Server ändert nur data-status (ready | submitting | streaming); danach läuft eine wartende Nachricht von selbst los
            this.observer = new MutationObserver(() => {
                const before = this.status;
                this.status = this.$el.dataset.status || 'ready';
                if (before !== 'ready' && this.status === 'ready' && this.queued.length > 0) {
                    const next = this.queued.shift();
                    this.$dispatch('milled-prompt-submit', { text: next.text, files: next.files, queued: true });
                }
            });
            this.observer.observe(this.$el, { attributes: true, attributeFilter: ['data-status'] });
        },

        get busy() {
            return this.status === 'streaming' || this.status === 'submitting';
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

        /** Höhe an den Text anpassen, höchstens maxRows Zeilen. */
        resize() {
            const field = this.$refs.field;
            field.style.height = 'auto';
            const style = getComputedStyle(field);
            const line = parseFloat(style.lineHeight) || 24;
            const padding = parseFloat(style.paddingTop) + parseFloat(style.paddingBottom);
            field.style.height = `${Math.min(field.scrollHeight, line * maxRows + padding)}px`;
            field.style.overflowY = field.scrollHeight > line * maxRows + padding ? 'auto' : 'hidden';
        },

        onKeydown(event) {
            if (event.key !== 'Enter' || event.isComposing) {
                return;
            }
            const modifier = event.ctrlKey || event.metaKey;
            if ((submitOnEnter && !event.shiftKey) || (!submitOnEnter && modifier)) {
                event.preventDefault();
                this.submit();
            }
        },

        submit() {
            if (!this.canSend) {
                return;
            }
            const payload = { text: this.text.trim(), files: [...this.files] };
            if (queue && this.status === 'streaming') {
                this.queued.push(payload);
                this.$dispatch('milled-prompt-queue', payload);
                this.clear();
                return;
            }
            this.$dispatch('milled-prompt-submit', { ...payload, queued: false });
            const form = this.$el.closest('form');
            if (form) {
                form.requestSubmit();
            } else {
                this.clear();
            }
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

        // ----- Spracheingabe: gedrückt halten = aufnehmen, loslassen = fertig -----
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

        /** Loslassen: Aufnahme beenden; was bis dahin erkannt wurde, bleibt im Feld. */
        stopVoice() {
            this.recognition?.stop();
        },

        /**
         * Wellenanzeige: misst den Mikrofonpegel und setzt ihn je Balken als --level (0–1). Ohne Mikrofonzugriff
         * bleibt die Anzeige ruhig (data-live="false"), die Aufnahme läuft trotzdem.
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
                wave.dataset.live = 'true';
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
            if (!session) {
                return;
            }
            session.stopped = true;
            session.cleanup?.();
            const wave = this.$refs.wave;
            if (wave) {
                wave.dataset.live = 'false';
                Array.from(wave.children).forEach((bar) => bar.style.removeProperty('--level'));
            }
        },

        /** Feldtext setzen und melden (für wire:model und Größenanpassung). */
        setFieldText(text) {
            this.$refs.field.value = text;
            this.$refs.field.dispatchEvent(new Event('input', { bubbles: true }));
        },

        removeQueued(index) {
            this.queued.splice(index, 1);
        },

        // ----- Anhänge -----
        openPicker() {
            this.$refs.picker?.click();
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

        removeFile(index) {
            const [removed] = this.files.splice(index, 1);
            this.errors = [];
            this.syncPicker();
            this.$dispatch('milled-attachment-remove', { name: removed?.name });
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

        onDrop(event) {
            this.dragging = false;
            this.addFiles(event.dataTransfer?.files);
        },

        onPaste(event) {
            const pasted = Array.from(event.clipboardData?.files ?? []);
            if (pasted.length > 0) {
                event.preventDefault();
                this.addFiles(pasted);
            }
        },

        fileSize(bytes) {
            return formatFileSize(bytes);
        },

        destroy() {
            this.observer?.disconnect();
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
        },

        destroy() {
            this.stopHidden?.();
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

        /** Pfeiltasten in der Liste: zum nächsten sichtbaren, nicht gesperrten Eintrag (am Ende vorne weiter). */
        move(direction) {
            const current = models.findIndex((model) => model.id === document.activeElement?.dataset?.id);
            const next = moveActive(this.options, this.visible(), current, direction);
            if (next >= 0) {
                this.$refs.list.querySelector(`[role=option][data-id="${CSS.escape(models[next].id)}"]`)?.focus();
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

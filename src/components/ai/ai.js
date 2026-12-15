/**
 * Milled – KI-Bausteine (Alpine-Komponenten)
 *
 * autoCollapse: Auf-/Zuklappen mit Gedächtnis (Reasoning, Agent Progress, Chat Tool).
 * approval:     Freigabe-Karte, die Fragen nacheinander stellt (Approval Card).
 */

/**
 * Auf- und Zuklappen, das dem Status folgt.
 *
 * Der Server (z. B. Livewire) ändert nur data-status am Element. Wechselt der Status auf einen Wert aus collapseOn, klappt der
 * Block zu (der Lauf ist fertig, nur die Kopfzeile bleibt); wechselt er auf einen Wert aus openOn, klappt er auf.
 * Hat der Nutzer selbst auf- oder zugeklappt, bleibt seine Wahl bestehen: automatisch wird dann nichts mehr verändert.
 *
 * @param {{open?: boolean, status?: string, collapseOn?: string[], openOn?: string[]}} options
 */
export function autoCollapse({ open = false, status = '', collapseOn = [], openOn = [] } = {}) {
    return {
        open,
        status,
        userToggled: false,
        observer: null,

        init() {
            this.observer = new MutationObserver(() => {
                const next = this.$el.dataset.status ?? '';
                if (next === this.status) {
                    return;
                }
                this.status = next;
                if (this.userToggled) {
                    return;
                }
                if (collapseOn.includes(next)) {
                    this.open = false;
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

        destroy() {
            this.observer?.disconnect();
        },
    };
}

/**
 * Freigabe-Karte: Fragen nacheinander, je Frage eine Auswahl (eine oder mehrere Optionen) und optional ein eigener Text.
 * "Weiter" ist immer möglich, "Überspringen" lässt die Frage unbeantwortet. Nach der letzten Frage meldet das Ereignis
 * milled-approval { answers: { id: { selected: [...], custom: '…'|null } }, skipped: [ids] }.
 *
 * @param {{id: string, multiple?: boolean}[]} questions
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
 * @param {{threshold?: number}} options  threshold: so nah (px) am Ende gilt der Verlauf als "unten"
 */
export function conversation({ threshold = 64 } = {}) {
    return {
        atBottom: true,
        scrolling: false,
        mutations: null,
        resizes: null,
        timer: null,

        init() {
            this.scrollToBottom(false);
            const follow = () => {
                if (this.atBottom) {
                    this.scrollToBottom(false);
                }
            };
            this.mutations = new MutationObserver(follow);
            this.mutations.observe(this.$refs.content, { childList: true, subtree: true, characterData: true });
            if (typeof ResizeObserver !== 'undefined') {
                this.resizes = new ResizeObserver(follow);
                this.resizes.observe(this.$refs.content);
            }
        },

        onScroll() {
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

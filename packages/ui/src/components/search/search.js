/**
 * Milled – search (Alpine-Komponente): Such-Overlay mit Ergebnisliste
 */
import { cleanResults, filterResults, groupResults, moveIndex } from '../../lib/search.js';
import { lockScroll, unlockScroll } from '../../lib/scroll-lock.js';
import { overlayMatches } from '../dialog/dialog.js';

/**
 * Such-Overlay: Eingabe, Treffer aus einer festen Liste (items) oder von einer Adresse (source), Auswahl per Pfeiltasten
 * und Enter, Escape schließt. Ohne gewählten Treffer schickt Enter das Formular ab (falls es eine action hat).
 *
 * @param {{ items?: object[], source?: string|null, min?: number, limit?: number, name?: string|null, shortcut?: string|string[]|false, texts?: object, uid?: string }} [options]
 *   source: Adresse, die mit ?q=… eine JSON-Liste [{label, href, description?, group?}] liefert;
 *   shortcut: "/" (Taste außerhalb von Eingabefeldern) oder "mod+k" (Strg/Cmd + Taste), auch als Liste oder mit Komma getrennt; false = keiner
 */
export function search({ items = [], source = null, min = 1, limit = 8, name = null, shortcut = false, texts = {}, uid = 'milled-search' } = {}) {
    return {
        open: false,
        query: '',
        results: [],
        active: -1,
        loading: false,
        done: false,
        failed: false,
        previous: null,
        timer: null,
        controller: null,

        /** Auf das Ereignis milled-search-open hören (mit name nur, wenn der Name passt). */
        matches(event) {
            const detail = typeof event.detail === 'string' ? event.detail : null;
            return detail === name;
        },
        /** Ereignis milled-open: öffnet, wenn Name (Standard "search") und ggf. die Art "search" passen. */
        onOpen(event) {
            if (overlayMatches(event.detail, name ?? 'search', 'search')) {
                this.show();
            }
        },
        /** Ereignis milled-close: schließt bei passendem Namen oder ohne Namen (dann alle Overlays). */
        onClose(event) {
            if (overlayMatches(event.detail, name ?? 'search', 'search', true)) {
                this.close();
            }
        },

        /** Kurzbefehle: "/" außerhalb von Eingabefeldern, "mod+k" mit Strg oder Cmd (auch mehrere, z. B. ["/", "mod+k"]). */
        onKey(event) {
            if (!shortcut || this.open || event.defaultPrevented) {
                return;
            }
            const list = Array.isArray(shortcut) ? shortcut : String(shortcut).split(',');
            const hit = list.map((entry) => String(entry).trim()).filter(Boolean).some((entry) => {
                const mod = entry.startsWith('mod+');
                const key = (mod ? entry.slice(4) : entry).toLowerCase();
                if (event.key.toLowerCase() !== key) {
                    return false;
                }
                return mod ? event.ctrlKey || event.metaKey : !(event.ctrlKey || event.metaKey || event.altKey || this.isTyping(event.target));
            });
            if (hit) {
                event.preventDefault();
                this.show();
            }
        },
        isTyping(el) {
            return !!el && (/^(INPUT|TEXTAREA|SELECT)$/.test(el.tagName) || el.isContentEditable);
        },

        show() {
            // Schon offen: nicht noch einmal sperren (die Sperre zählt mit)
            if (this.open) {
                return;
            }
            this.previous = document.activeElement;
            this.open = true;
            this.reset();
            lockScroll();
            this.$nextTick(() => this.$refs.input?.focus());
        },
        close() {
            // Nur ein offenes Overlay gibt seine Scroll-Sperre frei (milled-close ohne Namen trifft auch geschlossene).
            if (!this.open) {
                return;
            }
            this.open = false;
            this.cancel();
            unlockScroll();
            this.previous?.focus?.();
        },
        reset() {
            this.query = '';
            this.results = [];
            this.active = -1;
            this.loading = false;
            this.done = false;
            this.failed = false;
        },
        cancel() {
            clearTimeout(this.timer);
            this.controller?.abort();
            this.controller = null;
            this.loading = false;
        },

        /** Bei jeder Eingabe: neu suchen (feste Liste sofort, Adresse nach kurzer Pause). */
        onInput() {
            this.cancel();
            const term = this.query.trim();
            this.failed = false;
            if (term.length < min) {
                this.results = [];
                this.active = -1;
                this.done = false;
                return;
            }
            if (!source) {
                this.setResults(filterResults(items, term, limit));
                return;
            }
            this.loading = true;
            this.timer = setTimeout(() => this.fetchResults(term), 150);
        },
        async fetchResults(term) {
            this.controller = new AbortController();
            try {
                const url = new URL(source, window.location.href);
                url.searchParams.set('q', term);
                const response = await fetch(url, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, signal: this.controller.signal });
                if (!response.ok) {
                    throw new Error(String(response.status));
                }
                this.setResults(cleanResults(await response.json()).slice(0, limit));
            } catch (error) {
                if (error.name === 'AbortError') {
                    return;
                }
                this.results = [];
                this.failed = true;
                this.done = true;
            } finally {
                this.loading = false;
            }
        },
        setResults(list) {
            this.results = list;
            this.active = list.length ? 0 : -1;
            this.done = true;
        },

        groups() {
            return groupResults(this.results);
        },
        move(delta) {
            this.active = moveIndex(this.active, delta, this.results.length);
            this.$nextTick(() => this.$refs.list?.querySelector('[aria-selected="true"]')?.scrollIntoView({ block: 'nearest' }));
        },
        /** Enter: gewählten Treffer öffnen; sonst läuft das Formular ganz normal ab. */
        submit(event) {
            const current = this.results[this.active];
            if (current) {
                event.preventDefault();
                window.location.assign(current.href);
            }
        },
        optionId(index) {
            return `${uid}-opt-${index}`;
        },

        /** Meldung für Screenreader und Anzeige: Anzahl der Treffer, keine Treffer, Fehler. */
        status() {
            if (this.loading) {
                return texts.loading ?? '';
            }
            if (this.failed) {
                return texts.error ?? '';
            }
            if (!this.done) {
                return '';
            }
            if (this.results.length === 0) {
                return texts.none ?? '';
            }
            return (this.results.length === 1 ? texts.one : texts.many ?? '').replace(':count', String(this.results.length));
        },

        /** Tab bleibt im Overlay (Eingabe, Absenden, Schließen). */
        trap(event) {
            const focusable = Array.from(this.$refs.panel?.querySelectorAll('input, button:not([disabled]), a[href]') ?? []).filter((el) => el.offsetParent !== null);
            if (focusable.length === 0) {
                return;
            }
            const first = focusable[0];
            const last = focusable[focusable.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        },
    };
}

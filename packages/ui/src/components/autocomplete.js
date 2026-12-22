/**
 * Milled – Autocomplete (Alpine-Komponente)
 *
 * Was: Ein Textfeld mit Vorschlägen. Der Wert ist immer der eingetippte Text; ein Vorschlag füllt ihn nur aus.
 * Warum: Für Eingaben, die frei sein dürfen (Ort, Schlagwort, Firmenname) oder deren Vorschläge vom Server kommen.
 *        Für eine feste Auswahl ist <milled:select-menu> da.
 *
 * Die Vorschläge stehen als <li role="option"> im HTML. So kann Livewire sie neu zeichnen (filter="server"),
 * ohne dass die Komponente davon wissen muss; bei filter="client" blendet sie unpassende Einträge selbst aus.
 * Mit filter="remote" und url holt die Komponente die Vorschläge selbst (GET url?q=Text, Antwort: Liste aus Texten oder Objekten mit
 * label, description, value), mit kurzer Pause und Abbruch veralteter Anfragen. Das passt zu Route::milledAutocomplete() auf dem Server.
 * Muster: ARIA "Combobox mit Liste" (aria-activedescendant, der Fokus bleibt im Eingabefeld).
 */
import { matchesSearch, normalizeSuggestions, suggestionUrl } from '../lib/forms.js';
import { listboxStatus } from '../lib/select-menu.js';

export function autocomplete({ filter = 'client', minChars = 1, url = null, param = 'q', debounce = 250, messages = {} } = {}) {
    return {
        open: false,
        active: -1,
        picking: false,
        visibleCount: 0,
        // Vom Server holen (filter="remote"): läuft gerade eine Anfrage?
        loading: false,
        timer: null,
        controller: null,

        init() {
            // Liste neu zählen, sobald sich die Vorschläge ändern (Filter im Browser oder neue Treffer von Livewire)
            this.count = () => (this.visibleCount = this.options().length);
            // Neue Einträge (Livewire-Morph bei filter="server"): der Morph setzt aria-selected zurück und entfernt
            // aria-activedescendant. Die Markierung wird deshalb aufgehoben, damit Enter keinen unmarkierten Vorschlag übernimmt
            // (Audit C2-28); die Ladeanzeige endet mit der Antwort (Audit C2-30).
            this.observer = new MutationObserver((mutations) => {
                if (mutations.some((mutation) => mutation.type === 'childList')) {
                    if (filter === 'server') {
                        this.loading = false;
                    }
                    if (this.active >= 0) {
                        this.setActive(-1);
                    }
                }
                this.count();
            });
            this.observer.observe(this.$refs.list, { childList: true, subtree: true, attributes: true, attributeFilter: ['hidden'] });
            this.count();
        },

        destroy() {
            this.observer?.disconnect();
            clearTimeout(this.timer);
            this.controller?.abort();
        },

        input() {
            return this.$refs.input;
        },

        /** Alle sichtbaren Vorschläge in der Reihenfolge der Liste */
        options() {
            return [...this.$refs.list.querySelectorAll('[role="option"]')].filter((option) => !option.hidden);
        },

        /** Bei Eingabe: Vorschläge filtern (nur bei filter="client") und Liste zeigen, sobald genug Zeichen da sind */
        onInput() {
            // Das input-Ereignis beim Übernehmen eines Vorschlags soll die Liste nicht wieder öffnen
            if (this.picking) {
                return;
            }
            const query = this.input().value;
            if (filter === 'client') {
                for (const option of this.$refs.list.querySelectorAll('[role="option"]')) {
                    option.hidden = !matchesSearch(option.dataset.search ?? option.textContent, query);
                }
            }
            this.setActive(-1);
            this.count();
            this.open = query.trim().length >= minChars;
            // Livewire liefert die Treffer: bis zur Antwort nicht "Keine Vorschläge" zeigen (Audit C2-30)
            if (filter === 'server') {
                this.loading = this.open;
            }
            if (filter === 'remote' && url) {
                this.load(query);
            }
        },

        // ----- Vorschläge vom Server (filter="remote", ohne Livewire) -----
        /** Nach kurzer Pause die Vorschläge holen; eine neuere Eingabe bricht die ältere Anfrage ab. */
        load(query) {
            clearTimeout(this.timer);
            this.controller?.abort();
            if (query.trim().length < minChars) {
                this.loading = false;
                this.render([]);
                return;
            }
            this.loading = true;
            this.timer = setTimeout(async () => {
                this.controller = new AbortController();
                try {
                    const response = await fetch(suggestionUrl(url, param, query.trim()), {
                        headers: { Accept: 'application/json' },
                        credentials: 'same-origin',
                        signal: this.controller.signal,
                    });
                    this.render(response.ok ? normalizeSuggestions(await response.json()) : []);
                    this.loading = false;
                } catch (error) {
                    if (error?.name !== 'AbortError') {
                        this.render([]);
                        this.loading = false;
                    }
                }
            }, debounce);
        },

        /** Die Einträge der Liste durch neue ersetzen (Text immer als Text, nie als HTML). */
        render(items) {
            const list = this.$refs.list;
            list.querySelectorAll('[role="option"]').forEach((node) => node.remove());
            const anchor = list.querySelector('.milled-autocomplete__empty');
            const base = `${list.id}-`;
            items.forEach((item, index) => {
                const li = document.createElement('li');
                li.id = `${base}${index}`;
                li.setAttribute('role', 'option');
                li.setAttribute('aria-selected', 'false');
                li.className = 'milled-autocomplete__option';
                li.dataset.value = item.value;
                li.dataset.search = `${item.label} ${item.description ?? ''}`;
                li.addEventListener('mousedown', (event) => {
                    event.preventDefault();
                    this.pick(li);
                });
                const label = document.createElement('span');
                label.className = 'milled-autocomplete__label';
                label.textContent = item.label;
                li.append(label);
                if (item.description) {
                    const description = document.createElement('span');
                    description.className = 'milled-autocomplete__description';
                    description.textContent = item.description;
                    li.append(description);
                }
                list.insertBefore(li, anchor);
            });
            this.active = -1;
            this.input().removeAttribute('aria-activedescendant');
            this.count();
        },

        move(delta) {
            if (!this.open) {
                this.onInput();
                this.open = true;
            }
            const options = this.options();
            if (options.length === 0) {
                return;
            }
            const next = this.active < 0 ? (delta > 0 ? 0 : options.length - 1) : (this.active + delta + options.length) % options.length;
            this.setActive(next);
        },

        setActive(index) {
            const options = this.options();
            this.active = index;
            options.forEach((option, i) => option.setAttribute('aria-selected', i === index ? 'true' : 'false'));
            const current = options[index];
            // Ohne aktiven Vorschlag fehlt das Attribut ganz (eine leere ID-Referenz wäre ungültig, Audit C2-30)
            if (current) {
                this.input().setAttribute('aria-activedescendant', current.id);
            } else {
                this.input().removeAttribute('aria-activedescendant');
            }
            current?.scrollIntoView({ block: 'nearest' });
        },

        /** Text der Statusansage: Zahl der Vorschläge oder der Hinweis "Keine Vorschläge" (Audit C2-29) */
        status() {
            return listboxStatus({ open: this.open, loading: this.loading, count: this.visibleCount, messages });
        },

        /** Enter: aktiven Vorschlag übernehmen; ohne aktiven Vorschlag bleibt die freie Eingabe (Formular wird normal abgeschickt) */
        onEnter(event) {
            const current = this.open ? this.options()[this.active] : null;
            if (current) {
                event.preventDefault();
                this.pick(current);
            } else {
                this.close();
            }
        },

        /** Esc: erst die Liste schließen, beim zweiten Mal die Eingabe leeren */
        onEscape(event) {
            if (this.open) {
                event.stopPropagation();
                this.close();
            } else if (this.input().value !== '') {
                this.setValue('');
            }
        },

        pick(option) {
            const value = option.dataset.value ?? option.textContent.trim();
            this.setValue(value);
            this.close();
            // Wie beim Select Menu: Ereignis für eigene Reaktionen, z. B. x-on:milled-picked="…"
            this.$dispatch('milled-picked', { value });
        },

        /** Wert setzen und input/change auslösen, damit wire:model und x-model ihn mitbekommen */
        setValue(value) {
            const field = this.input();
            field.value = value;
            this.picking = true;
            field.dispatchEvent(new Event('input', { bubbles: true }));
            field.dispatchEvent(new Event('change', { bubbles: true }));
            this.picking = false;
            this.open = false;
        },

        close() {
            this.open = false;
            this.setActive(-1);
        },
    };
}

/**
 * Milled – Autocomplete (Alpine-Komponente)
 *
 * Was: Ein Textfeld mit Vorschlägen. Der Wert ist immer der eingetippte Text; ein Vorschlag füllt ihn nur aus.
 * Warum: Für Eingaben, die frei sein dürfen (Ort, Schlagwort, Firmenname) oder deren Vorschläge vom Server kommen.
 *        Für eine feste Auswahl ist <x-milled::select-menu> da.
 *
 * Die Vorschläge stehen als <li role="option"> im HTML. So kann Livewire sie neu zeichnen (filter="server"),
 * ohne dass die Komponente davon wissen muss; bei filter="client" blendet sie unpassende Einträge selbst aus.
 * Muster: ARIA "Combobox mit Liste" (aria-activedescendant, der Fokus bleibt im Eingabefeld).
 */
import { matchesSearch } from '../lib/forms.js';

export function autocomplete({ filter = 'client', minChars = 1 } = {}) {
    return {
        open: false,
        active: -1,
        picking: false,
        visibleCount: 0,

        init() {
            // Liste neu zählen, sobald sich die Vorschläge ändern (Filter im Browser oder neue Treffer von Livewire)
            this.count = () => (this.visibleCount = this.options().length);
            this.observer = new MutationObserver(this.count);
            this.observer.observe(this.$refs.list, { childList: true, subtree: true, attributes: true, attributeFilter: ['hidden'] });
            this.count();
        },

        destroy() {
            this.observer?.disconnect();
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
            this.input().setAttribute('aria-activedescendant', current ? current.id : '');
            current?.scrollIntoView({ block: 'nearest' });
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

/**
 * Milled – combobox (Alpine-Komponente)
 */
import { filterOptions } from '../lib/forms.js';
import { publish } from '../lib/publish.js';

/** Combobox: Eingabefeld mit durchsuchbarer Liste (Pfeiltasten, Enter, Esc). */
export function combobox({ options = [], value = '' } = {}) {
    const start = options.find((option) => String(option.value) === String(value));
    return {
        options,
        value,
        query: start?.label ?? '',
        open: false,
        active: 0,
        get filtered() {
            // Beim Öffnen zeigt die Liste alles, erst beim Tippen wird gefiltert.
            return this.typing ? filterOptions(this.options, this.query) : this.options;
        },
        typing: false,
        show() {
            this.open = true;
            this.typing = false;
            this.active = Math.max(0, this.options.findIndex((o) => String(o.value) === String(this.value)));
        },
        onType() {
            this.open = true;
            this.typing = true;
            this.active = 0;
        },
        move(delta) {
            if (!this.open) {
                this.show();
                return;
            }
            const count = this.filtered.length;
            if (count > 0) {
                this.active = (this.active + delta + count) % count;
            }
        },
        choose(option = this.filtered[this.active]) {
            if (!option) {
                return;
            }
            this.value = option.value;
            this.query = option.label;
            this.open = false;
            this.typing = false;
            publish(this.$refs.hidden, option.value);
        },
        close() {
            this.open = false;
            // Wurde nichts gewählt, springt der Text auf die aktuelle Auswahl zurück.
            const current = this.options.find((o) => String(o.value) === String(this.value));
            this.query = current?.label ?? '';
            this.typing = false;
        },
    };
}

/**
 * Milled – date picker (Alpine-Komponente)
 */
import { focusInMonth, formatDate, parseISODate } from '../../lib/calendar.js';
import { publish } from '../../lib/publish.js';
import { calendar } from '../calendar/calendar.js';

/**
 * Datepicker: Eingabefeld, das beim Öffnen einen Kalender zeigt.
 * init/destroy kommen vom Kalender: Er liest den Wert aus dem versteckten Feld (wire:model) und meldet blur beim Verlassen.
 */
export function datePicker(options = {}) {
    const base = calendar(options);
    return {
        ...base,
        open: false,
        display() {
            return formatDate(this.value, this.locale);
        },
        toggle() {
            this.open ? this.close() : this.show();
        },
        show() {
            this.open = true;
            const date = parseISODate(this.value);
            if (date) {
                this.year = date.getFullYear();
                this.month = date.getMonth();
                // Fokus-Tag mitnehmen: sonst hat nach vorherigem Blättern kein Tag tabindex=0
                this.focused = this.value;
            } else {
                this.focused = focusInMonth(this.focused, this.year, this.month, this.min, this.max);
            }
            this.$nextTick(() => this.$root.querySelector(`[data-iso="${this.focused}"]`)?.focus());
        },
        // Fokus zurück ans Feld (Audit C2-64): sonst bliebe er auf einem ausgeblendeten Tag und fiele auf <body>.
        // Ein Klick außerhalb schließt ohne Rückgabe (returnFocus = false aus x-milled-dismiss).
        close(returnFocus = true) {
            const wasOpen = this.open;
            this.open = false;
            if (wasOpen && returnFocus !== false) {
                this.$nextTick(() => (this.$refs.field ?? this.$root.querySelector('.milled-input'))?.focus());
            }
        },
        pick(iso) {
            if (this.isDisabled(iso)) {
                return;
            }
            // Der Kalender setzt den Wert und meldet ihn am versteckten Feld
            base.pick.call(this, iso);
            this.close();
        },
        clear() {
            this.value = '';
            publish(this.$refs.hidden, '');
            this.close();
        },
    };
}

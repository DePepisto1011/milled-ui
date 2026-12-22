/**
 * Milled – date picker (Alpine-Komponente)
 */
import { focusInMonth, formatDate, parseISODate } from '../../lib/calendar.js';
import { publish } from '../../lib/publish.js';
import { calendar } from '../calendar/calendar.js';

/** Datepicker: Eingabefeld, das beim Öffnen einen Kalender zeigt. */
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
        close() {
            this.open = false;
        },
        pick(iso) {
            if (this.isDisabled(iso)) {
                return;
            }
            base.pick.call(this, iso);
            publish(this.$refs.hidden, iso);
            this.close();
        },
        clear() {
            this.value = '';
            publish(this.$refs.hidden, '');
            this.close();
        },
    };
}

/**
 * Milled – calendar (Alpine-Komponente)
 */
import { addDays, buildMonth, isOutOfRange, monthLabel, parseISODate, shiftMonth, toISODate, weekdayLabels } from '../../lib/calendar.js';

/** Kalender: Monatsansicht mit Auswahl eines Tages und Tastatursteuerung. */
export function calendar({ value = '', min = '', max = '', locale = 'de-DE', weekStart = 1 } = {}) {
    const start = parseISODate(value) ?? new Date();
    return {
        value,
        min,
        max,
        locale,
        weekStart,
        year: start.getFullYear(),
        month: start.getMonth(),
        focused: value || toISODate(new Date()),
        today: toISODate(new Date()),
        weeks() {
            return buildMonth(this.year, this.month, this.weekStart);
        },
        title() {
            return monthLabel(this.year, this.month, this.locale);
        },
        weekdays() {
            return weekdayLabels(this.locale, this.weekStart);
        },
        isDisabled(iso) {
            return isOutOfRange(iso, this.min, this.max);
        },
        // Vollständiger Name des Tages für Screenreader, z. B. "Freitag, 14. März 2025"
        label(iso) {
            const date = parseISODate(iso);
            return date
                ? new Intl.DateTimeFormat(this.locale, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }).format(date)
                : iso;
        },
        prevMonth() {
            Object.assign(this, shiftMonth(this.year, this.month, -1));
        },
        nextMonth() {
            Object.assign(this, shiftMonth(this.year, this.month, 1));
        },
        pick(iso) {
            if (this.isDisabled(iso)) {
                return;
            }
            this.value = iso;
            this.focused = iso;
            this.$dispatch('milled-calendar-select', { value: iso });
        },
        // Bewegt den Tastaturfokus auf einen Tag und blättert bei Bedarf in den passenden Monat.
        focusDay(iso) {
            this.focused = iso;
            const date = parseISODate(iso);
            if (date && (date.getFullYear() !== this.year || date.getMonth() !== this.month)) {
                this.year = date.getFullYear();
                this.month = date.getMonth();
            }
            this.$nextTick(() => this.$root.querySelector(`[data-iso="${iso}"]`)?.focus());
        },
        onKey(event) {
            const steps = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 };
            if (event.key in steps) {
                event.preventDefault();
                this.focusDay(addDays(this.focused, steps[event.key]));
            } else if (event.key === 'PageUp' || event.key === 'PageDown') {
                event.preventDefault();
                const moved = shiftMonth(this.year, this.month, event.key === 'PageUp' ? -1 : 1);
                this.focusDay(toISODate(new Date(moved.year, moved.month, 1)));
            }
        },
    };
}

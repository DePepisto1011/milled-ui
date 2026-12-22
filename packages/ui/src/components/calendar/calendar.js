/**
 * Milled – calendar (Alpine-Komponente)
 */
import { addDays, buildMonth, clampToRange, focusInMonth, isOutOfRange, monthLabel, parseISODate, shiftMonth, toISODate, weekdayLabels } from '../../lib/calendar.js';

/** Kalender: Monatsansicht mit Auswahl eines Tages und Tastatursteuerung. */
export function calendar({ value = '', min = '', max = '', locale = 'de-DE', weekStart = 1 } = {}) {
    // Ohne Wert liegt der Fokus auf heute, aber nie außerhalb von min/max (ein gesperrter Tag wäre nicht erreichbar)
    const initialFocus = value || clampToRange(toISODate(new Date()), min, max);
    const start = parseISODate(value) ?? parseISODate(initialFocus) ?? new Date();
    return {
        value,
        min,
        max,
        locale,
        weekStart,
        year: start.getFullYear(),
        month: start.getMonth(),
        focused: initialFocus,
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
        // Monatswechsel per Pfeil: der Fokus-Tag zieht mit, damit im neuen Monat ein Tag tabindex=0 hat
        prevMonth() {
            this.showMonth(shiftMonth(this.year, this.month, -1));
        },
        nextMonth() {
            this.showMonth(shiftMonth(this.year, this.month, 1));
        },
        showMonth({ year, month }) {
            this.year = year;
            this.month = month;
            this.focused = focusInMonth(this.focused, year, month, this.min, this.max);
        },
        pick(iso) {
            if (this.isDisabled(iso)) {
                return;
            }
            this.value = iso;
            this.focused = iso;
            this.$dispatch('milled-calendar-select', { value: iso });
        },
        // Bewegt den Tastaturfokus auf einen Tag und blättert bei Bedarf in den passenden Monat. An min/max bleibt er am Rand stehen.
        focusDay(target) {
            const iso = clampToRange(target, this.min, this.max);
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
                this.focusDay(focusInMonth(this.focused, moved.year, moved.month));
            }
        },
    };
}

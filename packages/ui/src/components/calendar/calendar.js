/**
 * Milled – calendar (Alpine-Komponente)
 */
import { addDays, buildMonth, clampToRange, focusInMonth, isOutOfRange, monthLabel, parseISODate, shiftMonth, toISODate, weekEdge, weekdayLabels } from '../../lib/calendar.js';
import { boundValue } from '../../lib/forms.js';
import { bindHidden, publish } from '../../lib/publish.js';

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
        // wire:model sitzt am versteckten Feld: Startwert und Livewire-Updates von dort übernehmen (Audit A-09, C2-69).
        // Der Datepicker erbt init/destroy.
        init() {
            const read = () => {
                const iso = boundValue(this.$refs?.hidden);
                if (iso !== this.value) {
                    this.adopt(iso);
                }
            };
            this.stopHidden = bindHidden(this.$root, this.$refs?.hidden, () => {
                read();
                this.$nextTick(read);
            });
        },
        destroy() {
            this.stopHidden?.();
        },
        // Wert von außen übernehmen (ohne Meldung): Monat und Fokus-Tag ziehen mit
        adopt(iso) {
            const date = parseISODate(iso);
            if (!date) {
                this.value = '';
                return;
            }
            this.value = iso;
            this.focused = iso;
            this.year = date.getFullYear();
            this.month = date.getMonth();
        },
        weeks() {
            return buildMonth(this.year, this.month, this.weekStart);
        },
        title() {
            return monthLabel(this.year, this.month, this.locale);
        },
        weekdays() {
            return weekdayLabels(this.locale, this.weekStart);
        },
        // Volle Namen der Wochentage für die Spaltenköpfe (Screenreader, Audit C2-72)
        weekdayNames() {
            return weekdayLabels(this.locale, this.weekStart, 'long');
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
            publish(this.$refs?.hidden, iso);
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
            } else if (event.key === 'Home' || event.key === 'End') {
                // Wochenanfang bzw. -ende (Muster "Date Picker Dialog", Audit C2-71)
                event.preventDefault();
                this.focusDay(weekEdge(this.focused, this.weekStart, event.key === 'End'));
            } else if (event.key === 'PageUp' || event.key === 'PageDown') {
                // Bild auf/ab = Monat, mit Shift = Jahr
                event.preventDefault();
                const months = (event.key === 'PageUp' ? -1 : 1) * (event.shiftKey ? 12 : 1);
                const moved = shiftMonth(this.year, this.month, months);
                this.focusDay(focusInMonth(this.focused, moved.year, moved.month));
            }
        },
    };
}

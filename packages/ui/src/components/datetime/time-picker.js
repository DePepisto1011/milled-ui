/**
 * Milled – time picker (Alpine-Komponente)
 */
import { formatTime, parseTime, timeSlots } from '../../lib/calendar.js';
import { boundValue } from '../../lib/forms.js';
import { bindHidden, publish } from '../../lib/publish.js';

/**
 * Timepicker: wählbare Zeiten von "min" bis "max" im Abstand "step" (Minuten).
 * mode "list"    = eine einzige Liste aller Zeiten (Standard, wie ein normales Dropdown)
 * mode "columns" = Stunden- und Minutenspalte nebeneinander
 */
export function timePicker({ value = '', step = 30, min = '00:00', max = '23:59', mode = 'list' } = {}) {
    const slots = timeSlots(min, max, step);
    return {
        value,
        open: false,
        mode,
        slots,
        init() {
            // wire:model sitzt am versteckten Feld: Startwert und Livewire-Updates von dort übernehmen (Audit A-09)
            const read = () => {
                const time = boundValue(this.$refs.hidden);
                if (time !== this.value) {
                    this.value = time;
                }
            };
            this.stopHidden = bindHidden(this.$root, this.$refs.hidden, () => {
                read();
                this.$nextTick(read);
            });
            // Beim Öffnen die gewählte Zeit in die Mitte der Liste scrollen und fokussieren.
            this.$watch('open', (isOpen) => {
                if (!isOpen) {
                    return;
                }
                this.$nextTick(() => {
                    const selected = this.$root.querySelectorAll('.milled-time__option--selected');
                    selected.forEach((option) => {
                        const column = option.parentElement;
                        column.scrollTop = option.offsetTop - column.clientHeight / 2 + option.offsetHeight / 2;
                    });
                    (selected[0] ?? this.$root.querySelector('.milled-time__option'))?.focus({ preventScroll: true });
                });
            });
        },
        destroy() {
            this.stopHidden?.();
        },
        hour() {
            return parseTime(this.value)?.hour ?? null;
        },
        minute() {
            return parseTime(this.value)?.minute ?? null;
        },
        display() {
            return this.value;
        },
        label(n) {
            return String(n).padStart(2, '0');
        },
        // Roving-Tabindex (Audit C2-67): Tab-Stopp einer Liste ist die gewählte Zeit, sonst der erste Eintrag
        tabStop(items, selected) {
            return items.includes(selected) ? selected : items[0];
        },
        // Spalten-Modus: nur Stunden/Minuten anbieten, die in den Zeiten vorkommen
        hours() {
            return [...new Set(this.slots.map((s) => parseTime(s).hour))];
        },
        minutes() {
            const hour = this.hour() ?? parseTime(this.slots[0]).hour;
            return this.slots.filter((s) => parseTime(s).hour === hour).map((s) => parseTime(s).minute);
        },
        pick(time) {
            this.value = time;
            publish(this.$refs.hidden, time);
            if (this.mode === 'list') {
                this.open = false;
                this.$refs.field?.focus();
            }
        },
        setHour(h) {
            const wanted = this.minute() ?? 0;
            const options = this.slots.filter((s) => parseTime(s).hour === h);
            // Passt die bisherige Minute nicht, nimmt die Auswahl die erste erlaubte
            this.pick(options.includes(formatTime(h, wanted)) ? formatTime(h, wanted) : options[0]);
        },
        setMinute(m) {
            this.pick(formatTime(this.hour() ?? parseTime(this.slots[0]).hour, m));
        },
        // Pfeiltasten springen zwischen den Einträgen der Liste (Home/Ende an den Rand)
        moveFocus(delta, event) {
            const list = event.target.closest('.milled-time__column');
            const options = Array.from(list?.querySelectorAll('.milled-time__option') ?? []);
            const index = options.indexOf(event.target);
            const next = delta === 'first' ? 0 : delta === 'last' ? options.length - 1 : Math.max(0, Math.min(options.length - 1, index + delta));
            options[next]?.focus();
        },
        clear() {
            this.value = '';
            publish(this.$refs.hidden, '');
            this.open = false;
            this.$refs.field?.focus();
        },
    };
}

/**
 * Milled – Alpine-Komponenten für Formulare (Slider, OTP, Combobox)
 *
 * Was: Verhalten für Felder, die mehr als ein natives Element brauchen.
 * Warum: Jeder Wert wird in ein verstecktes <input> geschrieben und dort als "input"-Ereignis gemeldet.
 *        Dadurch funktionieren normale Formulare und Livewire (wire:model) ohne Sonderbehandlung.
 */
import { fillDigits, filterOptions, sliderPercent } from '../lib/forms.js';

/** Meldet einen neuen Wert an das versteckte Eingabefeld (damit Formulare/Livewire ihn sehen). */
function publish(input, value) {
    if (!input) {
        return;
    }
    input.value = value;
    input.dispatchEvent(new Event('input', { bubbles: true }));
    input.dispatchEvent(new Event('change', { bubbles: true }));
}

/** Slider: setzt die Variable --milled-fill für die farbige Spur und zeigt den Wert an. */
export function slider({ value = 0, min = 0, max = 100 } = {}) {
    return {
        value,
        min,
        max,
        get percent() {
            return sliderPercent(Number(this.value), this.min, this.max);
        },
    };
}

/** OTP/PIN: mehrere Einzelzellen, automatisches Weiterspringen, Einfügen eines ganzen Codes. */
export function otp({ length = 6, value = '', numeric = true } = {}) {
    return {
        length,
        numeric,
        digits: Array.from({ length }, (_, i) => (value[i] ?? '').trim()),
        get code() {
            return this.digits.join('');
        },
        cells() {
            return Array.from(this.$root.querySelectorAll('.milled-otp__cell'));
        },
        focusCell(index) {
            const cell = this.cells()[index];
            cell?.focus();
            cell?.select();
        },
        sync() {
            publish(this.$refs.hidden, this.code);
            if (this.code.length === this.length) {
                this.$dispatch('milled-otp-complete', { code: this.code });
            }
        },
        onInput(event, index) {
            // Nur das zuletzt getippte Zeichen zählt (falls schon eins in der Zelle stand).
            const typed = event.target.value.slice(-1);
            const result = fillDigits(this.digits, index, typed, this.numeric);
            // Ungültige Eingabe (z. B. Buchstabe im Zahlenfeld) wird zurückgesetzt.
            this.digits = result.digits;
            event.target.value = this.digits[index];
            if (typed !== '' && this.digits[index] !== '') {
                this.focusCell(Math.min(index + 1, this.length - 1));
            }
            this.sync();
        },
        onKeydown(event, index) {
            if (event.key === 'Backspace' && this.digits[index] === '') {
                event.preventDefault();
                this.digits[Math.max(index - 1, 0)] = '';
                this.focusCell(Math.max(index - 1, 0));
                this.sync();
            } else if (event.key === 'ArrowLeft') {
                event.preventDefault();
                this.focusCell(Math.max(index - 1, 0));
            } else if (event.key === 'ArrowRight') {
                event.preventDefault();
                this.focusCell(Math.min(index + 1, this.length - 1));
            }
        },
        onPaste(event, index) {
            event.preventDefault();
            const text = event.clipboardData?.getData('text') ?? '';
            const result = fillDigits(this.digits, index, text, this.numeric);
            this.digits = result.digits;
            this.cells().forEach((cell, i) => (cell.value = this.digits[i]));
            this.focusCell(result.next);
            this.sync();
        },
    };
}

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

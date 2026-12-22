/**
 * Milled – otp (Alpine-Komponente)
 */
import { boundValue, fillDigits } from '../lib/forms.js';
import { bindHidden, publish } from '../lib/publish.js';

/** OTP/PIN: mehrere Einzelzellen, automatisches Weiterspringen, Einfügen eines ganzen Codes. */
export function otp({ length = 6, value = '', numeric = true } = {}) {
    return {
        length,
        numeric,
        digits: Array.from({ length }, (_, i) => (value[i] ?? '').trim()),
        get code() {
            return this.digits.join('');
        },
        // wire:model sitzt am versteckten Feld: Startwert und Livewire-Updates (z. B. Zurücksetzen) von dort übernehmen
        init() {
            const read = () => {
                const value = boundValue(this.$refs.hidden);
                if (value !== this.code) {
                    this.digits = Array.from({ length: this.length }, (_, i) => (value[i] ?? '').trim());
                    this.cells().forEach((cell, i) => (cell.value = this.digits[i]));
                }
            };
            this.stopHidden = bindHidden(this.$root, this.$refs.hidden, () => {
                read();
                this.$nextTick(read);
            });
        },
        destroy() {
            this.stopHidden?.();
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

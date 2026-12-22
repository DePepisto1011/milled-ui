/**
 * Milled – slider (Alpine-Komponente)
 */
import { sliderPercent } from '../lib/forms.js';
import { onMorphed } from '../lib/livewire.js';

/**
 * Slider: setzt die Variable --milled-fill für die farbige Spur und zeigt den Wert an.
 * Der Wert kommt immer aus dem <input type="range"> (x-ref="range"): Dort sitzen name und wire:model. Startwert und
 * Livewire-Updates werden von dort gelesen (Audit A-09); ein eigenes x-model am Regler würde mit wire:model konkurrieren.
 */
export function slider({ value = 0, min = 0, max = 100 } = {}) {
    return {
        value,
        min,
        max,
        init() {
            const read = () => {
                // Ein Regler behält seinen Wert beim Morph (anders als ein verstecktes Feld), daher genügt value
                const current = this.$refs.range?.value ?? '';
                if (current !== '' && Number(current) !== Number(this.value)) {
                    this.value = Number(current);
                }
            };
            read();
            // Livewire setzt den Wert evtl. erst nach diesem Aufruf
            this.$nextTick?.(read);
            this.stopMorph = onMorphed(this.$root, () => {
                read();
                this.$nextTick?.(read);
            });
        },
        destroy() {
            this.stopMorph?.();
        },
        onInput(event) {
            this.value = Number(event.target.value);
        },
        get percent() {
            return sliderPercent(Number(this.value), this.min, this.max);
        },
    };
}

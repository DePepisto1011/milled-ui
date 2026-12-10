/**
 * Milled – slider (Alpine-Komponente)
 */
import { sliderPercent } from '../lib/forms.js';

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

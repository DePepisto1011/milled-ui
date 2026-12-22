import { boundValue } from './forms.js';
import { onMorphed } from './livewire.js';

/**
 * Milled – meldet einen neuen Wert an ein verstecktes Eingabefeld.
 *
 * Was: Setzt den Wert und löst "input" und "change" aus.
 * Warum: So sehen normale Formulare und Livewire (wire:model) den Wert, obwohl die sichtbare
 *        Oberfläche aus mehreren Elementen besteht (z. B. Datepicker, OTP, Select Menu).
 *
 * @param {HTMLInputElement|HTMLTextAreaElement|null|undefined} input
 * @param {string} value
 */
export function publish(input, value) {
    if (!input) {
        return;
    }
    input.value = value;
    input.dispatchEvent(new Event('input', { bubbles: true }));
    input.dispatchEvent(new Event('change', { bubbles: true }));
}

/**
 * Verbindet eine zusammengesetzte Komponente mit ihrem versteckten Wert-Feld (ARCHITECTURE-CONTRACT 6.2, Audit A-09).
 *
 * - liest den Wert beim Start und nach jedem Livewire-Update (wire:model kann ihn vom Server geändert haben),
 * - meldet "blur" am versteckten Feld, sobald der Fokus die Komponente verlässt (sonst greift wire:model.blur nie,
 *   denn ein verstecktes Feld bekommt selbst keinen Fokus).
 *
 * @param {Element} root Wurzel der Komponente
 * @param {HTMLInputElement|HTMLTextAreaElement|null|undefined} input verstecktes Feld mit name / wire:model
 * @param {(value: string) => void} read übernimmt den Feldwert in den Zustand der Komponente
 * @param {object} [win] Fenster (für Tests)
 * @returns {() => void} Aufräumfunktion (für destroy())
 */
export function bindHidden(root, input, read, win = globalThis.window) {
    if (!root || !input) {
        return () => {};
    }

    // boundValue: nach einem Morph steht im versteckten Feld wieder der Startwert vom Server; die Bindung (wire:model/x-model) kennt den aktuellen
    const sync = () => read(boundValue(input));
    sync();

    const stopMorph = onMorphed(root, sync, win);
    const onFocusOut = (event) => {
        if (!event.relatedTarget || !root.contains(event.relatedTarget)) {
            input.dispatchEvent(new Event('blur'));
        }
    };
    root.addEventListener('focusout', onFocusOut);

    return () => {
        stopMorph();
        root.removeEventListener('focusout', onFocusOut);
    };
}

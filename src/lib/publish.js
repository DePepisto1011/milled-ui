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

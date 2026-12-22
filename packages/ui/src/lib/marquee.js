/**
 * Milled – Marquee: Kopie für die nahtlose Schleife (testbar, ohne Alpine)
 *
 * Was: Die Kopie neben dem Inhalt darf weder IDs noch Feldnamen noch wire:-/Alpine-Attribute tragen: sonst gäbe es doppelte IDs,
 *      doppelte Formularwerte und Alpine/Livewire würden die Kopie ein zweites Mal verdrahten.
 */

/**
 * Muss das Attribut aus der Kopie entfernt werden?
 *
 * @param {string} name
 * @returns {boolean}
 */
export function isCopyUnsafe(name) {
    return ['id', 'name', 'for', 'form'].includes(name) || /^(wire:|x-|x:|:)/.test(name) || name.startsWith('@');
}

/**
 * Entfernt unsichere Attribute aus einem Element und allen Nachfahren (Element-API: attributes, removeAttribute, querySelectorAll).
 *
 * @param {Element} root
 * @returns {Element} dasselbe Element
 */
export function stripCopy(root) {
    for (const element of [root, ...root.querySelectorAll('*')]) {
        for (const { name } of [...element.attributes]) {
            if (isCopyUnsafe(name)) {
                element.removeAttribute(name);
            }
        }
    }
    return root;
}

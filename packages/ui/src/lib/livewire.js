/**
 * Milled – Nachlauf nach einem Livewire-Update (ARCHITECTURE-CONTRACT 6.3)
 *
 * Was: Ruft callback auf, sobald Livewire eine Komponente neu gemorpht hat, in der el liegt.
 * Warum: Manche Komponenten halten Zustand im Browser, den der Server nicht kennt (Sortierung, Layout aus localStorage,
 *        Werte in versteckten Feldern). Nach dem Morph muss dieser Zustand neu angewendet bzw. neu gelesen werden.
 *        Ohne Livewire passiert nichts; die Komponente funktioniert dann wie bisher.
 *
 * @param {Element} el Wurzel der Milled-Komponente
 * @param {() => void} callback
 * @param {{ Livewire?: { hook: (name: string, fn: (payload: { el: Element }) => void) => (() => void) | void } }} [win]
 * @returns {() => void} Aufräumfunktion (für destroy())
 */
/** Liegt el im Dokument zwischen den beiden Markern? (Node.DOCUMENT_POSITION_FOLLOWING = 4, PRECEDING = 2) */
function isBetween(el, startNode, endNode) {
    if (!startNode || !endNode || typeof startNode.compareDocumentPosition !== 'function') {
        return false;
    }
    return Boolean(startNode.compareDocumentPosition(el) & 4) && Boolean(endNode.compareDocumentPosition(el) & 2);
}

export function onMorphed(el, callback, win = globalThis.window) {
    const livewire = win?.Livewire;
    if (!el || typeof livewire?.hook !== 'function') {
        return () => {};
    }

    let active = true;
    const stops = [
        livewire.hook('morphed', ({ el: root }) => {
            if (active && root && (root === el || root.contains(el))) {
                callback();
            }
        }),
        // Livewire-Islands (wire:island) morphen nur den Bereich zwischen zwei Kommentar-Markern
        livewire.hook('island.morphed', ({ startNode, endNode }) => {
            if (active && isBetween(el, startNode, endNode)) {
                callback();
            }
        }),
    ];

    return () => {
        active = false;
        stops.forEach((stop) => typeof stop === 'function' && stop());
    };
}

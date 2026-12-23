/**
 * Milled – Rückgängig für entfernte Elemente (ohne Alpine, daher testbar)
 *
 * Was: Ein entferntes Element (z. B. eine gelöschte Kanban-Karte) an seine alte Stelle zurücksetzen, höchstens einmal.
 * Warum: Löschen ohne Rückfrage braucht ein Rückgängig (Befund C5-33). Die Komponente gibt die Funktion im Ereignis mit
 *        (detail.undo), die Seite entscheidet, wie sie es anbietet (z. B. als Knopf in einer Meldung).
 */

/**
 * Element wieder einsetzen: vor seinem alten Nachfolger, falls der noch in derselben Liste steht, sonst ans Ende.
 *
 * @param {{insertBefore: Function, appendChild: Function, contains: Function}} parent  Liste, aus der das Element kam
 * @param {object} node             das entfernte Element
 * @param {object|null} reference   alter Nachfolger (nextElementSibling vor dem Entfernen)
 */
export function reinsert(parent, node, reference) {
    if (reference && reference !== node && parent.contains(reference)) {
        parent.insertBefore(node, reference);
    } else {
        parent.appendChild(node);
    }
}

/**
 * Eine Rückgängig-Funktion, die nur einmal wirkt. restore() darf false liefern (z. B. weil die Liste weg ist); dann bleibt
 * die Funktion für einen weiteren Versuch offen.
 *
 * @param {() => boolean|void} restore
 * @returns {() => boolean}  true, wenn diesmal zurückgesetzt wurde
 */
export function once(restore) {
    let done = false;
    return () => {
        if (done) {
            return false;
        }
        done = restore() !== false;
        return done;
    };
}

/**
 * Milled – Schließen mit Esc und Klick außerhalb (gemeinsame Logik hinter x-milled-dismiss)
 *
 * Statt in jeder Komponente eigene Esc- und click.outside-Attribute zu schreiben, meldet die Directive nur noch, DASS
 * etwas geschlossen werden soll und WARUM; was dabei passiert (schließen, Fokus zurück), entscheidet die Komponente.
 */

/**
 * Hört auf Esc und Klicks außerhalb von el, solange isOpen() wahr ist, und ruft dann dismiss(reason, event) auf
 * (reason: 'escape' | 'outside').
 *
 * @param {Element} el
 * @param {{isOpen: () => boolean, dismiss: (reason: 'escape'|'outside', event: Event) => void, escape?: boolean, outside?: boolean, window?: boolean, stop?: boolean, doc?: Document, win?: Window}} options
 *   window = Esc gilt überall auf der Seite (sonst nur, wenn der Fokus in el liegt); stop = Esc nicht weiterreichen,
 *   wenn es etwas geschlossen hat (damit z. B. ein Dialog darum herum offen bleibt)
 * @returns {() => void} Aufräumfunktion
 */
export function onDismiss(el, { isOpen, dismiss, escape = true, outside = true, window: onWindow = false, stop = false, doc = globalThis.document, win = globalThis.window }) {
    const cleanups = [];

    if (escape) {
        const target = onWindow ? win : el;
        const onKey = (event) => {
            if (event.key !== 'Escape' || !isOpen()) {
                return;
            }
            if (stop) {
                event.stopPropagation();
            }
            dismiss('escape', event);
        };
        target.addEventListener('keydown', onKey);
        cleanups.push(() => target.removeEventListener('keydown', onKey));
    }

    if (outside) {
        const onClick = (event) => {
            if (!isOpen() || el.contains(event.target)) {
                return;
            }
            dismiss('outside', event);
        };
        doc.addEventListener('click', onClick);
        cleanups.push(() => doc.removeEventListener('click', onClick));
    }

    return () => cleanups.forEach((cleanup) => cleanup());
}

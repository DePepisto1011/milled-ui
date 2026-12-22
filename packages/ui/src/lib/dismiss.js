/**
 * Milled – Schließen mit Esc und Klick außerhalb (gemeinsame Logik hinter x-milled-dismiss)
 *
 * Statt in jeder Komponente eigene Esc- und click.outside-Attribute zu schreiben, meldet die Directive nur noch, DASS
 * etwas geschlossen werden soll und WARUM; was dabei passiert (schließen, Fokus zurück), entscheidet die Komponente.
 */
import { claimEscape, escapeClaimed, registerDismissLayer } from './overlay.js';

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
            // Hat schon eine andere Ebene (z. B. ein Overlay darüber) auf dieses Esc geschlossen, bleibt diese offen
            if (event.key !== 'Escape' || !isOpen() || escapeClaimed(event)) {
                return;
            }
            if (stop) {
                event.stopPropagation();
            }
            claimEscape(event);
            dismiss('escape', event);
        };
        target.addEventListener('keydown', onKey);
        cleanups.push(() => target.removeEventListener('keydown', onKey));
        // Beim Overlay-Kern anmelden: liegt diese Ebene offen in einem Modal, schließt Esc nur sie und nicht das Modal (C3-05)
        // (Nur Ebenen mit .window: alle anderen bekommen Esc am Element, also vor dem Kern am document, und melden es dort als erledigt.)
        if (onWindow) {
            cleanups.push(registerDismissLayer({ el, isOpen }));
        }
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

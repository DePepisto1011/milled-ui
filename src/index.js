/**
 * Milled – Einstiegspunkt für JavaScript
 *
 * Was: Ein Alpine.js-Plugin. Hier werden später alle Direktiven und Helfer
 *      (Modal, Dropdown, Datepicker, Toast …) registriert.
 * Warum: Ein Plugin lässt sich mit einer Zeile einbinden:
 *        Alpine.plugin(milled);
 *
 * @param {import('alpinejs').Alpine} Alpine Die Alpine-Instanz des Projekts.
 */
export default function milled(Alpine) {
    // Platzhalter: Komponenten werden ab Meilenstein M2 ergänzt.
    Alpine.store('milled', { version: '0.0.1' });
}

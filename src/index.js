/**
 * Milled – Einstiegspunkt für JavaScript
 *
 * Was: Ein Alpine.js-Plugin. Es registriert alle Komponenten, die Verhalten brauchen
 *      (Dropdown, Modal, Datepicker, Toast …).
 * Warum: Ein Plugin lässt sich mit einer Zeile einbinden:
 *        Alpine.plugin(milled);
 *
 * @param {import('alpinejs').Alpine} Alpine Die Alpine-Instanz des Projekts.
 */
import { dropdown, contextMenu, command } from './components/dropdown.js';

export default function milled(Alpine) {
    Alpine.store('milled', { version: '0.1.0' });

    // M2: Menüs
    Alpine.data('milledDropdown', dropdown);
    Alpine.data('milledContextMenu', contextMenu);
    Alpine.data('milledCommand', command);
}

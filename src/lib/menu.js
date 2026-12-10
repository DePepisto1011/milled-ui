/**
 * Milled – gemeinsame Menü-Logik (Dropdown, Context-Menu, Popover)
 *
 * Was: Funktionen für Tastatursteuerung in Menüs (Pfeiltasten, Home/Ende).
 * Warum: Dropdown und Context-Menu verhalten sich gleich. Der Code steht nur einmal hier,
 *        damit Fehler an einer Stelle behoben werden können.
 */

/** Selektor für alle bedienbaren Menüeinträge (deaktivierte werden übersprungen). */
export const MENU_ITEM_SELECTOR =
    ':is([role="menuitem"], [role="menuitemcheckbox"]):not([disabled]):not([aria-disabled="true"])';

/**
 * Verbindet einen Auslöser (Button/Link) mit dem Fenster, das er öffnet – für Screenreader.
 * Setzt aria-haspopup, hält aria-expanded aktuell und benennt das Fenster nach dem Auslöser.
 * Das gehört auf den Button selbst und nicht auf den umgebenden Container.
 *
 * @param {HTMLElement|null} wrapper  Element, das den Auslöser enthält
 * @param {HTMLElement|null} popup    Das geöffnete Fenster (Menü/Dialog)
 * @param {string} kind               "menu" oder "dialog"
 * @returns {HTMLElement|null} Der gefundene Auslöser
 */
export function linkTrigger(wrapper, popup, kind) {
    const trigger = wrapper?.querySelector('button, a[href], [tabindex]') ?? null;
    if (!trigger) {
        return null;
    }
    if (!trigger.id) {
        trigger.id = `milled-trigger-${Math.random().toString(36).slice(2, 8)}`;
    }
    trigger.setAttribute('aria-haspopup', kind);
    trigger.setAttribute('aria-expanded', 'false');
    popup?.setAttribute('aria-labelledby', trigger.id);
    return trigger;
}

/**
 * Liefert alle bedienbaren Einträge innerhalb eines Elements.
 * @param {HTMLElement} root
 * @returns {HTMLElement[]}
 */
export function menuItems(root) {
    return root ? Array.from(root.querySelectorAll(MENU_ITEM_SELECTOR)) : [];
}

/**
 * Berechnet den Index, der nach einem Schritt (z. B. +1 oder -1) fokussiert werden soll.
 * Am Ende springt der Fokus wieder an den Anfang (und umgekehrt).
 * @param {number} current Aktueller Index (-1, wenn nichts fokussiert ist)
 * @param {number} delta   Schrittweite
 * @param {number} length  Anzahl der Einträge
 * @returns {number}
 */
export function nextIndex(current, delta, length) {
    if (length === 0) {
        return -1;
    }
    if (current < 0) {
        return delta > 0 ? 0 : length - 1;
    }
    return (current + delta + length) % length;
}

/**
 * Gemeinsame Methoden für Alpine-Komponenten mit einem Menü (this.$refs.menu).
 * Wird in die jeweilige Komponente "hineingemischt" (Spread-Syntax).
 */
export const menuKeyboard = {
    focusItem(index) {
        const items = menuItems(this.$refs.menu);
        if (items.length === 0) {
            return;
        }
        const target = index < 0 ? items.length - 1 : Math.min(index, items.length - 1);
        items[target].focus();
    },
    moveFocus(delta) {
        const items = menuItems(this.$refs.menu);
        const current = items.indexOf(document.activeElement);
        const next = nextIndex(current, delta, items.length);
        if (next >= 0) {
            items[next].focus();
        }
    },
};

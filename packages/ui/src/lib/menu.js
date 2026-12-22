/**
 * Milled – gemeinsame Menü-Logik (Dropdown, Context-Menu, Popover)
 *
 * Was: Funktionen für Tastatursteuerung in Menüs (Pfeiltasten, Home/Ende, Typeahead).
 * Warum: Dropdown und Context-Menu verhalten sich gleich. Der Code steht nur einmal hier,
 *        damit Fehler an einer Stelle behoben werden können.
 */

/** Selektor für alle bedienbaren Menüeinträge (deaktivierte werden übersprungen). */
export const MENU_ITEM_SELECTOR =
    ':is([role="menuitem"], [role="menuitemcheckbox"]):not([disabled]):not([aria-disabled="true"])';

/** So lange (ms) sammelt die Typeahead-Suche getippte Buchstaben zu einem Suchwort. */
export const TYPEAHEAD_DELAY = 500;

let triggerCount = 0;

/**
 * Verbindet einen Auslöser (Button/Link) mit dem Fenster, das er öffnet – für Screenreader.
 * Setzt aria-haspopup, aria-expanded und benennt das Fenster nach dem Auslöser. Das gehört auf den Button selbst und nicht
 * auf den umgebenden Container. Steht das schon im Server-HTML (Dropdown, Popover), bleibt es unverändert: dann ist das
 * hier nur die Rückfalllösung für Auslöser ohne Knopf im Server-HTML.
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
        triggerCount += 1;
        trigger.id = popup?.id ? `${popup.id}-trigger` : `milled-trigger-${triggerCount}`;
    }
    if (!trigger.hasAttribute('aria-haspopup')) {
        trigger.setAttribute('aria-haspopup', kind);
    }
    if (!trigger.hasAttribute('aria-expanded')) {
        trigger.setAttribute('aria-expanded', 'false');
    }
    if (popup && !popup.hasAttribute('aria-labelledby') && !popup.hasAttribute('aria-label')) {
        popup.setAttribute('aria-labelledby', trigger.id);
    }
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
 * Typeahead (APG Menu): welcher Eintrag passt zum getippten Suchwort?
 * Ein einzelner Buchstabe (oder derselbe Buchstabe mehrfach) springt zum nächsten Eintrag mit diesem Anfang, ab dem aktuellen
 * weiter und am Ende wieder von vorn. Ein längeres Suchwort sucht ab dem aktuellen Eintrag (er darf selbst passen).
 *
 * @param {string[]} labels  Beschriftungen der Einträge (klein geschrieben, ohne Leerraum am Rand)
 * @param {string} query     bisher getipptes Suchwort
 * @param {number} current   Index des aktuellen Eintrags (-1 = keiner)
 * @returns {number} Index des Treffers oder -1
 */
export function typeaheadIndex(labels, query, current = -1) {
    const length = labels.length;
    const search = String(query ?? '').toLowerCase();
    if (length === 0 || search === '') {
        return -1;
    }
    const repeated = [...search].every((char) => char === search[0]);
    const needle = repeated ? search[0] : search;
    const start = repeated ? current + 1 : Math.max(current, 0);
    for (let offset = 0; offset < length; offset += 1) {
        const index = (((start + offset) % length) + length) % length;
        if (labels[index].startsWith(needle)) {
            return index;
        }
    }
    return -1;
}

/** Beschriftung eines Eintrags für die Typeahead-Suche (ohne Hinweis und Kürzel rechts). */
function itemLabel(item) {
    const label = item.querySelector?.('[data-milled-label]') ?? item;
    return String(label.textContent ?? '').trim().toLowerCase();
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
    /** Buchstabe getippt: zum passenden Eintrag springen (Suchwort sammelt 500 ms lang, C3-26). */
    typeahead(event) {
        if (!event || event.ctrlKey || event.metaKey || event.altKey || typeof event.key !== 'string' || event.key.length !== 1 || event.key === ' ') {
            return;
        }
        const now = Date.now();
        this.milledTypeahead = now - (this.milledTypeaheadAt ?? 0) > TYPEAHEAD_DELAY ? event.key : (this.milledTypeahead ?? '') + event.key;
        this.milledTypeaheadAt = now;
        const items = menuItems(this.$refs.menu);
        const index = typeaheadIndex(items.map(itemLabel), this.milledTypeahead, items.indexOf(document.activeElement));
        if (index >= 0) {
            event.preventDefault?.();
            items[index].focus();
        }
    },
};

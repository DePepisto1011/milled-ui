/**
 * Milled – Fokus-Hilfen für Modal, Drawer und andere Overlays
 *
 * Was: Findet fokussierbare Elemente und berechnet, wohin die Tab-Taste springen soll.
 * Warum: In einem offenen Dialog darf der Fokus nicht nach hinten auf die Seite wandern ("Fokus-Falle"),
 *        sonst verlieren Tastatur- und Screenreader-Nutzer die Orientierung.
 */

/** Selektor für alles, was per Tastatur erreichbar ist. */
export const FOCUSABLE_SELECTOR = [
    'a[href]',
    'button:not([disabled])',
    'input:not([disabled]):not([type="hidden"])',
    'select:not([disabled])',
    'textarea:not([disabled])',
    '[tabindex]:not([tabindex="-1"])',
    '[contenteditable="true"]',
].join(',');

/**
 * Alle sichtbaren, fokussierbaren Elemente innerhalb eines Containers.
 * @param {HTMLElement|null} root
 * @returns {HTMLElement[]}
 */
export function focusables(root) {
    if (!root) {
        return [];
    }
    return Array.from(root.querySelectorAll(FOCUSABLE_SELECTOR)).filter((el) => el.offsetParent !== null);
}

/**
 * Berechnet das nächste Fokusziel bei Tab / Shift+Tab (mit Umbruch an den Enden).
 * @param {number} current   Index des aktuell fokussierten Elements (-1 = keines davon)
 * @param {number} length    Anzahl fokussierbarer Elemente
 * @param {boolean} backwards true bei Shift+Tab
 * @returns {number} Index oder -1, wenn es nichts zu fokussieren gibt
 */
export function nextFocusIndex(current, length, backwards = false) {
    if (length === 0) {
        return -1;
    }
    if (current < 0) {
        return backwards ? length - 1 : 0;
    }
    return (current + (backwards ? -1 : 1) + length) % length;
}

/**
 * Fokus-Falle: hält Tab und Shift+Tab innerhalb von root (mit Umbruch an den Enden). Andere Tasten bleiben unberührt.
 * Gibt es in root nichts Fokussierbares, bekommt root selbst den Fokus (braucht dann tabindex="-1").
 *
 * @param {HTMLElement|null} root
 * @param {KeyboardEvent} event
 * @param {Document} [doc]
 */
export function trapFocus(root, event, doc = globalThis.document) {
    if (!root) {
        return;
    }
    cycleFocus(focusables(root), event, root, doc);
}

/**
 * Fokus-Falle über eine feste Liste: Tab und Shift+Tab wandern nur zwischen items (mit Umbruch an den Enden), z. B. zwischen
 * dem Menü-Knopf in der Kopfzeile und den Links eines Handy-Menüs, das am Ende des body liegt.
 *
 * @param {HTMLElement[]} items     fokussierbare Elemente in Tab-Reihenfolge
 * @param {KeyboardEvent} event
 * @param {HTMLElement|null} [fallback] bekommt den Fokus, wenn items leer ist
 * @param {Document} [doc]
 */
export function cycleFocus(items, event, fallback = null, doc = globalThis.document) {
    if (event.key !== 'Tab') {
        return;
    }
    event.preventDefault();
    const next = nextFocusIndex(items.indexOf(doc.activeElement), items.length, event.shiftKey);
    (items[next] ?? fallback)?.focus();
}

/**
 * Ist ein Element ein erreichbares Fokusziel? Verbunden, nicht gesperrt und sichtbar (ein per display: none verstecktes Element hat
 * kein offsetParent und keine Rechtecke).
 * @param {HTMLElement|null|undefined} el
 * @returns {boolean}
 */
export function canFocus(el) {
    if (!el || typeof el.focus !== 'function' || el.disabled || el.isConnected === false) {
        return false;
    }
    return el.offsetParent !== null || (el.getClientRects?.().length ?? 0) > 0;
}

/**
 * Fokus retten, wenn ein Element ausgeblendet oder entfernt wird (x-show, x-if, Livewire), damit er nicht auf <body> fällt.
 *
 * Aufruf VOR dem Ausblenden: merkt sich, ob der Fokus in el liegt, und gibt eine Funktion zurück, die man NACH dem Ausblenden
 * (z. B. in $nextTick) aufruft. Sie setzt den Fokus auf das erste erreichbare Ziel aus fallback, aber nur, wenn er vorher in el lag
 * und jetzt verloren ist (auf body, auf nichts oder auf einem nun versteckten oder gesperrten Element). Hat inzwischen jemand
 * anderes den Fokus gesetzt, bleibt er dort.
 *
 * @param {HTMLElement|null} el  der Bereich, der verschwindet (oder der Knopf selbst)
 * @param {HTMLElement|(() => HTMLElement|null)|Array<HTMLElement|(() => HTMLElement|null)|null>|null} fallback  Ziele in Reihenfolge;
 *        Funktionen werden erst beim Wiederherstellen ausgewertet (das Ziel kann dann neu gerendert sein)
 * @param {{doc?: Document, preventScroll?: boolean}} [options]
 * @returns {() => HTMLElement|null} setzt den Fokus und gibt das Ziel zurück (oder null)
 */
export function focusAfterHide(el, fallback, { doc = globalThis.document, preventScroll = false } = {}) {
    const before = doc?.activeElement ?? null;
    const hadFocus = !!el && !!before && (before === el || !!el.contains?.(before));
    return () => {
        if (!hadFocus) {
            return null;
        }
        const now = doc.activeElement;
        // Der Fokus steht noch (oder schon wieder) auf einem sichtbaren, bedienbaren Element: nichts tun
        if (now && now !== doc.body && canFocus(now)) {
            return null;
        }
        const candidates = (Array.isArray(fallback) ? fallback : [fallback]).map((item) => (typeof item === 'function' ? item() : item));
        const target = candidates.find((candidate) => canFocus(candidate)) ?? null;
        target?.focus(preventScroll ? { preventScroll: true } : undefined);
        return target;
    };
}

/**
 * Ziel für Pfeiltasten in einer Gruppe von Knöpfen (z. B. Action Bar): Schritt vor/zurück mit Umbruch, 'first'/'last' für Pos1/Ende.
 * @param {number} current  Index des aktuell fokussierten Elements (-1 = keines davon)
 * @param {number|'first'|'last'} direction
 * @param {number} length
 * @returns {number} Index oder -1, wenn es nichts zu fokussieren gibt
 */
export function stepIndex(current, direction, length) {
    if (length === 0) {
        return -1;
    }
    if (direction === 'first') {
        return 0;
    }
    if (direction === 'last') {
        return length - 1;
    }
    return nextFocusIndex(current, length, Number(direction) < 0);
}

/** Markiert Elemente, deren tabindex ein Roving-Tabindex verwaltet (auch die mit tabindex="-1"). */
export const ROVING_ATTRIBUTE = 'data-milled-roving';

/**
 * Elemente einer Werkzeugleiste mit Roving-Tabindex: alles Fokussierbare plus die schon verwalteten Elemente (die stehen auf
 * tabindex -1 und fallen sonst aus FOCUSABLE_SELECTOR heraus). Gesperrte und versteckte Elemente zählen nicht.
 * @param {HTMLElement|null} root
 * @returns {HTMLElement[]}
 */
export function rovingItems(root) {
    if (!root) {
        return [];
    }
    return Array.from(root.querySelectorAll(`${FOCUSABLE_SELECTOR},[${ROVING_ATTRIBUTE}]`)).filter((el) => !el.disabled && el.offsetParent !== null);
}

/**
 * Roving-Tabindex (APG Toolbar, Befund C3-53): genau ein Element ist per Tab erreichbar (tabindex 0), alle anderen stehen auf -1
 * und werden mit den Pfeiltasten erreicht.
 * @param {Array<{tabIndex: number, setAttribute: Function}>} items
 * @param {number} active  Index des Elements, das der Tab-Stopp wird (wird in den gültigen Bereich gezogen)
 * @returns {number} der tatsächlich gesetzte Index (-1 bei leerer Liste)
 */
export function rovingTabindex(items, active) {
    if (items.length === 0) {
        return -1;
    }
    const index = Math.min(Math.max(0, Number.isInteger(active) ? active : 0), items.length - 1);
    items.forEach((item, i) => {
        item.setAttribute(ROVING_ATTRIBUTE, '');
        item.tabIndex = i === index ? 0 : -1;
    });
    return index;
}

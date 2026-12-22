/**
 * Milled – gemeinsamer Overlay-Kern (Modal, Drawer, Befehlspalette, Suche, Handy-Menü, Sidebar als Off-Canvas)
 *
 * Was: Ein Stapel offener Overlays. Nur das oberste reagiert auf Esc und Klick außerhalb, liegt oben (z-index über
 *      --milled-overlay-layer) und hält den Fokus (Fokusfalle). Dazu die Scroll-Sperre mit Zähler, die Fokus-Rückgabe an
 *      den Auslöser, optional inert für alles außerhalb und das Ereignis milled-overlay-state ({ name, type, open }) am window.
 * Warum: Vorher hatte jedes Overlay eigene Fokusfalle, Sperre und Esc-Logik (Befund A-10). Mehrere Esc-Listener am window
 *        schlossen gestapelte Overlays gleichzeitig (C3-05, C3-09), und das zuletzt geöffnete lag je nach Art dahinter (C3-04).
 *
 * Ein Overlay meldet sich mit createOverlay(…) an und ruft opened() bzw. closed() auf, wenn sich sein Zustand ändert.
 * Was beim Schließen passiert (Zustand auf false setzen), entscheidet die Komponente in dismiss(reason, event).
 */
import { cycleFocus, focusables } from './focus.js';
import { lockScroll, unlockScroll } from './scroll-lock.js';

/** Offene Overlays, das zuletzt geöffnete steht am Ende. */
const stack = [];

/** Offene Esc-Ebenen von x-milled-dismiss (Dropdown, Popover …): liegen sie im obersten Overlay, gehört Esc ihnen. */
const dismissLayers = new Set();

/** Elemente, die der Kern inert gesetzt hat (nur diese hebt er wieder auf). */
const inerted = new Set();

/** Esc-Ereignisse, die schon etwas geschlossen haben (damit nicht noch eine Ebene darunter schließt). */
const claimed = new WeakSet();

let escapeTarget = null;

/**
 * Ziel eines Ereignisses milled-open / milled-close: { name, type }. Der Name steht als Text ("warenkorb"), als { name: "warenkorb" }
 * (Livewire: $this->dispatch('milled-open', name: 'warenkorb')) oder als ["warenkorb"]; type ist optional (modal | drawer | search | command)
 * und begrenzt das Ereignis auf diese Art (modal-trigger öffnet nur Modals, drawer-trigger nur Drawer).
 */
export function overlayTarget(detail) {
    if (typeof detail === 'string') {
        return { name: detail, type: null };
    }

    const name = detail?.name ?? (Array.isArray(detail) ? detail[0] : null);
    const type = detail?.type;

    return { name: typeof name === 'string' ? name : null, type: typeof type === 'string' ? type : null };
}

/**
 * Gilt ein Ereignis milled-open / milled-close für dieses Overlay? Der Name muss passen, eine angegebene Art ebenfalls.
 * Beim Schließen (closing) gilt ein Ereignis ohne Namen für alle Overlays (wie bei Modal und Drawer).
 *
 * @param {unknown} detail  event.detail
 * @param {string} name     Name des Overlays
 * @param {string|null} type Art des Overlays (modal | drawer | search | command)
 * @param {boolean} [closing]
 * @returns {boolean}
 */
export function overlayMatches(detail, name, type, closing = false) {
    const target = overlayTarget(detail);

    if (closing && target.name === null) {
        return true;
    }

    return target.name === name && (target.type === null || target.type === type);
}

/** Merkt ein Esc-Ereignis als erledigt (z. B. hat ein Dropdown darauf geschlossen). */
export function claimEscape(event) {
    if (event && typeof event === 'object') {
        claimed.add(event);
    }
}

/** Hat schon eine Milled-Ebene (Overlay oder x-milled-dismiss) auf dieses Esc-Ereignis etwas geschlossen? */
export function escapeClaimed(event) {
    return !!event && typeof event === 'object' && claimed.has(event);
}

/**
 * Meldet eine Esc-Ebene von x-milled-dismiss an. Ist sie offen und liegt im obersten Overlay, schließt Esc nur sie,
 * nicht das Overlay darum herum (unabhängig davon, in welcher Reihenfolge die Listener angemeldet wurden).
 *
 * @param {{el: Element, isOpen: () => boolean}} layer
 * @returns {() => void} Abmelden
 */
export function registerDismissLayer(layer) {
    dismissLayers.add(layer);
    return () => dismissLayers.delete(layer);
}

/** Offene Overlays von unten nach oben (für Tests und Entwickler-Werkzeuge). */
export function openOverlays() {
    return stack.slice();
}

/** Das oberste offene Overlay oder null. */
export function topOverlay() {
    return stack[stack.length - 1] ?? null;
}

/** Hat das oberste Overlay eine offene Esc-Ebene (Dropdown …) in sich? */
function innerLayerOpen(entry) {
    const panel = entry.panel();
    if (!panel) {
        return false;
    }
    for (const layer of dismissLayers) {
        if (layer.el !== panel && panel.contains?.(layer.el) && layer.isOpen()) {
            return true;
        }
    }
    return false;
}

/** Ein einziger Esc-Listener für alle Overlays: nur das oberste schließt. */
function onEscape(event) {
    // Schon erledigt: eine Ebene darin hat geschlossen oder ein Feld hat Esc selbst verbraucht (preventDefault, z. B. Combobox)
    if (event.key !== 'Escape' || escapeClaimed(event) || event.defaultPrevented) {
        return;
    }
    const top = topOverlay();
    if (!top || innerLayerOpen(top)) {
        return;
    }
    // Auch ein nicht schließbares Overlay (closeable=false) verschluckt Esc, damit darunter nichts schließt
    event.preventDefault?.();
    claimEscape(event);
    if (top.escape()) {
        top.dismiss('escape', event);
    }
}

function listenEscape(doc) {
    if (escapeTarget || !doc?.addEventListener) {
        return;
    }
    escapeTarget = doc;
    // Am document (nicht am window): läuft vor den .window-Listenern der Seite (Menü-Knopf, Tooltip), die Esc dann als erledigt sehen
    doc.addEventListener('keydown', onEscape);
}

function unlistenEscape() {
    if (!escapeTarget || stack.length > 0) {
        return;
    }
    escapeTarget.removeEventListener('keydown', onEscape);
    escapeTarget = null;
}

/** Ebene im Stapel als CSS-Variable (z-index: calc(var(--milled-z-modal) + var(--milled-overlay-layer))). */
function applyLayers() {
    stack.forEach((entry, index) => entry.layer()?.style?.setProperty('--milled-overlay-layer', String(index + 1)));
}

/**
 * inert für alles außerhalb des obersten Overlays (nur wenn es inert verlangt): von dessen Element bis zum body bekommen
 * alle Geschwister inert. Wird bei jeder Änderung des Stapels neu berechnet, damit auch Schließen außer der Reihe stimmt.
 */
function applyInert() {
    inerted.forEach((el) => el.removeAttribute?.('inert'));
    inerted.clear();
    const top = topOverlay();
    if (!top || !top.inert) {
        return;
    }
    let node = top.layer() ?? top.panel();
    const body = node?.ownerDocument?.body;
    while (node && node !== body && node.parentElement) {
        for (const sibling of Array.from(node.parentElement.children)) {
            if (sibling === node || sibling.hasAttribute?.('inert') || !keepsInert(sibling)) {
                continue;
            }
            sibling.setAttribute('inert', '');
            inerted.add(sibling);
        }
        node = node.parentElement;
    }
}

/** Live-Regionen (Toasts, Ansagen), Skripte und Vorlagen bleiben unberührt. */
function keepsInert(el) {
    const tag = String(el.tagName ?? '').toUpperCase();
    if (['SCRIPT', 'STYLE', 'TEMPLATE', 'LINK'].includes(tag)) {
        return false;
    }
    return !el.matches?.('[aria-live], [data-milled-keep-active]');
}

/**
 * Meldet ein Overlay am Kern an.
 *
 * @param {{
 *   name?: string|null, type?: string|null,
 *   panel: () => HTMLElement|null,          Fläche mit Fokusfalle (role="dialog")
 *   layer?: () => HTMLElement|null,         Element, das die Ebene (z-index) bekommt (Standard: panel)
 *   focusItems?: () => HTMLElement[],       eigene Tab-Reihenfolge (z. B. Menü-Knopf + Menü)
 *   initialFocus?: () => HTMLElement|null,  Ziel beim Öffnen (Standard: [autofocus], erstes fokussierbares Element, panel)
 *   dismiss: (reason: 'escape'|'outside', event?: Event) => void,
 *   escape?: () => boolean,                 schließt Esc das Overlay? (Standard: ja)
 *   inert?: boolean, scrollLock?: boolean, returnFocus?: boolean,
 *   doc?: Document, win?: Window,
 * }} options
 */
export function createOverlay(options) {
    const {
        name = null,
        type = null,
        panel,
        layer = panel,
        focusItems = null,
        initialFocus = null,
        dismiss,
        escape = () => true,
        inert = false,
        scrollLock = true,
        returnFocus = true,
        doc = globalThis.document,
        win = globalThis.window,
    } = options;

    let locked = false;
    let previous = null;

    const entry = {
        name,
        type,
        inert,
        panel: () => panel?.() ?? null,
        layer: () => layer?.() ?? null,
        escape,
        dismiss: (reason, event) => dismiss?.(reason, event),

        /** Ist das Overlay offen (im Stapel)? */
        isOpen() {
            return stack.includes(entry);
        },
        /** Liegt es zuoberst? */
        isTop() {
            return topOverlay() === entry;
        },
        /**
         * Zustand wurde offen: in den Stapel, Sperre, Ebene, inert, Ereignis. Den Auslöser merkt es sich nur einmal
         * (auch wenn der Zustand von außen kommt, z. B. wire:model, C3-07). trigger = Element, das den Fokus zurückbekommt.
         */
        opened(trigger = undefined) {
            if (entry.isOpen()) {
                return;
            }
            previous ??= trigger ?? doc?.activeElement ?? null;
            stack.push(entry);
            if (scrollLock && !locked) {
                lockScroll(doc, win);
                locked = true;
            }
            applyLayers();
            applyInert();
            listenEscape(doc);
            entry.announce(true);
        },
        /** Zustand wurde geschlossen: aus dem Stapel, Sperre lösen, inert neu berechnen, Fokus zurück, Ereignis. */
        closed({ focus = returnFocus } = {}) {
            const index = stack.indexOf(entry);
            if (index === -1) {
                return;
            }
            stack.splice(index, 1);
            entry.release();
            entry.layer()?.style?.removeProperty?.('--milled-overlay-layer');
            applyLayers();
            applyInert();
            unlistenEscape();
            const target = previous;
            previous = null;
            if (focus && target?.isConnected !== false && typeof target?.focus === 'function') {
                const active = doc?.activeElement;
                const current = entry.panel();
                // Nur zurückholen, wenn der Fokus im Overlay lag oder ins Leere gefallen ist (nicht, wenn der Nutzer woanders hingeklickt hat)
                if (!active || active === doc.body || current?.contains?.(active)) {
                    target.focus();
                }
            }
            entry.announce(false);
        },
        release() {
            if (locked) {
                unlockScroll(doc);
                locked = false;
            }
        },
        /** Fokus beim Öffnen setzen. */
        focusFirst() {
            const current = entry.panel();
            if (!current) {
                return;
            }
            (initialFocus?.() ?? current.querySelector?.('[autofocus]') ?? focusables(current)[0] ?? current).focus?.();
        },
        /** Tab und Shift+Tab bleiben im obersten Overlay. */
        trap(event) {
            if (event.key !== 'Tab' || !entry.isTop()) {
                return;
            }
            cycleFocus(focusItems ? focusItems().filter(Boolean) : focusables(entry.panel()), event, entry.panel(), doc);
        },
        /** Klick außerhalb (Hintergrund): nur das oberste Overlay schließt. */
        outside(event) {
            if (entry.isTop()) {
                entry.dismiss('outside', event);
            }
        },
        /** Ereignis milled-overlay-state { name, type, open } am window (z. B. für aria-expanded der Auslöser). */
        announce(open) {
            if (!win?.dispatchEvent || typeof CustomEvent === 'undefined') {
                return;
            }
            win.dispatchEvent(new CustomEvent('milled-overlay-state', { detail: { name, type, open } }));
        },
        /** Abmelden, z. B. wenn die Komponente entfernt wird, während sie offen ist. */
        destroy() {
            entry.closed({ focus: false });
            entry.release();
        },
    };

    return entry;
}

/**
 * Kleine Alpine-Hilfe für Auslöser (modal-trigger, drawer-trigger, search-trigger, command-trigger): merkt sich aus
 * milled-overlay-state, ob das zugehörige Overlay offen ist (milledExpanded, für x-bind:aria-expanded am Knopf).
 *
 * @param {{name?: string, type?: string|null}} [options]
 */
export function overlayTrigger({ name = '', type = null } = {}) {
    return {
        milledExpanded: false,
        onState(event) {
            const detail = event?.detail ?? {};
            if (detail.name === name && (type === null || detail.type === type)) {
                this.milledExpanded = detail.open === true;
            }
        },
    };
}

/** Nur für Tests: Stapel und Listener zurücksetzen. */
export function resetOverlays() {
    stack.splice(0, stack.length).forEach((entry) => entry.release());
    applyInert();
    dismissLayers.clear();
    if (escapeTarget) {
        escapeTarget.removeEventListener('keydown', onEscape);
        escapeTarget = null;
    }
}

import test from 'node:test';
import assert from 'node:assert/strict';
import { claimEscape, createOverlay, escapeClaimed, openOverlays, overlayTrigger, resetOverlays, topOverlay } from '../src/lib/overlay.js';
import { activeLocks } from '../src/lib/scroll-lock.js';
import { onDismiss } from '../src/lib/dismiss.js';

/** Winziges DOM: Elemente mit Kindern, Attributen, Inline-Variablen und Fokus. */
function fakeDom() {
    const listeners = {};
    const doc = {
        activeElement: null,
        addEventListener: (name, fn) => (listeners[name] ??= new Set()).add(fn),
        removeEventListener: (name, fn) => listeners[name]?.delete(fn),
        fire: (name, event) => [...(listeners[name] ?? [])].forEach((fn) => fn(event)),
        listeners,
    };
    const make = (tagName = 'DIV', attrs = {}) => {
        const attributes = new Map(Object.entries(attrs));
        const vars = new Map();
        const el = {
            tagName,
            children: [],
            parentElement: null,
            ownerDocument: doc,
            isConnected: true,
            offsetParent: {},
            vars,
            style: { setProperty: (k, v) => vars.set(k, v), removeProperty: (k) => vars.delete(k) },
            setAttribute: (k, v) => attributes.set(k, v),
            removeAttribute: (k) => attributes.delete(k),
            hasAttribute: (k) => attributes.has(k),
            matches: (selector) => selector.includes('[aria-live]') && attributes.has('aria-live'),
            contains(node) {
                for (let current = node; current; current = current.parentElement) {
                    if (current === el) {
                        return true;
                    }
                }
                return false;
            },
            querySelector: () => null,
            querySelectorAll: () => el.children.filter((child) => child.tagName === 'BUTTON'),
            focus() {
                doc.activeElement = el;
            },
            append(...nodes) {
                nodes.forEach((node) => {
                    node.parentElement = el;
                    el.children.push(node);
                });
                return el;
            },
        };
        return el;
    };
    const classes = new Set();
    doc.documentElement = {
        clientWidth: 1000,
        classList: { add: (...n) => n.forEach((x) => classes.add(x)), remove: (...n) => n.forEach((x) => classes.delete(x)), toggle: () => {} },
        style: { setProperty: () => {}, removeProperty: () => {} },
    };
    doc.body = make('BODY');
    const events = [];
    const win = { innerWidth: 1000, dispatchEvent: (event) => events.push(event.detail) };
    return { doc, win, make, events };
}

/** Overlay mit Panel (darin ein Knopf) direkt im body. */
function setup(dom, options = {}) {
    const panel = dom.make();
    const button = dom.make('BUTTON');
    panel.append(button);
    dom.doc.body.append(panel);
    const calls = [];
    const layer = createOverlay({ panel: () => panel, dismiss: (reason) => calls.push(reason), doc: dom.doc, win: dom.win, ...options });
    return { panel, button, layer, calls };
}

const escape = (extra = {}) => ({ key: 'Escape', defaultPrevented: false, preventDefault() { this.defaultPrevented = true; }, ...extra });

test('Stapel: das zuletzt geöffnete Overlay liegt oben und bekommt die höhere Ebene', (t) => {
    t.after(resetOverlays);
    const dom = fakeDom();
    const a = setup(dom);
    const b = setup(dom);

    a.layer.opened();
    b.layer.opened();

    assert.deepEqual(openOverlays(), [a.layer, b.layer]);
    assert.equal(topOverlay(), b.layer);
    assert.equal(a.panel.vars.get('--milled-overlay-layer'), '1');
    assert.equal(b.panel.vars.get('--milled-overlay-layer'), '2');

    // Schließen außer der Reihe: das verbleibende rückt nach unten
    a.layer.closed();
    assert.equal(b.panel.vars.get('--milled-overlay-layer'), '1');
    assert.equal(a.panel.vars.has('--milled-overlay-layer'), false);
});

test('Esc schließt nur das oberste Overlay und gilt danach als erledigt', (t) => {
    t.after(resetOverlays);
    const dom = fakeDom();
    const a = setup(dom);
    const b = setup(dom);
    a.layer.opened();
    b.layer.opened();

    const event = escape();
    dom.doc.fire('keydown', event);

    assert.deepEqual(a.calls, []);
    assert.deepEqual(b.calls, ['escape']);
    assert.equal(event.defaultPrevented, true);
    assert.equal(escapeClaimed(event), true);
});

test('Esc: schon verbrauchte Ereignisse und andere Tasten schließen nichts, ein nicht schließbares Overlay verschluckt Esc', (t) => {
    t.after(resetOverlays);
    const dom = fakeDom();
    const a = setup(dom);
    const b = setup(dom, { escape: () => false });
    a.layer.opened();
    b.layer.opened();

    dom.doc.fire('keydown', escape({ defaultPrevented: true }));
    const claimed = escape();
    claimEscape(claimed);
    dom.doc.fire('keydown', claimed);
    dom.doc.fire('keydown', { key: 'Enter' });
    assert.deepEqual([...a.calls, ...b.calls], []);

    // closeable=false: weder das oberste noch das darunter schließt
    dom.doc.fire('keydown', escape());
    assert.deepEqual([...a.calls, ...b.calls], []);
});

test('Esc: ein offenes x-milled-dismiss (.window) im obersten Overlay schließt zuerst, das Overlay bleibt offen', (t) => {
    t.after(resetOverlays);
    const dom = fakeDom();
    const modal = setup(dom);
    const dropdown = dom.make();
    modal.panel.append(dropdown);
    let dropdownOpen = true;
    const closed = [];
    onDismiss(dropdown, { isOpen: () => dropdownOpen, dismiss: (reason) => { closed.push(reason); dropdownOpen = false; }, window: true, outside: false, doc: dom.doc, win: dom.doc });
    modal.layer.opened();

    // Kern (document) kommt vor dem Listener am window: er lässt die Taste dem Dropdown
    dom.doc.fire('keydown', escape());
    assert.deepEqual(modal.calls, []);
    assert.deepEqual(closed, ['escape']);

    // Zweites Esc: Dropdown zu, jetzt schließt das Modal
    dom.doc.fire('keydown', escape());
    assert.deepEqual(modal.calls, ['escape']);
});

test('x-milled-dismiss lässt Esc liegen, das schon ein Overlay geschlossen hat', () => {
    const dom = fakeDom();
    const el = dom.make();
    const closed = [];
    onDismiss(el, { isOpen: () => true, dismiss: (reason) => closed.push(reason), window: true, outside: false, doc: dom.doc, win: dom.doc });
    const event = escape();
    claimEscape(event);
    dom.doc.fire('keydown', event);
    assert.deepEqual(closed, []);
});

test('Klick außerhalb und Fokusfalle wirken nur für das oberste Overlay', (t) => {
    t.after(resetOverlays);
    const dom = fakeDom();
    const a = setup(dom);
    const b = setup(dom);
    a.layer.opened();
    b.layer.opened();

    a.layer.outside({});
    b.layer.outside({});
    assert.deepEqual(a.calls, []);
    assert.deepEqual(b.calls, ['outside']);

    let prevented = false;
    a.layer.trap({ key: 'Tab', shiftKey: false, preventDefault: () => (prevented = true) });
    assert.equal(prevented, false);
    b.layer.trap({ key: 'Tab', shiftKey: false, preventDefault: () => (prevented = true) });
    assert.equal(prevented, true);
    assert.equal(dom.doc.activeElement, b.button);
});

test('Fokusfalle mit eigener Reihenfolge (Menü-Knopf + Menü) und Fokus beim Öffnen', (t) => {
    t.after(resetOverlays);
    const dom = fakeDom();
    const toggle = dom.make('BUTTON');
    const { layer, button } = setup(dom, { focusItems: () => [toggle, null] });
    layer.opened();
    layer.focusFirst();
    assert.equal(dom.doc.activeElement, button);

    dom.doc.activeElement = toggle;
    layer.trap({ key: 'Tab', shiftKey: false, preventDefault() {} });
    // null fällt heraus, Umbruch zurück zum Menü-Knopf
    assert.equal(dom.doc.activeElement, toggle);
});

test('Scroll-Sperre zählt pro Overlay mit, destroy gibt sie frei', (t) => {
    t.after(resetOverlays);
    const dom = fakeDom();
    const before = activeLocks();
    const a = setup(dom);
    const b = setup(dom, { scrollLock: false });
    a.layer.opened();
    a.layer.opened();
    b.layer.opened();
    assert.equal(activeLocks(), before + 1);
    a.layer.destroy();
    assert.equal(activeLocks(), before);
    assert.equal(a.layer.isOpen(), false);
});

test('Fokus-Rückgabe an den Auslöser, auch wenn der Zustand von außen geöffnet wurde, aber nicht nach einem Klick woanders hin', (t) => {
    t.after(resetOverlays);
    const dom = fakeDom();
    const trigger = dom.make('BUTTON');
    dom.doc.body.append(trigger);
    const { layer, button } = setup(dom);

    trigger.focus();
    layer.opened();
    button.focus();
    layer.closed();
    assert.equal(dom.doc.activeElement, trigger);

    // Ausdrücklicher Auslöser (Menü-Knopf) und Fokus auf einem anderen Element außerhalb: bleibt dort
    const elsewhere = dom.make('BUTTON');
    dom.doc.body.append(elsewhere);
    layer.opened(trigger);
    elsewhere.focus();
    layer.closed();
    assert.equal(dom.doc.activeElement, elsewhere);
});

test('inert: Geschwister bis zum body werden gesperrt, Live-Regionen nicht, Schließen hebt es wieder auf', (t) => {
    t.after(resetOverlays);
    const dom = fakeDom();
    const page = dom.make();
    const toasts = dom.make('DIV', { 'aria-live': 'polite' });
    const script = dom.make('SCRIPT');
    dom.doc.body.append(page, toasts, script);
    const a = setup(dom, { inert: true });
    const b = setup(dom, { inert: true });

    a.layer.opened();
    assert.equal(page.hasAttribute('inert'), true);
    assert.equal(b.panel.hasAttribute('inert'), true);
    assert.equal(toasts.hasAttribute('inert'), false);
    assert.equal(script.hasAttribute('inert'), false);

    // Das zweite Overlay liegt oben: es selbst ist frei, das erste gesperrt
    b.layer.opened();
    assert.equal(b.panel.hasAttribute('inert'), false);
    assert.equal(a.panel.hasAttribute('inert'), true);

    b.layer.closed();
    a.layer.closed();
    assert.equal(page.hasAttribute('inert'), false);
    assert.equal(a.panel.hasAttribute('inert'), false);
});

test('milled-overlay-state meldet Name, Art und Zustand; der Auslöser übernimmt nur sein Overlay', (t) => {
    t.after(resetOverlays);
    const dom = fakeDom();
    const { layer } = setup(dom, { name: 'projekt', type: 'modal' });
    layer.opened();
    layer.closed();
    assert.deepEqual(dom.events, [{ name: 'projekt', type: 'modal', open: true }, { name: 'projekt', type: 'modal', open: false }]);

    const trigger = overlayTrigger({ name: 'projekt', type: 'modal' });
    trigger.onState({ detail: { name: 'projekt', type: 'drawer', open: true } });
    trigger.onState({ detail: { name: 'andere', type: 'modal', open: true } });
    assert.equal(trigger.milledExpanded, false);
    trigger.onState({ detail: dom.events[0] });
    assert.equal(trigger.milledExpanded, true);
    trigger.onState({ detail: dom.events[1] });
    assert.equal(trigger.milledExpanded, false);
});

test('Der Esc-Listener hängt nur, solange ein Overlay offen ist', (t) => {
    t.after(resetOverlays);
    const dom = fakeDom();
    const { layer } = setup(dom);
    assert.equal(dom.doc.listeners.keydown?.size ?? 0, 0);
    layer.opened();
    assert.equal(dom.doc.listeners.keydown.size, 1);
    layer.closed();
    assert.equal(dom.doc.listeners.keydown.size, 0);
});

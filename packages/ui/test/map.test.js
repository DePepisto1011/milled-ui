import test from 'node:test';
import assert from 'node:assert/strict';
import { clampView, markerPercent, panView, pointAt, zoomLevel, zoomView } from '../src/lib/map.js';
import { map } from '../src/components/map/map.js';

const bounds = { x: 0, y: 30, w: 1000, h: 668 };
const view = { x: 400, y: 150, w: 250, h: 140.625 };

test('clampView: bleibt in der Karte, ein zu großer Ausschnitt wird mittig daraufgelegt', () => {
    assert.deepEqual(clampView({ x: -50, y: 10, w: 250, h: 100 }, bounds), { x: 0, y: 30, w: 250, h: 100 });
    assert.deepEqual(clampView({ x: 900, y: 700, w: 250, h: 100 }, bounds), { x: 750, y: 598, w: 250, h: 100 });
    assert.deepEqual(clampView({ x: 5, y: 5, w: 1200, h: 700 }, bounds), { x: -100, y: 14, w: 1200, h: 700 });
});

test('zoomView: ein Punkt bleibt an seiner Stelle im Bild, Grenzen werden eingehalten', () => {
    const focus = { x: 500, y: 200 };
    const zoomed = zoomView(view, 2, focus, bounds, 20);
    assert.equal(zoomed.w, 125);
    assert.equal(zoomed.h, 125 / (250 / 140.625));
    // der Fokuspunkt liegt vorher und nachher bei denselben Prozenten des Bildes
    assert.ok(Math.abs(markerPercent(focus.x, focus.y, view).left - markerPercent(focus.x, focus.y, zoomed).left) < 1e-9);
    assert.ok(Math.abs(markerPercent(focus.x, focus.y, view).top - markerPercent(focus.x, focus.y, zoomed).top) < 1e-9);

    assert.equal(zoomView(view, 100, focus, bounds, 20).w, 20, 'nicht über den stärksten Zoom hinaus');
    const out = zoomView(view, 0.01, focus, bounds, 20);
    assert.ok(out.w <= bounds.w && out.h <= bounds.h, 'nicht über die ganze Karte hinaus');
    assert.ok(out.x >= bounds.x && out.y >= bounds.y);
});

test('panView, markerPercent, zoomLevel und pointAt', () => {
    assert.deepEqual(panView(view, 100, 10, bounds), { x: 500, y: 160, w: 250, h: 140.625 });
    assert.equal(panView(view, -1000, 0, bounds).x, 0, 'am linken Rand ist Schluss');
    assert.deepEqual(markerPercent(525, 220.3125, view), { left: 50, top: 50 });
    assert.ok(markerPercent(100, 100, view).left < 0, 'links vom Bild: negative Prozent');
    assert.equal(zoomLevel({ w: 1000 }, bounds), 1);
    assert.equal(zoomLevel({ w: 250 }, bounds), 3);
    assert.deepEqual(pointAt(view, { left: 10, top: 20, width: 500, height: 281.25 }, 260, 160.625), { x: 525, y: 220.3125 });
});

/** Karte mit nachgebauten Markierungen und Ebenen */
function mountMap(options = {}) {
    const events = [];
    const markers = [{ dataset: { x: '537', y: '300', open: 'false' }, style: {}, hidden: false, querySelector: () => ({ setAttribute() {} }) }];
    const layers = [{ setAttribute(name, value) { layers.box = value; } }];
    const root = {
        querySelectorAll: (selector) => (selector.includes('marker') ? markers : selector.includes('layer') ? layers : []),
        dispatchEvent: (event) => events.push(event.detail),
        setPointerCapture() {},
    };
    globalThis.document = { addEventListener() {}, fullscreenElement: null };
    globalThis.CustomEvent = class { constructor(name, init) { this.type = name; this.detail = init.detail; } };
    const instance = Object.assign(map({ view: { ...view }, bounds, ...options }), { $el: root, $refs: { land: { getBoundingClientRect: () => ({ left: 0, top: 0, width: 500, height: 281.25 }) } } });
    instance.init();
    return { instance, markers, layers, events };
}

test('map: Zoom, Verschieben und Zurücksetzen bewegen Ebenen und Markierungen mit und melden die Änderung', () => {
    const { instance, markers, layers, events } = mountMap();
    assert.equal(instance.zoom, 3);
    assert.equal(layers.box, '400 150 250 140.625', 'Start: Ausschnitt auf alle Ebenen');

    instance.zoomIn();
    assert.equal(instance.zoom, 4);
    assert.equal(layers.box.split(' ')[2], '125');
    assert.deepEqual(events.at(-1), { zoom: 4, view: { ...instance.view } });
    assert.ok(parseFloat(markers[0].style.left) !== 0);

    instance.root.querySelectorAll('.milled-map__marker')[0].dataset.y = '9999';
    instance.apply(false);
    assert.equal(markers[0].hidden, true, 'außerhalb des Bildes ausgeblendet');

    instance.reset();
    assert.deepEqual(instance.view, view);
    assert.equal(instance.canZoomOut, true);
});

test('map: höchster Zoom und ganze Karte begrenzen die Knöpfe; ohne interactive reagiert nichts', () => {
    const { instance } = mountMap({ maxZoom: 3 });
    assert.equal(instance.canZoomIn, false, 'schon bei der stärksten Stufe (3)');
    instance.zoomBy(0.0001);
    assert.equal(instance.canZoomOut, false, 'ganze Karte gezeigt');

    const still = mountMap({ interactive: false }).instance;
    const before = { ...still.view };
    still.onPointerDown({ button: 0, clientX: 1, clientY: 1, target: { closest: () => null }, pointerId: 1 });
    assert.equal(still.drag, null);
    still.onKey({ target: still.root, key: '+', preventDefault() {} });
    assert.deepEqual(still.view, before);
});

test('map: Ziehen verschiebt erst nach ein paar Pixeln, Tasten zoomen und verschieben, Fenster öffnen und schließen', () => {
    const { instance, markers } = mountMap();
    const start = { ...instance.view };
    instance.onPointerDown({ button: 0, clientX: 100, clientY: 100, target: { closest: () => null }, pointerId: 1 });
    instance.onPointerMove({ clientX: 102, clientY: 100 });
    assert.deepEqual(instance.view, start, 'unter 4 Pixeln noch kein Ziehen');
    instance.onPointerMove({ clientX: 200, clientY: 100 });
    assert.ok(instance.view.x < start.x, 'nach rechts ziehen schiebt den Ausschnitt nach links');
    assert.equal(instance.dragging, true);
    instance.onPointerUp();
    assert.equal(instance.dragging, false);

    const prevented = [];
    const press = (key) => instance.onKey({ target: instance.root, key, preventDefault: () => prevented.push(key) });
    press('ArrowRight');
    press('+');
    assert.equal(instance.zoom, 4);
    press('-');
    press('0');
    assert.deepEqual(instance.view, start);
    assert.deepEqual(prevented, ['ArrowRight', '+', '-', '0']);

    instance.togglePopup(markers[0]);
    assert.equal(markers[0].dataset.open, 'true');
    instance.closePopups();
    assert.equal(markers[0].dataset.open, 'false');
});

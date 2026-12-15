import test from 'node:test';
import assert from 'node:assert/strict';
import { activeLocks, lockScroll, unlockScroll } from '../src/lib/scroll-lock.js';

/** Minimales Dokument mit <html>: Klassen, Inline-Variablen und Breite ohne Scrollbalken. */
function fakeDocument(clientWidth) {
    const classes = new Set();
    const vars = new Map();
    return {
        classes,
        vars,
        documentElement: {
            clientWidth,
            classList: {
                add: (...names) => names.forEach((n) => classes.add(n)),
                remove: (...names) => names.forEach((n) => classes.delete(n)),
                toggle: (name, force) => (force ? classes.add(name) : classes.delete(name)),
            },
            style: { setProperty: (k, v) => vars.set(k, v), removeProperty: (k) => vars.delete(k) },
        },
    };
}

test('lockScroll: merkt sich die Breite des Scrollbalkens und hält den Platz frei', () => {
    const doc = fakeDocument(985);
    lockScroll(doc, { innerWidth: 1000 });

    assert.ok(doc.classes.has('milled-scroll-lock'));
    assert.ok(doc.classes.has('milled-scroll-lock--gutter'));
    assert.equal(doc.vars.get('--milled-scrollbar-gap'), '15px');

    unlockScroll(doc);
    assert.equal(doc.classes.size, 0);
    assert.equal(doc.vars.size, 0);
    assert.equal(activeLocks(), 0);
});

test('lockScroll: ohne Scrollbalken (schwebende Balken, kurze Seite) bleibt die Seite unberührt', () => {
    const doc = fakeDocument(1000);
    lockScroll(doc, { innerWidth: 1000 });

    assert.ok(doc.classes.has('milled-scroll-lock'));
    assert.ok(!doc.classes.has('milled-scroll-lock--gutter'));
    assert.equal(doc.vars.get('--milled-scrollbar-gap'), '0px');

    unlockScroll(doc);
    assert.equal(doc.classes.size, 0);
});

test('lockScroll: mehrere Overlays zählen mit, erst das letzte Entsperren gibt die Seite frei', () => {
    const doc = fakeDocument(985);
    lockScroll(doc, { innerWidth: 1000 });
    // Das zweite Overlay misst nicht neu (der Balken ist ja schon weg)
    lockScroll(doc, { innerWidth: 1000 });
    assert.equal(activeLocks(), 2);
    assert.equal(doc.vars.get('--milled-scrollbar-gap'), '15px');

    unlockScroll(doc);
    assert.ok(doc.classes.has('milled-scroll-lock'));
    unlockScroll(doc);
    assert.equal(doc.classes.size, 0);

    // Zu viele Entsperrungen schaden nicht
    unlockScroll(doc);
    assert.equal(activeLocks(), 0);
});

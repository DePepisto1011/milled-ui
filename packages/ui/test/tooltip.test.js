import test from 'node:test';
import assert from 'node:assert/strict';
import { tooltipPlacement } from '../src/lib/tooltip.js';

const viewport = { width: 800, height: 600 };
const bubble = { width: 100, height: 24 };

/** Auslöser 32 × 32 an der Stelle (left, top) */
const at = (left, top) => ({ left, top, bottom: top + 32, width: 32 });

test('tooltipPlacement: mit genug Platz bleibt die gewünschte Richtung ohne Verschiebung', () => {
    assert.deepEqual(tooltipPlacement(at(400, 300), bubble, viewport, 'top'), { placement: 'top', shift: 0 });
    assert.deepEqual(tooltipPlacement(at(400, 300), bubble, viewport, 'bottom'), { placement: 'bottom', shift: 0 });
});

test('tooltipPlacement: ganz oben klappt top nach unten, ganz unten klappt bottom nach oben', () => {
    assert.equal(tooltipPlacement(at(400, 10), bubble, viewport, 'top').placement, 'bottom');
    assert.equal(tooltipPlacement(at(400, 560), bubble, viewport, 'bottom').placement, 'top');
});

test('tooltipPlacement: ohne Platz auf beiden Seiten bleibt die gewünschte Richtung', () => {
    const tiny = { width: 800, height: 60 };
    assert.equal(tooltipPlacement(at(400, 10), bubble, tiny, 'top').placement, 'top');
});

test('tooltipPlacement: am linken und rechten Rand rückt die Blase nach innen', () => {
    // Mitte des Auslösers bei 16 px, Blase 100 px breit: linker Rand bei -34, Ziel 8 => +42
    assert.equal(tooltipPlacement(at(0, 300), bubble, viewport, 'top').shift, 42);
    // Mitte bei 784: rechter Rand bei 834, Ziel 792 => -42
    assert.equal(tooltipPlacement(at(768, 300), bubble, viewport, 'top').shift, -42);
});

test('tooltipPlacement: breiter als das Fenster, dann hat der linke Rand Vorrang', () => {
    const wide = { width: 900, height: 24 };
    const { shift } = tooltipPlacement(at(400, 300), wide, viewport, 'top');
    // linker Rand der Blase landet bei 8 px
    assert.equal(416 - 450 + shift, 8);
});

test('tooltipPlacement: unbekannte Richtung gilt als top', () => {
    assert.equal(tooltipPlacement(at(400, 300), bubble, viewport, 'links').placement, 'top');
});

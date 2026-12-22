import { test } from 'node:test';
import assert from 'node:assert/strict';
import { chartScale, stepIndex } from '../src/lib/chart.js';

test('chartScale teilt gezeichnete Breite durch die viewBox und begrenzt nach unten', () => {
    assert.equal(chartScale(600, 600), 1);
    assert.equal(chartScale(1200, 600), 2);
    // 300 px breit: 0,5 wäre zu klein (Schrift würde den Rand sprengen), deshalb 0,6
    assert.equal(chartScale(300, 600), 0.6);
    assert.equal(chartScale(300, 600, 0.4), 0.5);
    // fehlende Maße: 1 (wie ohne JavaScript)
    assert.equal(chartScale(0, 600), 1);
    assert.equal(chartScale(400, 0), 1);
});

test('stepIndex wählt per Pfeil, Home und End und schließt mit Esc', () => {
    assert.equal(stepIndex(null, 'ArrowRight', 5), 0);
    assert.equal(stepIndex(null, 'ArrowLeft', 5), 4);
    assert.equal(stepIndex(2, 'ArrowRight', 5), 3);
    assert.equal(stepIndex(4, 'ArrowRight', 5), 4);
    assert.equal(stepIndex(0, 'ArrowUp', 5), 0);
    assert.equal(stepIndex(3, 'Home', 5), 0);
    assert.equal(stepIndex(1, 'End', 5), 4);
    assert.equal(stepIndex(2, 'Escape', 5), null);
    // nicht zuständig: andere Tasten, Esc ohne offene Karte, keine Werte
    assert.equal(stepIndex(2, 'a', 5), undefined);
    assert.equal(stepIndex(null, 'Escape', 5), undefined);
    assert.equal(stepIndex(null, 'ArrowRight', 0), undefined);
});

test('stepIndex läuft bei Radar und runden Diagrammen im Kreis', () => {
    assert.equal(stepIndex(4, 'ArrowRight', 5, true), 0);
    assert.equal(stepIndex(0, 'ArrowLeft', 5, true), 4);
});

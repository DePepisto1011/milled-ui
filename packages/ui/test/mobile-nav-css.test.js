import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

const css = readFileSync(new URL('../src/layout/navigation/navigation.css', import.meta.url), 'utf8');

// Unterebenen des Drilldown-Menüs stehen im DOM in der Liste der Elternebene, und die trägt die Scroll-Ausblendung (eine Maske).
// Ohne diese Regel schnitt die Maske Zurück-Knopf und Namen der Unterebene ab (Fehler nach Welle 7, gemeldet am 23.12.).
test('Drilldown: Elternlisten verzichten auf die Scroll-Maske, solange eine Unterebene sichtbar ist', () => {
    const rule = css.match(/\.milled-mobile-nav__list:has\(\.milled-mobile-nav__level:not\(\[style\*='display: none'\]\)\)\s*\{([^}]*)\}/);

    assert.ok(rule, 'Regel für sichtbare Unterebenen fehlt');
    assert.match(rule[1], /(^|[\s;])mask-image:\s*none/);
    assert.match(rule[1], /-webkit-mask-image:\s*none/);
});

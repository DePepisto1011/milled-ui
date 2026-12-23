import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

const css = readFileSync(new URL('../src/layout/navigation/navigation.css', import.meta.url), 'utf8');

// Unterebenen des Drilldown-Menüs stehen im DOM in der Liste der Elternebene, und die trägt die Scroll-Ausblendung (eine Maske).
// Ohne diese Regel schnitt die Maske Zurück-Knopf und Namen der Unterebene ab (Fehler nach Welle 7, gemeldet am 23.12.).
// Beim Wechsel der Ebene bleibt die Kopfleiste stehen (blendet nur über), ausgetauscht wird nur die Liste darunter (Wunsch 23.12.).
test('Drilldown: beim Wechsel gleitet nur die Liste, die Kopfleiste blendet über und die Ebene selbst bewegt sich nicht', () => {
    const block = (selector) => css.match(new RegExp(selector.replace(/[.*+?^${}()|[\]\\>]/g, '\\$&') + '\\s*\\{([^}]*)\\}'))?.[1] ?? '';

    assert.match(block('.milled-mobile-nav__slide-out > .milled-mobile-nav__list'), /transform:\s*translateX\(100%\)/);
    assert.match(block('.milled-mobile-nav__slide-out > .milled-mobile-nav__head'), /opacity:\s*0/);
    assert.doesNotMatch(block('.milled-mobile-nav__slide-out'), /transform/);
    assert.doesNotMatch(block('.milled-mobile-nav__level'), /background/);
    assert.match(block('.milled-mobile-nav__level > .milled-mobile-nav__list'), /background:/);
});

test('Drilldown: Elternlisten verzichten auf die Scroll-Maske, solange eine Unterebene sichtbar ist', () => {
    const rule = css.match(/\.milled-mobile-nav__list:has\(\.milled-mobile-nav__level:not\(\[style\*='display: none'\]\)\)\s*\{([^}]*)\}/);

    assert.ok(rule, 'Regel für sichtbare Unterebenen fehlt');
    assert.match(rule[1], /(^|[\s;])mask-image:\s*none/);
    assert.match(rule[1], /-webkit-mask-image:\s*none/);
});

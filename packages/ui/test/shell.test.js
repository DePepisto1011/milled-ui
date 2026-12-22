// Eingeklappte Sidebar: Beschriftungen bleiben der zugängliche Name der Symbol-Knöpfe (Befunde A-17, C4-01 bis C4-03).
import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

const css = readFileSync(new URL('../src/layout/shell/shell.css', import.meta.url), 'utf8');

/** Deklarationen der Regel, deren Selektorliste den Text enthält. */
function ruleFor(selectorPart) {
    const match = css.match(new RegExp(`([^{}]*${selectorPart.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')}[^{}]*)\\{([^}]*)\\}`));
    assert.ok(match, `Regel für ${selectorPart} fehlt`);
    return match[2];
}

test('Eingeklappte Sidebar: milled-collapse-hide und Beschriftungen werden nur visuell versteckt, nie mit display: none', () => {
    for (const part of ['.milled-collapse-hide', '.milled-nav-item__label', '.milled-nav-item__badge', '.milled-sidebar__group-label']) {
        const body = ruleFor(`.milled-shell__sidebar ${part}`);
        assert.doesNotMatch(body, /display:\s*none/, part);
        assert.match(body, /position:\s*absolute/, part);
        assert.match(body, /clip-path:\s*inset\(50%\)/, part);
    }
});

import test from 'node:test';
import assert from 'node:assert/strict';
import { onMorphed } from '../src/lib/livewire.js';

/** Livewire-Ersatz: merkt sich die Hooks und kann "morphed" auslösen */
function fakeLivewire() {
    const hooks = [];
    return {
        Livewire: {
            hook(name, fn) {
                const entry = { name, fn };
                hooks.push(entry);
                return () => hooks.splice(hooks.indexOf(entry), 1);
            },
        },
        morph(root) {
            hooks.filter((h) => h.name === 'morphed').forEach((h) => h.fn({ el: root }));
        },
        count: () => hooks.length,
    };
}

/** Elemente mit contains() über eine Elternkette */
const node = (parent = null) => ({ parent, contains(other) { for (let n = other; n; n = n.parent) { if (n === this) return true; } return false; } });

test('onMorphed: ruft den Nachlauf nur für die Livewire-Komponente auf, in der das Element liegt', () => {
    const win = fakeLivewire();
    const component = node();
    const el = node(component);
    const other = node();
    let calls = 0;

    onMorphed(el, () => calls++, win);
    win.morph(other);
    win.morph(component);
    win.morph(el);

    assert.equal(calls, 2);
});

test('onMorphed: Aufräumen meldet den Hook ab und ruft danach nichts mehr auf', () => {
    const win = fakeLivewire();
    const el = node();
    let calls = 0;

    const stop = onMorphed(el, () => calls++, win);
    stop();
    win.morph(el);

    assert.equal(calls, 0);
    assert.equal(win.count(), 0);
});

test('onMorphed: reagiert auf Livewire-Islands nur, wenn das Element zwischen den Markern liegt', () => {
    const hooks = {};
    const win = { Livewire: { hook(name, fn) { hooks[name] = fn; return () => {}; } } };
    // Positionen im Dokument: start 1, el 2, end 3, außerhalb 4
    const at = (pos) => ({ pos, compareDocumentPosition(other) { return other.pos > this.pos ? 4 : 2; } });
    const el = at(2);
    let calls = 0;

    onMorphed(el, () => calls++, win);
    hooks['island.morphed']({ startNode: at(1), endNode: at(3) });
    hooks['island.morphed']({ startNode: at(3), endNode: at(5) });

    assert.equal(calls, 1);
});

test('onMorphed: ohne Livewire passiert nichts', () => {
    const stop = onMorphed(node(), () => assert.fail('darf nicht laufen'), {});
    assert.equal(typeof stop, 'function');
    stop();
});

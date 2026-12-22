import test from 'node:test';
import assert from 'node:assert/strict';
import { overlayMatches, overlayTarget } from '../src/components/dialog/dialog.js';

test('Overlay-Ereignis: Name als Text, als Objekt (Livewire) oder als Liste', () => {
    assert.deepEqual(overlayTarget('warenkorb'), { name: 'warenkorb', type: null });
    assert.deepEqual(overlayTarget({ name: 'warenkorb' }), { name: 'warenkorb', type: null });
    assert.deepEqual(overlayTarget(['warenkorb']), { name: 'warenkorb', type: null });
});

test('Overlay-Ereignis: die Art begrenzt das Ereignis, fehlende oder falsche Angaben ergeben null', () => {
    assert.deepEqual(overlayTarget({ name: 'a', type: 'drawer' }), { name: 'a', type: 'drawer' });
    assert.deepEqual(overlayTarget({ name: 'a', type: 5 }), { name: 'a', type: null });
    assert.deepEqual(overlayTarget(undefined), { name: null, type: null });
    assert.deepEqual(overlayTarget(null), { name: null, type: null });
    assert.deepEqual(overlayTarget({ name: 7 }), { name: null, type: null });
});

test('overlayMatches: Name und Art müssen passen', () => {
    assert.equal(overlayMatches('command', 'command', 'command'), true);
    assert.equal(overlayMatches({ name: 'command', type: 'command' }, 'command', 'command'), true);
    assert.equal(overlayMatches({ name: 'command', type: 'modal' }, 'command', 'command'), false);
    assert.equal(overlayMatches('search', 'command', 'command'), false);
    // Öffnen ohne Namen öffnet nichts
    assert.equal(overlayMatches(undefined, 'command', 'command'), false);
});

test('overlayMatches: Schließen ohne Namen trifft alle Overlays, mit Namen nur das passende', () => {
    assert.equal(overlayMatches(undefined, 'search', 'search', true), true);
    assert.equal(overlayMatches({}, 'search', 'search', true), true);
    assert.equal(overlayMatches('search', 'search', 'search', true), true);
    assert.equal(overlayMatches({ name: 'search', type: 'drawer' }, 'search', 'search', true), false);
    assert.equal(overlayMatches('andere', 'search', 'search', true), false);
});

import test from 'node:test';
import assert from 'node:assert/strict';
import { overlayTarget } from '../src/components/dialog/dialog.js';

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

import assert from 'node:assert/strict';
import { test } from 'node:test';
import { settingPicker } from '../src/components/setting-picker/setting-picker.js';

function build(options) {
    return Object.assign(settingPicker({ value: 'a', options }), {
        $refs: {},
        $nextTick: (fn) => fn(),
        $dispatch: () => {},
    });
}
const key = (name) => ({ key: name, preventDefault() {} });

test('Pfeiltasten überspringen gesperrte Optionen', () => {
    const picker = build([{ value: 'a' }, { value: 'b', disabled: true }, { value: 'c' }]);
    picker.onKey(key('ArrowDown'));
    assert.equal(picker.active, 2);
    picker.onKey(key('ArrowUp'));
    assert.equal(picker.active, 0);
});

test('Home und Ende springen auf wählbare Optionen', () => {
    const picker = build([{ value: 'a', disabled: true }, { value: 'b' }, { value: 'c' }, { value: 'd', disabled: true }]);
    picker.onKey(key('Home'));
    assert.equal(picker.active, 1);
    picker.onKey(key('End'));
    assert.equal(picker.active, 2);
});

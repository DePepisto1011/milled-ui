import test from 'node:test';
import assert from 'node:assert/strict';
import { boundValue } from '../src/lib/forms.js';
import { optionsFromElements } from '../src/lib/select-menu.js';
import { toggle } from '../src/elements/toggle/toggle.js';
import { slider } from '../src/elements/slider.js';
import { otp } from '../src/components/otp.js';
import { phone } from '../src/components/phone.js';
import { colorPicker } from '../src/components/color-picker.js';
import { calendar } from '../src/components/calendar/calendar.js';
import { datePicker } from '../src/components/datetime/date-picker.js';
import { timePicker } from '../src/components/datetime/time-picker.js';
import { selectMenu } from '../src/components/select-menu.js';
import { modelSelector } from '../src/components/ai/ai.js';

/**
 * Zusammengesetzte Felder lesen ihren Wert aus dem versteckten Feld mit wire:model (Audit A-09, C2-21, C2-69):
 * beim Start, nach jedem Livewire-Update und auch dann, wenn der Morph das versteckte Feld auf den Startwert zurücksetzt.
 */

/** Element mit Ereignissen und Elternkette */
function element(parent = null, extra = {}) {
    const listeners = {};
    return {
        parent,
        value: '',
        events: [],
        addEventListener(name, fn) { (listeners[name] ??= []).push(fn); },
        removeEventListener(name, fn) { listeners[name] = (listeners[name] ?? []).filter((f) => f !== fn); },
        dispatchEvent(event) { this.events.push(event.type); (listeners[event.type] ?? []).forEach((fn) => fn(event)); },
        fire(name, detail = {}) { (listeners[name] ?? []).forEach((fn) => fn({ type: name, ...detail })); },
        contains(other) { for (let n = other; n; n = n.parent) { if (n === this) return true; } return false; },
        querySelectorAll() { return []; },
        ...extra,
    };
}

/** Livewire-Ersatz am globalen window: morph(root) löst den Hook "morphed" aus */
function withLivewire(run) {
    const hooks = [];
    const previous = globalThis.window;
    globalThis.window = { Livewire: { hook(name, fn) { hooks.push(fn); return () => hooks.splice(hooks.indexOf(fn), 1); } } };
    try {
        return run((root) => hooks.forEach((fn) => fn({ el: root })), hooks);
    } finally {
        globalThis.window = previous;
    }
}

/** Alpine-Ersatz: $root, $refs, $nextTick, $dispatch, $watch */
function mount(component, refs = {}) {
    const root = element();
    Object.values(refs).forEach((ref) => ref && (ref.parent = root));
    return Object.assign(component, {
        $root: root,
        $refs: refs,
        $nextTick: (fn) => fn?.(),
        $dispatch() {},
        $watch() {},
    });
}

test('boundValue: liest die Bindung (wire:model) und zieht ein zurückgesetztes Feld nach', () => {
    const input = { value: '', _x_model: { get: () => '2026-12-24' } };
    assert.equal(boundValue(input), '2026-12-24');
    assert.equal(input.value, '2026-12-24');
    assert.equal(boundValue({ value: 'frei' }), 'frei');
    assert.equal(boundValue({ value: 'alt', _x_model: { get: () => null } }), '');
    assert.equal(boundValue(null), '');
});

test('toggle: übernimmt den Haken der Checkbox beim Start und nach einem Update (C2-21)', () => {
    withLivewire((morph) => {
        const box = element(null, { checked: true });
        const instance = mount(toggle({ checked: false }), { box });
        instance.init();
        assert.equal(instance.on, true);

        box.checked = false;
        morph(instance.$root);
        assert.equal(instance.on, false);

        // Erster Klick nach dem Start schaltet wirklich um und meldet es
        instance.flip();
        assert.equal(box.checked, true);
        assert.deepEqual(box.events, ['input', 'change']);

        instance.destroy();
        box.checked = false;
        morph(instance.$root);
        assert.equal(instance.on, true);
    });
});

test('toggle: wire:model.blur bekommt blur, wenn der Fokus den Toggle verlässt', () => {
    const box = element();
    const instance = mount(toggle(), { box });
    instance.init();
    instance.$root.fire('focusout', { relatedTarget: null });
    assert.deepEqual(box.events, ['blur']);
});

test('slider: Wert und Füllung folgen dem Regler (wire:model) nach einem Update', () => {
    withLivewire((morph) => {
        const range = element(null, { value: '30' });
        const instance = mount(slider({ value: 50, min: 0, max: 100 }), { range });
        instance.init();
        assert.equal(instance.value, 30);

        range.value = '80';
        morph(instance.$root);
        assert.equal(instance.percent, 80);

        instance.onInput({ target: { value: '10' } });
        assert.equal(instance.value, 10);
    });
});

test('otp: Livewire setzt den Code zurück, die Zellen werden leer', () => {
    withLivewire((morph) => {
        const hidden = element(null, { value: '1234' });
        const instance = mount(otp({ length: 4 }), { hidden });
        instance.init();
        assert.deepEqual(instance.digits, ['1', '2', '3', '4']);

        hidden.value = '';
        morph(instance.$root);
        assert.deepEqual(instance.digits, ['', '', '', '']);
        assert.deepEqual(hidden.events, [], 'Lesen meldet nichts zurück');
    });
});

test('phone: übernimmt eine E.164-Nummer vom Server, eine laufende Eingabe bleibt unangetastet', () => {
    const previous = globalThis.document;
    globalThis.document = { documentElement: { lang: 'de' } };
    try {
        withLivewire((morph) => {
            const hidden = element(null, { value: '+4915112345678' });
            const instance = mount(phone({ country: 'DE' }), { hidden });
            instance.init();
            assert.equal(instance.country, 'DE');
            assert.equal(instance.number, '151 1234 5678');

            // Eigener, schon gemeldeter Wert: nichts umformatieren
            instance.number = '0151 1234 5678';
            hidden.value = '+4915112345678';
            morph(instance.$root);
            assert.equal(instance.number, '0151 1234 5678');

            hidden.value = '';
            morph(instance.$root);
            assert.equal(instance.number, '');
        });
    } finally {
        globalThis.document = previous;
    }
});

test('color picker: übernimmt eine Farbe von außen ohne sie erneut zu melden', () => {
    withLivewire((morph) => {
        const hidden = element(null, { value: '' });
        const instance = mount(colorPicker({ value: '' }), { hidden });
        instance.init();
        assert.equal(instance.has, false);

        hidden.value = '#3b82f6';
        morph(instance.$root);
        assert.equal(instance.has, true);
        assert.equal(instance.text, '#3b82f6');
        assert.deepEqual(hidden.events, []);

        hidden.value = '';
        morph(instance.$root);
        assert.equal(instance.has, false);
    });
});

test('calendar: meldet die Wahl am versteckten Feld (C2-69) und übernimmt Werte von außen', () => {
    withLivewire((morph) => {
        const hidden = element(null, { value: '2025-03-10' });
        const instance = mount(calendar({ value: '' }), { hidden });
        instance.init();
        assert.equal(instance.value, '2025-03-10');
        assert.equal(instance.month, 2);

        instance.pick('2025-03-12');
        assert.equal(hidden.value, '2025-03-12');
        assert.deepEqual(hidden.events, ['input', 'change']);

        // Der Morph setzt das versteckte Feld auf den Startwert zurück, die Bindung kennt den echten Wert
        hidden.value = '';
        hidden._x_model = { get: () => '2025-04-01' };
        morph(instance.$root);
        assert.equal(instance.value, '2025-04-01');
        assert.equal(instance.month, 3);
        assert.equal(hidden.value, '2025-04-01');
    });
});

test('date picker: meldet die Wahl genau einmal und erbt das Lesen vom Kalender', () => {
    withLivewire((morph) => {
        const hidden = element(null, { value: '' });
        const instance = mount(datePicker({ value: '' }), { hidden });
        instance.init();
        instance.pick('2025-05-05');
        assert.deepEqual(hidden.events, ['input', 'change']);
        assert.equal(instance.open, false);

        hidden.value = '2025-06-01';
        morph(instance.$root);
        assert.equal(instance.display(), formatted('2025-06-01'));
    });
});

function formatted(iso) {
    const instance = mount(datePicker({ value: iso }), {});
    return instance.display();
}

test('time picker: übernimmt die Zeit von außen', () => {
    withLivewire((morph) => {
        const hidden = element(null, { value: '09:30' });
        const instance = mount(timePicker({ value: '' }), { hidden });
        instance.init();
        assert.equal(instance.value, '09:30');

        hidden.value = '';
        morph(instance.$root);
        assert.equal(instance.value, '');

        instance.destroy();
        hidden.value = '10:00';
        morph(instance.$root);
        assert.equal(instance.value, '');
    });
});

test('optionsFromElements: liest Optionen aus den gerenderten Einträgen (C2-35)', () => {
    const li = (index, data, disabled = false) => ({ dataset: { index: String(index), ...data }, getAttribute: (name) => (name === 'aria-disabled' && disabled ? 'true' : null) });
    assert.deepEqual(optionsFromElements([li(1, { value: 'b', label: 'B', group: 'G' }, true), li(0, { value: 'a', label: 'A', href: '/a' })]), [
        { value: 'a', label: 'A', disabled: false, group: null, href: '/a' },
        { value: 'b', label: 'B', disabled: true, group: 'G', href: null },
    ]);
});

test('select menu: nach einem Livewire-Update gelten die neuen Optionen und das Feld behält den Wert', () => {
    withLivewire((morph) => {
        let items = [];
        const list = element(null, { querySelectorAll: () => items });
        const hidden = element(null, { value: '' });
        const instance = mount(selectMenu({ value: 'de', options: [{ value: 'de', label: 'Deutschland' }] }), { list, hidden });
        instance.init();

        items = [0, 1].map((index) => ({ dataset: { index: String(index), value: ['berlin', 'hamburg'][index], label: ['Berlin', 'Hamburg'][index] }, getAttribute: () => null }));
        instance.active = 5;
        morph(instance.$root);
        assert.deepEqual(instance.options.map((o) => o.value), ['berlin', 'hamburg']);
        assert.equal(instance.active, -1);
        assert.equal(hidden.value, 'de');

        instance.choose(1);
        assert.equal(instance.value, 'hamburg');

        // wire:model.blur an der Wurzel (x-modelable): blur, wenn der Fokus geht
        instance.$root.fire('focusout', { relatedTarget: null });
        assert.ok(instance.$root.events.includes('blur'));
    });
});

test('model selector: übernimmt das Modell aus dem Feld mit wire:model', () => {
    withLivewire((morph) => {
        const models = [{ id: 'a', name: 'A', efforts: [] }, { id: 'b', name: 'B', efforts: [] }];
        const modelInput = element(null, { value: 'a' });
        const instance = mount(modelSelector({ models, value: 'a' }), { modelInput, effortInput: element() });
        instance.init();

        modelInput.value = 'b';
        morph(instance.$root);
        assert.equal(instance.selected, 'b');

        // Unbekannte oder leere Werte ändern nichts
        modelInput.value = 'x';
        morph(instance.$root);
        assert.equal(instance.selected, 'b');
    });
});

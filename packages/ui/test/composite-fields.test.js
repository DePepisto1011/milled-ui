import test from 'node:test';
import assert from 'node:assert/strict';
import { listboxStatus } from '../src/lib/select-menu.js';
import { sliderKey } from '../src/lib/color.js';
import { weekEdge, weekdayLabels } from '../src/lib/calendar.js';
import { autocomplete } from '../src/components/autocomplete.js';
import { phone } from '../src/components/phone.js';
import { calendar } from '../src/components/calendar/calendar.js';
import { datePicker } from '../src/components/datetime/date-picker.js';
import { timePicker } from '../src/components/datetime/time-picker.js';
import { editor, toolbarIndex } from '../src/components/editor.js';
import { fileUpload } from '../src/components/file-upload.js';
import { colorPicker } from '../src/components/color-picker.js';

/**
 * Welle 4, zusammengesetzte Felder: Listbox-Tastatur, Ansagen, Regler-Tasten, Roving-Tabindex, Fokus-Rückgabe und Upload-Prüfung.
 */

const key = (name, extra = {}) => ({ key: name, preventDefault() {}, stopPropagation() {}, ...extra });

// ----- Autocomplete (Audit C2-28, C2-29, C2-30) -----

test('listboxStatus: Zahl der Vorschläge, Einzahl, Leer-Hinweis; geschlossen oder beim Laden still', () => {
    const messages = { empty: 'Keine Vorschläge', one: ':count Vorschlag', many: ':count Vorschläge' };
    assert.equal(listboxStatus({ open: true, count: 3, messages }), '3 Vorschläge');
    assert.equal(listboxStatus({ open: true, count: 1, messages }), '1 Vorschlag');
    assert.equal(listboxStatus({ open: true, count: 0, messages }), 'Keine Vorschläge');
    assert.equal(listboxStatus({ open: false, count: 3, messages }), '');
    assert.equal(listboxStatus({ open: true, loading: true, count: 0, messages }), '');
});

/** Autocomplete mit Ersatz für Eingabefeld und Liste; observe() fängt den MutationObserver-Callback */
function mountAutocomplete(config) {
    let notify = null;
    const previous = globalThis.MutationObserver;
    globalThis.MutationObserver = class {
        constructor(fn) { notify = fn; }
        observe() {}
        disconnect() {}
    };
    const attributes = {};
    const input = {
        value: '',
        setAttribute(name, value) { attributes[name] = value; },
        removeAttribute(name) { delete attributes[name]; },
        dispatchEvent() {},
    };
    const option = { id: 'list-0', hidden: false, dataset: { search: 'Berlin', value: 'Berlin' }, setAttribute() {}, scrollIntoView() {} };
    const list = { id: 'list', querySelectorAll: () => [option], querySelector: () => null };
    const instance = Object.assign(autocomplete(config), { $refs: { input, list }, $dispatch() {} });
    instance.init();
    globalThis.MutationObserver = previous;
    return { instance, input, attributes, mutate: (records) => notify(records) };
}

test('Autocomplete server: lädt bis zur Antwort, neue Einträge heben die Markierung auf', () => {
    const { instance, input, attributes, mutate } = mountAutocomplete({ filter: 'server', minChars: 1 });
    input.value = 'Be';
    instance.onInput();
    assert.equal(instance.loading, true, 'bis Livewire antwortet, kein "Keine Vorschläge"');

    instance.move(1);
    assert.equal(instance.active, 0);
    assert.equal(attributes['aria-activedescendant'], 'list-0');

    mutate([{ type: 'childList' }]);
    assert.equal(instance.loading, false);
    assert.equal(instance.active, -1, 'Enter übernimmt keinen unmarkierten Vorschlag');
    assert.equal('aria-activedescendant' in attributes, false, 'keine leere ID-Referenz');
});

test('Autocomplete client: Filtern (nur hidden) lässt die Markierung stehen', () => {
    const { instance, mutate } = mountAutocomplete({ filter: 'client' });
    instance.open = true;
    instance.move(1);
    mutate([{ type: 'attributes', attributeName: 'hidden' }]);
    assert.equal(instance.active, 0);
});

// ----- Phone: Länderliste (Audit C2-46) -----

function mountPhone() {
    // Ländernamen kommen aus der Sprache der Seite
    globalThis.document ??= { documentElement: { lang: 'de' } };
    const instance = Object.assign(phone({ countries: ['DE', 'AT', 'CH'] }), {
        $refs: { search: { focus() {} }, list: { querySelector: () => null }, trigger: { focus() {} } },
        $nextTick: (fn) => fn(),
    });
    instance.open = true;
    return instance;
}

test('Phone: Pfeile laufen an den Enden um, Home/Ende springen, Tab schließt', () => {
    const picker = mountPhone();
    const last = picker.filtered().length - 1;
    picker.active = last;
    picker.onKey(key('ArrowDown'));
    assert.equal(picker.active, 0, 'nach dem letzten wieder der erste');
    picker.onKey(key('ArrowUp'));
    assert.equal(picker.active, last);

    picker.onKey(key('Home', { target: picker.$refs.search }));
    assert.equal(picker.active, 0, 'leeres Suchfeld: Home springt in der Liste');
    picker.onKey(key('End', { target: picker.$refs.search }));
    assert.equal(picker.active, last);

    picker.query = 'a';
    picker.active = 0;
    picker.onKey(key('End', { target: picker.$refs.search }));
    assert.equal(picker.active, 0, 'mit Text im Suchfeld bewegt Ende nur den Cursor');

    picker.onKey(key('Tab'));
    assert.equal(picker.open, false);
});

// ----- Color Picker: Regler-Tasten (Audit C2-49, C2-53) -----

test('sliderKey: Pfeile, Shift, Bild auf/ab, Pos1/Ende, andere Tasten unberührt', () => {
    const range = { value: 50, min: 0, max: 360, step: 1, page: 10 };
    assert.equal(sliderKey(key('ArrowRight'), range), 51);
    assert.equal(sliderKey(key('ArrowDown'), range), 49);
    assert.equal(sliderKey(key('ArrowUp', { shiftKey: true }), range), 60);
    assert.equal(sliderKey(key('PageDown'), range), 40);
    assert.equal(sliderKey(key('Home'), range), 0);
    assert.equal(sliderKey(key('End'), range), 360);
    assert.equal(sliderKey(key('ArrowRight'), { ...range, value: 360 }), 360, 'am Rand begrenzt');
    assert.equal(sliderKey(key('a'), range), null);
});

test('Color Picker: Öffnen fokussiert die Farbfläche, Pos1 setzt die Sättigung auf 0', () => {
    let focused = false;
    const picker = Object.assign(colorPicker({ value: '#2563eb' }), {
        $refs: { area: { focus: () => (focused = true) }, hidden: { value: '', dispatchEvent() {} } },
        $nextTick: (fn) => fn(),
    });
    picker.toggle();
    assert.equal(picker.open, true);
    assert.equal(focused, true);

    picker.keyArea(key('Home'));
    assert.equal(picker.s, 0);
    picker.keyArea(key('PageUp'));
    assert.ok(picker.v > 0.9, 'Bild auf hebt die Helligkeit');
});

// ----- Kalender (Audit C2-71, C2-72) -----

test('weekEdge: Wochenanfang und -ende für Montag- und Sonntag-Wochen', () => {
    // 2025-03-12 ist ein Mittwoch
    assert.equal(weekEdge('2025-03-12', 1), '2025-03-10');
    assert.equal(weekEdge('2025-03-12', 1, true), '2025-03-16');
    assert.equal(weekEdge('2025-03-12', 0), '2025-03-09');
    assert.equal(weekEdge('2025-03-16', 1), '2025-03-10', 'Sonntag gehört bei Montag-Wochen zur alten Woche');
});

test('weekdayLabels: volle Namen für Screenreader', () => {
    assert.equal(weekdayLabels('de-DE', 1, 'long')[0], 'Montag');
    assert.notEqual(weekdayLabels('de-DE', 1)[0], 'Montag');
});

test('Kalender: Pos1/Ende springen in der Woche, Shift + Bild ab um ein Jahr', () => {
    const cal = Object.assign(calendar({ value: '2025-03-12' }), { $root: { querySelector: () => null }, $nextTick: () => {} });
    cal.onKey(key('Home'));
    assert.equal(cal.focused, '2025-03-10');
    cal.onKey(key('End'));
    assert.equal(cal.focused, '2025-03-16');
    cal.onKey(key('PageDown', { shiftKey: true }));
    assert.equal(cal.focused, '2026-03-16');
    assert.equal(cal.year, 2026);
});

// ----- Date-/Time-Picker (Audit C2-64, C2-67) -----

test('Date Picker: Auswahl und Esc geben den Fokus ans Feld zurück, Klick außen nicht', () => {
    let focused = 0;
    const picker = Object.assign(datePicker({ value: '' }), {
        $refs: { field: { focus: () => focused++ }, hidden: { value: '', dispatchEvent() {} } },
        $root: { querySelector: () => null },
        $nextTick: (fn) => fn(),
        $dispatch() {},
    });
    picker.open = true;
    picker.pick('2025-03-12');
    assert.equal(picker.open, false);
    assert.equal(focused, 1);

    picker.open = true;
    picker.close(false);
    assert.equal(focused, 1, 'Klick außerhalb: Fokus bleibt, wo er hinging');

    picker.close(true);
    assert.equal(focused, 1, 'bereits geschlossen: nichts tun');
});

test('Time Picker: Tab-Stopp ist die gewählte Zeit, sonst die erste', () => {
    const picker = timePicker({ value: '09:30', step: 30 });
    assert.equal(picker.tabStop(picker.slots, '09:30'), '09:30');
    assert.equal(picker.tabStop(picker.slots, '09:15'), '00:00');
    assert.equal(picker.tabStop(picker.slots, ''), '00:00');
});

// ----- Editor: Werkzeugleiste (Audit C2-56) -----

test('toolbarIndex: Pfeile mit Umlauf, Pos1/Ende, andere Tasten unberührt', () => {
    assert.equal(toolbarIndex('ArrowRight', 2, 3), 0);
    assert.equal(toolbarIndex('ArrowLeft', 0, 3), 2);
    assert.equal(toolbarIndex('Home', 2, 3), 0);
    assert.equal(toolbarIndex('End', 0, 3), 2);
    assert.equal(toolbarIndex('ArrowDown', 0, 3), null);
    assert.equal(toolbarIndex('ArrowRight', 0, 0), null);
});

test('Editor: nur ein Knopf der Leiste ist Tab-Stopp, gesperrte geben ihn ab', () => {
    const buttons = [0, 1, 2].map((i) => ({ i, tabIndex: i === 0 ? 0 : -1, disabled: false, focused: false, focus() { this.focused = true; } }));
    const toolbar = { querySelectorAll: () => buttons };
    const instance = Object.assign(editor({}), { $refs: { toolbar } });

    instance.onToolbarKey(key('ArrowRight', { target: buttons[0] }));
    assert.deepEqual(buttons.map((b) => b.tabIndex), [-1, 0, -1]);
    assert.equal(buttons[1].focused, true);

    buttons[1].disabled = true;
    instance.rove(null);
    assert.deepEqual(buttons.map((b) => b.tabIndex), [0, -1, -1], 'gesperrter Knopf verliert den Tab-Stopp');
});

// ----- Datei-Upload (Audit C2-60, C2-62) -----

function mountUpload(config) {
    const events = [];
    const input = {
        files: [],
        dispatchEvent(event) { events.push(event.type); },
        click() {},
    };
    globalThis.DataTransfer ??= class {
        constructor() { this.list = []; this.items = { add: (file) => this.list.push(file) }; }
        get files() { return this.list; }
    };
    const instance = Object.assign(fileUpload(config), { $refs: { input } });
    return { instance, input, events };
}

test('Upload: die native Auswahl wird angehalten, geprüft und genau einmal gemeldet', () => {
    const { instance, input, events } = mountUpload({ accept: '.pdf', multiple: true });
    input.files = [{ name: 'a.pdf', size: 1, type: 'application/pdf' }, { name: 'b.exe', size: 1, type: '' }];
    let stopped = false;
    instance.onChange({ stopImmediatePropagation: () => (stopped = true) });
    assert.equal(stopped, true, 'wire:model sieht das ungeprüfte change nicht');
    assert.deepEqual(events, ['change'], 'genau ein change mit der geprüften Auswahl');
    assert.deepEqual(input.files.map((f) => f.name), ['a.pdf']);
    assert.equal(instance.errors.length, 1);

    // Das eigene change aus write() läuft durch
    instance.syncing = true;
    let stoppedAgain = false;
    instance.onChange({ stopImmediatePropagation: () => (stoppedAgain = true) });
    assert.equal(stoppedAgain, false);
});

test('Upload: Zieh-Zähler verhindert Flackern über den Kindern; gesperrt nimmt nichts an', () => {
    const { instance } = mountUpload({});
    instance.onDragEnter();
    instance.onDragEnter();
    instance.onDragLeave();
    assert.equal(instance.dragging, true, 'Verlassen eines Kindes beendet das Ziehen nicht');
    instance.onDragLeave();
    assert.equal(instance.dragging, false);

    const locked = mountUpload({ disabled: true });
    locked.instance.onDragEnter();
    assert.equal(locked.instance.dragging, false);
    locked.instance.onDrop({ dataTransfer: { files: [{ name: 'a.pdf', size: 1 }] } });
    assert.deepEqual(locked.events, []);
});

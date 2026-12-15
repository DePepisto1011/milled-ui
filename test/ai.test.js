import test from 'node:test';
import assert from 'node:assert/strict';
import { approval, autoCollapse, conversation } from '../src/components/ai/ai.js';

/** Kleine Nachbildung des Alpine-Kontexts: $el mit dataset, $dispatch sammelt Ereignisse, MutationObserver wird von Hand ausgelöst. */
function mount(component) {
    const events = [];
    const el = { dataset: { status: component.status ?? '' } };
    let observe = null;
    globalThis.MutationObserver = class {
        constructor(callback) {
            observe = callback;
        }
        observe() {}
        disconnect() {}
    };
    const instance = Object.assign(component, { $el: el, $dispatch: (name, detail) => events.push({ name, detail }) });
    instance.init();
    return { instance, el, events, change: (status) => { el.dataset.status = status; observe(); } };
}

test('autoCollapse: klappt bei einem Wechsel auf fertig zu und bei einem Wechsel auf laufend auf', () => {
    const { instance, change } = mount(autoCollapse({ open: true, status: 'streaming', collapseOn: ['complete'], openOn: ['streaming'] }));
    change('complete');
    assert.equal(instance.open, false);
    change('streaming');
    assert.equal(instance.open, true);
});

test('autoCollapse: gestoppt und Fehler lassen den Block, wie er war', () => {
    const { instance, change } = mount(autoCollapse({ open: true, status: 'streaming', collapseOn: ['complete'], openOn: ['streaming'] }));
    change('stopped');
    assert.equal(instance.open, true);
    change('error');
    assert.equal(instance.open, true);
});

test('autoCollapse: hat der Nutzer selbst umgeschaltet, ändert sich automatisch nichts mehr', () => {
    const { instance, change } = mount(autoCollapse({ open: false, status: 'running', collapseOn: ['complete'], openOn: ['running', 'error'] }));
    instance.toggle();
    assert.equal(instance.open, true);
    change('complete');
    assert.equal(instance.open, true, 'die Wahl des Nutzers bleibt');
    instance.toggle();
    change('error');
    assert.equal(instance.open, false);
});

test('autoCollapse: gleicher Status löst nichts aus', () => {
    const { instance, change } = mount(autoCollapse({ open: true, status: 'running', collapseOn: ['complete'] }));
    change('running');
    assert.equal(instance.open, true);
});

const questions = [
    { id: 'db', multiple: false },
    { id: 'extras', multiple: true },
];

test('approval: Fragen nacheinander, am Ende ein Ereignis mit allen Antworten', () => {
    const { instance, events } = mount(approval(questions));
    instance.answers.db = 'sqlite';
    assert.equal(instance.last, false);
    instance.advance();
    assert.equal(instance.index, 1);
    assert.equal(instance.last, true);

    instance.answers.extras = ['tests', 'docs'];
    instance.custom.extras = '  Docker  ';
    instance.advance();
    assert.equal(instance.done, true);
    assert.deepEqual(events, [{
        name: 'milled-approval',
        detail: {
            answers: { db: { selected: ['sqlite'], custom: null }, extras: { selected: ['tests', 'docs'], custom: 'Docker' } },
            skipped: [],
        },
    }]);
});

test('approval: Überspringen lässt die Frage unbeantwortet und leert eine schon gewählte Antwort', () => {
    const { instance, events } = mount(approval(questions));
    instance.answers.db = 'mysql';
    instance.advance(true);
    instance.advance();
    assert.deepEqual(events[0].detail.skipped, ['db']);
    assert.equal('db' in events[0].detail.answers, false);
    assert.deepEqual(events[0].detail.answers.extras, { selected: [], custom: null });
});

test('approval: Weiter ohne Auswahl ist erlaubt (einfache Freigabe), Schließen meldet ein eigenes Ereignis', () => {
    const { instance, events } = mount(approval([{ id: 'deploy' }]));
    instance.advance();
    assert.deepEqual(events[0].detail.answers, { deploy: { selected: [], custom: null } });

    const second = mount(approval(questions));
    second.instance.dismiss();
    assert.equal(second.instance.dismissed, true);
    assert.equal(second.events[0].name, 'milled-approval-dismiss');
});

/** Unterhaltung mit einem nachgebauten Verlauf: scrollHeight 1000, sichtbar 300 */
function mountConversation(threshold = 64) {
    const viewport = { scrollHeight: 1000, clientHeight: 300, scrollTop: 0, scrolls: [], scrollTo(options) { this.scrolls.push(options); this.scrollTop = options.top; } };
    globalThis.MutationObserver = class { observe() {} disconnect() {} };
    globalThis.ResizeObserver = class { observe() {} disconnect() {} };
    globalThis.window = { matchMedia: () => ({ matches: false }) };
    const instance = Object.assign(conversation({ threshold }), { $refs: { viewport, content: {} } });
    instance.init();
    return { instance, viewport };
}

test('conversation: startet unten und merkt sich, wenn der Nutzer nach oben scrollt', () => {
    const { instance, viewport } = mountConversation();
    assert.equal(instance.atBottom, true);
    assert.equal(viewport.scrolls[0].behavior, 'auto');

    instance.scrolling = false;
    viewport.scrollTop = 100;
    instance.onScroll();
    assert.equal(instance.atBottom, false);

    // wieder nahe am Ende (innerhalb der Schwelle) gilt als unten
    viewport.scrollTop = 1000 - 300 - 40;
    instance.onScroll();
    assert.equal(instance.atBottom, true);
});

test('conversation: während des programmgesteuerten Scrollens ändert onScroll nichts; der Knopf scrollt weich', () => {
    const { instance, viewport } = mountConversation();
    instance.scrollToBottom(true);
    assert.equal(viewport.scrolls.at(-1).behavior, 'smooth');
    viewport.scrollTop = 200;
    instance.onScroll();
    assert.equal(instance.atBottom, true, 'Zwischenstände des weichen Scrollens zählen nicht als weggescrollt');
    instance.destroy();
});

test('conversation: bei reduzierter Bewegung wird nie weich gescrollt', () => {
    const { instance, viewport } = mountConversation();
    globalThis.window = { matchMedia: () => ({ matches: true }) };
    instance.scrollToBottom(true);
    assert.equal(viewport.scrolls.at(-1).behavior, 'auto');
});

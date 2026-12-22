import test, { mock } from 'node:test';
import assert from 'node:assert/strict';
import { agentProgress, approval, autoCollapse, conversation, currentTaskIndex, modelSelector, promptInput } from '../src/components/ai/ai.js';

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
    const instance = Object.assign(component, { $el: el, $nextTick: (fn) => fn(), $dispatch: (name, detail) => events.push({ name, detail }) });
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

/** Eingabefeld mit nachgebautem Textfeld; Ereignisse werden gesammelt */
function mountPrompt(options = {}, { form = false } = {}) {
    const events = [];
    const field = { value: '', style: {}, scrollHeight: 40, focus() {}, setSelectionRange() {}, dispatchEvent() {} };
    const el = { dataset: { status: 'ready' }, closest: () => (form ? { requestSubmit: () => events.push({ name: 'form-submit' }) } : null) };
    let observe = null;
    globalThis.MutationObserver = class { constructor(cb) { observe = cb; } observe() {} disconnect() {} };
    globalThis.getComputedStyle = () => ({ lineHeight: '24px', paddingTop: '0', paddingBottom: '0' });
    const instance = Object.assign(promptInput(options), { $el: el, $refs: { field, picker: null }, $nextTick: (fn) => fn(), $dispatch: (name, detail) => events.push({ name, detail }) });
    instance.init();
    const write = (text) => { field.value = text; instance.onInput(); };
    return { instance, events, write, field, setStatus: (status) => { el.dataset.status = status; observe(); } };
}

test('promptInput: Senden erst mit Inhalt, Enter sendet, Umschalt+Enter und Texteingabe per IME nicht', () => {
    const { instance, events, write, field } = mountPrompt();
    assert.equal(instance.canSend, false);
    write('Hallo');
    assert.equal(instance.canSend, true);

    const press = (opts) => { let prevented = false; instance.onKeydown({ key: 'Enter', preventDefault: () => (prevented = true), ...opts }); return prevented; };
    assert.equal(press({ shiftKey: true }), false);
    assert.equal(press({ isComposing: true }), false);
    assert.equal(events.length, 0);
    assert.equal(press({}), true);
    assert.deepEqual(events.map((e) => e.name), ['milled-prompt-submit']);
    assert.equal(events[0].detail.text, 'Hallo');
    assert.equal(field.value, '', 'ohne Formular leert Milled das Feld selbst');
});

test('promptInput: ohne submitOnEnter sendet nur Strg/Cmd+Enter', () => {
    const { instance, events, write } = mountPrompt({ submitOnEnter: false });
    write('Text');
    instance.onKeydown({ key: 'Enter', preventDefault() {} });
    assert.equal(events.length, 0);
    instance.onKeydown({ key: 'Enter', ctrlKey: true, preventDefault() {} });
    assert.equal(events.length, 1);
});

test('promptInput: in einem Formular wird das Formular abgeschickt und das Feld nicht selbst geleert', () => {
    const { instance, events, write, field } = mountPrompt({}, { form: true });
    write('Frage');
    instance.submit();
    assert.deepEqual(events.map((e) => e.name), ['milled-prompt-submit', 'form-submit']);
    assert.equal(field.value, 'Frage');
});

test('promptInput: während einer Antwort Stoppen statt Senden, mit queue wird vorgemerkt und danach automatisch gesendet', () => {
    const { instance, events, write, setStatus } = mountPrompt({ queue: true });
    setStatus('streaming');
    assert.equal(instance.showStop, true);
    assert.equal(instance.canSend, false);
    instance.stop();
    assert.equal(events.at(-1).name, 'milled-prompt-stop');

    write('Danach der Bericht');
    assert.equal(instance.showStop, false);
    assert.equal(instance.canSend, true);
    instance.submit();
    assert.equal(events.at(-1).name, 'milled-prompt-queue');
    assert.equal(instance.queued.length, 1);

    setStatus('ready');
    assert.equal(events.at(-1).name, 'milled-prompt-submit');
    assert.deepEqual([events.at(-1).detail.text, events.at(-1).detail.queued], ['Danach der Bericht', true]);
    assert.equal(instance.queued.length, 0);
});

test('promptInput: ohne queue kann während einer Antwort nichts gesendet werden', () => {
    const { instance, events, write, setStatus } = mountPrompt();
    setStatus('streaming');
    write('Zu früh');
    assert.equal(instance.canSend, false);
    instance.submit();
    assert.equal(events.length, 0);
});

test('promptInput: Anhänge werden geprüft, begrenzt und wieder entfernt', () => {
    const { instance, events } = mountPrompt({ accept: 'image/*,.pdf', maxFiles: 2, maxSize: 1000 });
    const file = (name, type, size = 10) => ({ name, type, size });

    instance.addFiles([file('a.pdf', 'application/pdf'), file('b.exe', 'application/x-msdownload'), file('c.png', 'image/png', 5000)]);
    assert.deepEqual(instance.files.map((f) => f.name), ['a.pdf']);
    assert.equal(instance.errors.length, 2, 'falscher Typ und zu groß');

    instance.addFiles([file('d.png', 'image/png')]);
    assert.equal(instance.files.length, 2);
    instance.addFiles([file('e.png', 'image/png')]);
    assert.equal(instance.files.length, 2, 'Limit erreicht');
    assert.match(instance.errors[0], /e\.png/);

    assert.equal(instance.hasContent, true);
    instance.removeFile(0);
    assert.deepEqual(instance.files.map((f) => f.name), ['d.png']);
    assert.deepEqual(events.at(-1), { name: 'milled-attachment-remove', detail: { name: 'a.pdf' } });
});

const models = [
    { id: 'schnell', name: 'Aurora Schnell', provider: 'Aurora', efforts: ['Niedrig', 'Mittel'], defaultEffort: 'Niedrig' },
    { id: 'pro', name: 'Aurora Pro', provider: 'Aurora', efforts: ['Niedrig', 'Mittel', 'Hoch', 'Maximal'], defaultEffort: 'Mittel' },
    { id: 'mini', name: 'Polaris Mini', provider: 'Polaris', efforts: [] },
];

function mountModels(options = {}) {
    const events = [];
    const instance = Object.assign(modelSelector({ models, ...options }), {
        $refs: { modelInput: { dispatchEvent() {} }, effortInput: { dispatchEvent() {} } },
        $nextTick: (fn) => fn(),
        $dispatch: (name, detail) => events.push({ name, detail }),
    });
    instance.init();
    return { instance, events };
}

test('modelSelector: Standardmodell und Standard-Aufwand, Gruppen und Suche', () => {
    const { instance } = mountModels();
    assert.equal(instance.current.id, 'schnell');
    assert.equal(instance.effortName, 'Niedrig');

    instance.query = 'polar';
    assert.deepEqual(models.filter((m) => instance.matches(m.id)).map((m) => m.id), ['mini']);
    assert.equal(instance.groupHasMatches('Aurora'), false);
    assert.equal(instance.groupHasMatches('Polaris'), true);
    // Groß-/Kleinschreibung ist egal, gesucht wird in Name und Anbieter
    instance.query = 'AURORA pro';
    assert.deepEqual(models.filter((m) => instance.matches(m.id)).map((m) => m.id), ['pro']);
    instance.query = 'pro';
    assert.deepEqual(models.filter((m) => instance.matches(m.id)).map((m) => m.id), ['pro']);
    instance.query = 'gibtsnicht';
    assert.equal(instance.noMatches, true);
});

test('modelSelector: Wechsel nimmt den Standard des Modells, Zurückkehren stellt die Wahl wieder her', () => {
    const { instance, events } = mountModels({ value: 'pro', effort: 'Hoch' });
    assert.equal(instance.effortName, 'Hoch');
    instance.setEffort(3);
    assert.equal(instance.effortName, 'Maximal');

    instance.select('schnell');
    assert.equal(instance.effortName, 'Niedrig', 'Standard des anderen Modells');
    instance.select('pro');
    assert.equal(instance.effortName, 'Maximal', 'frühere Wahl kommt zurück');
    assert.deepEqual(events.at(-1), { name: 'milled-model-change', detail: { model: 'pro', effort: 'Maximal' } });
});

test('modelSelector: ohne Stufen kein Regler und kein Aufwand im Ereignis; unbekannte Stufe wird ignoriert', () => {
    const { instance, events } = mountModels({ value: 'mini' });
    assert.equal(instance.efforts.length, 0);
    assert.equal(instance.effortName, '');
    instance.setEffort(2);
    assert.equal(events.length, 0);
    instance.select('mini');
    assert.deepEqual(events.at(-1).detail, { model: 'mini', effort: null });
});

test('modelSelector: ohne Standardstufe gilt die mittlere; open/close merken sich den Zustand', () => {
    const { instance } = mountModels({ models: [{ id: 'x', name: 'X', efforts: ['A', 'B', 'C'] }], value: 'x' });
    assert.equal(instance.effortName, 'B');
    instance.close();
    assert.equal(instance.open, false);
});

test('currentTaskIndex: früheste laufende oder wartende Aufgabe, unterbrochene zählen nicht', () => {
    assert.equal(currentTaskIndex(['complete', 'active', 'pending'], 'running'), 1);
    assert.equal(currentTaskIndex(['complete', 'requires-action', 'active'], 'awaiting-input'), 1);
    assert.equal(currentTaskIndex(['complete', 'active', 'pending'], 'stopped'), -1);
    assert.equal(currentTaskIndex(['complete', 'active', 'pending'], 'error'), -1);
    assert.equal(currentTaskIndex(['complete', 'complete'], 'complete'), -1);
});

test('agentProgress: markiert die aktuelle Aufgabe und sagt Zustandswechsel einmal an', () => {
    const attrs = new Map();
    const task = (status, title, label) => ({
        dataset: { status, title, label },
        classList: { contains: (name) => name === 'milled-agent__task' },
        setAttribute(name, value) { attrs.set(`${title}:${name}`, value); },
        removeAttribute(name) { attrs.delete(`${title}:${name}`); },
    });
    const tasks = [task('complete', 'A', 'erledigt'), task('active', 'B', 'läuft'), task('pending', 'C', 'offen')];
    const root = { dataset: { status: 'running' }, querySelectorAll: () => tasks, contains: () => false };
    globalThis.MutationObserver = class { constructor(cb) { this.cb = cb; } observe() {} disconnect() {} };
    const instance = Object.assign(agentProgress({ open: true, status: 'running' }), { $el: root });
    instance.init();
    assert.equal(attrs.get('B:aria-current'), 'step');
    assert.equal(instance.announcement, '', 'das erste Rendern bleibt still');

    tasks[1].dataset.status = 'complete';
    tasks[1].dataset.label = 'erledigt';
    tasks[2].dataset.status = 'active';
    tasks[2].dataset.label = 'läuft';
    instance.onChange([{ target: tasks[1], oldValue: 'active' }, { target: tasks[2], oldValue: 'pending' }, { target: tasks[0], oldValue: 'complete' }]);
    assert.equal(attrs.has('B:aria-current'), false);
    assert.equal(attrs.get('C:aria-current'), 'step');
    assert.equal(instance.announcement, 'C: läuft', 'letzte Änderung zählt; unveränderte Aufgabe schweigt');

    root.dataset.status = 'stopped';
    instance.markCurrent();
    assert.equal(attrs.has('C:aria-current'), false, 'unterbrochen: keine aktuelle Aufgabe');
});

const frage = (extra) => ({ id: 'db', title: 'DB?', options: ['mysql', 'pgsql', 'sqlite'], choices: true, ...extra });

test('approval: Weiter erst mit Antwort, eine Freigabe ohne Auswahl ist immer bestätigbar', () => {
    const { instance } = mount(approval([frage({ id: 'a' }), frage({ id: 'b', multiple: true }), { id: 'ok', choices: false }]));
    assert.equal(instance.canContinue, false);
    instance.answers.a = 'mysql';
    assert.equal(instance.canContinue, true);
    instance.index = 1;
    assert.equal(instance.canContinue, false);
    instance.custom.b = '  eigene  ';
    assert.equal(instance.canContinue, true, 'ein eigener Text zählt als Antwort');
    instance.custom.b = '';
    instance.answers.b = ['x'];
    assert.equal(instance.canContinue, true);
    instance.index = 2;
    assert.equal(instance.canContinue, true);
});

test('approval: Überspringen lässt sich pro Frage sperren und die letzte Frage zählt die übrigen Unbeantworteten', () => {
    const { instance } = mount(approval([frage({ id: 'a', skippable: false }), frage({ id: 'b' }), frage({ id: 'c' })]));
    assert.equal(instance.skippable, false);
    instance.index = 1;
    assert.equal(instance.skippable, true);
    instance.index = 2;
    assert.equal(instance.skippedCount, 2, 'a und b sind noch unbeantwortet');
    instance.answers.a = 'mysql';
    assert.equal(instance.skippedCount, 1);
});

test('approval: Zifferntasten wählen Optionen, Enter und Strg+Enter sind Weiter, im Textfeld nicht', () => {
    const { instance, events } = mount(approval([frage({ id: 'a' }), frage({ id: 'b', multiple: true }), frage({ id: 'c' })]));
    const key = (event) => { let prevented = false; instance.onKey({ preventDefault: () => (prevented = true), target: { tagName: 'BODY' }, ...event }); return prevented; };

    assert.equal(key({ key: '2' }), true);
    assert.equal(instance.answers.a, 'pgsql');
    assert.equal(key({ key: '9' }), false, 'gibt es nicht');
    assert.equal(key({ key: '1', target: { tagName: 'INPUT', type: 'text' } }), false, 'im Textfeld wird getippt');
    assert.equal(key({ key: '1', isComposing: true }), false);

    assert.equal(key({ key: 'Enter', target: { tagName: 'INPUT', type: 'radio' } }), true);
    assert.equal(instance.index, 1, 'Enter auf einer Option = Weiter, bei einer beantworteten Frage');
    // Mehrfachauswahl schaltet um
    key({ key: '1' }); key({ key: '3' }); key({ key: '1' });
    assert.deepEqual(instance.answers.b, ['sqlite']);
    // Strg+Enter in einem Textfeld = Weiter
    assert.equal(key({ key: 'Enter', ctrlKey: true, target: { tagName: 'INPUT', type: 'text' } }), true);
    assert.equal(instance.index, 2);
    // Frage c ist unbeantwortet: Enter tut nichts
    key({ key: 'Enter', target: { tagName: 'INPUT', type: 'radio' } });
    assert.equal(instance.index, 2);
    assert.equal(events.some((e) => e.name === 'milled-approval'), false);
});

test('autoCollapse: Zuklappen mit Verzögerung, nur wenn der Status so bleibt und der Fokus nicht im Inhalt liegt', () => {
    mock.timers.enable({ apis: ['setTimeout'] });
    try {
        const { instance, change } = mount(autoCollapse({ open: true, status: 'streaming', collapseOn: ['complete'], openOn: ['streaming'], collapseDelay: 1000 }));
        change('complete');
        assert.equal(instance.open, true, 'noch offen, damit man das Ende sieht');
        mock.timers.tick(999);
        assert.equal(instance.open, true);
        mock.timers.tick(2);
        assert.equal(instance.open, false);

        // Statuswechsel vor Ablauf bricht das Zuklappen ab
        instance.open = true;
        change('streaming');
        change('complete');
        change('streaming');
        mock.timers.tick(2000);
        assert.equal(instance.open, true);

        // Fokus im Inhalt: warten bis er geht
        change('complete');
        instance.focusInside = () => true;
        mock.timers.tick(1000);
        assert.equal(instance.open, true);
        assert.equal(instance.pendingCollapse, true);
        instance.focusInside = () => false;
        instance.onFocusOut();
        assert.equal(instance.open, false);
    } finally {
        mock.timers.reset();
    }
});

test('autoCollapse: collapseDelay -1 klappt nie von selbst zu', () => {
    const { instance, change } = mount(autoCollapse({ open: true, status: 'streaming', collapseOn: ['complete'], collapseDelay: -1 }));
    change('complete');
    assert.equal(instance.open, true);
});

test('autoCollapse und agentProgress: destroy() läuft ohne Fehler, stoppt den Zuklapp-Timer und trennt alle Beobachter', () => {
    mock.timers.enable({ apis: ['setTimeout'] });
    try {
        let disconnected = 0;
        const { instance, change } = mount(autoCollapse({ open: true, status: 'streaming', collapseOn: ['complete'], collapseDelay: 1000 }));
        globalThis.MutationObserver.prototype.disconnect = () => disconnected++;
        change('complete');
        assert.doesNotThrow(() => instance.destroy());
        assert.equal(instance.timer, null);
        mock.timers.tick(2000);
        assert.equal(instance.open, true, 'nach destroy() klappt nichts mehr zu');
        assert.equal(disconnected, 1);

        const root = { dataset: { status: 'running' }, querySelectorAll: () => [], contains: () => false };
        const progress = Object.assign(agentProgress({ open: true, status: 'running' }), { $el: root });
        progress.init();
        disconnected = 0;
        assert.doesNotThrow(() => progress.destroy());
        assert.equal(disconnected, 2, 'Status- und Aufgaben-Beobachter');
    } finally {
        mock.timers.reset();
    }
});

test('conversation: weiche Ränder nur, wo oben oder unten noch Inhalt liegt; initial und resize steuern das Scrollen', () => {
    const props = {};
    const viewport = { scrollHeight: 1000, clientHeight: 300, scrollTop: 0, style: { setProperty: (name, value) => (props[name] = value) }, scrollTo: (o) => (viewport.last = o) };
    globalThis.MutationObserver = class { observe() {} disconnect() {} };
    globalThis.window = { matchMedia: () => ({ matches: false }) };
    const make = (options) => Object.assign(conversation(options), { $refs: { viewport, content: {} } });

    const smooth = make({ initial: 'smooth', resize: 'instant' });
    smooth.init();
    assert.equal(viewport.last.behavior, 'smooth', 'initial smooth');
    viewport.scrollTop = 0;
    smooth.updateFades();
    assert.deepEqual([props['--milled-fade-top'], props['--milled-fade-bottom']], ['0px', '1.75rem'], 'ganz oben: nur unten ein Rand');
    viewport.scrollTop = 400;
    smooth.updateFades();
    assert.deepEqual([props['--milled-fade-top'], props['--milled-fade-bottom']], ['1.75rem', '1.75rem'], 'in der Mitte: beide');
    viewport.scrollTop = 700;
    smooth.updateFades();
    assert.deepEqual([props['--milled-fade-top'], props['--milled-fade-bottom']], ['1.75rem', '0px'], 'ganz unten: nur oben');
    viewport.clientHeight = 2000;
    smooth.updateFades();
    assert.deepEqual([props['--milled-fade-top'], props['--milled-fade-bottom']], ['0px', '0px'], 'passt alles hinein: keine Ränder');

    viewport.clientHeight = 300;
    make({}).init();
    assert.equal(viewport.last.behavior, 'auto', 'Standard ist sofort');
});

test('promptInput: bei einem Fehler lässt sich weiter senden', () => {
    const { instance, write, setStatus } = mountPrompt();
    write('Noch einmal');
    setStatus('error');
    assert.equal(instance.canSend, true);
    assert.equal(instance.busy, false);
});


test('promptInput: Spracheingabe nimmt beim Drücken auf, zeigt Text live und behält ihn nach dem Loslassen', () => {
    let recognition;
    globalThis.document = { documentElement: { lang: 'de' } };
    Object.defineProperty(globalThis, 'navigator', { value: { language: 'de-DE' }, configurable: true, writable: true });
    globalThis.window = {
        SpeechRecognition: class {
            constructor() { recognition = this; }
            start() { this.started = true; }
            stop() { this.onend(); }
        },
    };
    const { instance, events, field, write } = mountPrompt({ voice: true });
    assert.equal(instance.voiceSupported, true);
    write('Frage:');
    instance.startVoice();
    assert.equal(instance.listening, true);
    assert.equal(recognition.lang, 'de');
    assert.equal(recognition.interimResults, true);
    recognition.onresult({ results: [[{ transcript: 'wie spät' }], [{ transcript: 'ist es' }]] });
    assert.equal(field.value, 'Frage: wie spät ist es');
    instance.stopVoice();
    assert.equal(instance.listening, false);
    assert.equal(field.value, 'Frage: wie spät ist es');
    assert.deepEqual(events.filter((e) => e.name.startsWith('milled-prompt-voice')).map((e) => e.name), ['milled-prompt-voice-start', 'milled-prompt-voice-end']);
    assert.equal(events.at(-1).detail.text, 'wie spät ist es');
});

test('promptInput: Spracheingabe ohne Browser-Unterstützung bleibt aus; Mikrofon verweigert zeigt eine Meldung', () => {
    globalThis.window = {};
    assert.equal(mountPrompt({ voice: true }).instance.voiceSupported, false);

    let recognition;
    globalThis.document = { documentElement: { lang: 'en' } };
    Object.defineProperty(globalThis, 'navigator', { value: { language: 'en-US' }, configurable: true, writable: true });
    globalThis.window = { webkitSpeechRecognition: class { constructor() { recognition = this; } start() {} stop() { this.onend(); } } };
    const { instance } = mountPrompt({ voice: true });
    instance.startVoice();
    recognition.onerror({ error: 'not-allowed' });
    assert.deepEqual(instance.errors, ['Microphone access is not allowed.']);
    instance.stopVoice();
});

test('modelSelector: Suche ignoriert Akzente, Pfeiltasten überspringen gesperrte Modelle', () => {
    const liste = [
        { id: 'a', name: 'Café Eins', provider: 'Alpha' },
        { id: 'b', name: 'Gesperrt', provider: 'Alpha', disabled: true },
        { id: 'c', name: 'Cafe Drei', provider: 'Beta' },
    ];
    const fokus = [];
    const knoepfe = Object.fromEntries(liste.map((m) => [m.id, { dataset: { id: m.id }, focus() { fokus.push(m.id); } }]));
    let aktiv = knoepfe.a;
    globalThis.document = { activeElement: aktiv };
    globalThis.CSS = { escape: (text) => text };
    const instance = Object.assign(modelSelector({ models: liste }), {
        $refs: { list: { querySelector: (selector) => knoepfe[/data-id="([^"]+)"/.exec(selector)[1]] } },
        $nextTick: (fn) => fn(),
        $dispatch() {},
    });
    instance.init();

    instance.query = 'cafe';
    assert.deepEqual(liste.filter((m) => instance.matches(m.id)).map((m) => m.id), ['a', 'c']);
    assert.equal(instance.groupHasMatches('Beta'), true);
    instance.query = 'zzz';
    assert.equal(instance.noMatches, true);

    instance.query = '';
    instance.move(1);
    assert.deepEqual(fokus, ['c']);
    globalThis.document.activeElement = knoepfe.c;
    instance.move(1);
    assert.deepEqual(fokus, ['c', 'a']);
});

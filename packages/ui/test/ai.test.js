import test, { mock } from 'node:test';
import assert from 'node:assert/strict';
import { CONVERSATION_BUSY_SELECTOR, CONVERSATION_FADE, VOICE_TAP_MS, agentProgress, approval, attachment, attachmentGroup, autoCollapse, conversation, currentTaskIndex, modelSelector, progressAnnouncement, promptInput } from '../src/components/ai/ai.js';
import { attachmentKind } from '../src/lib/attachment.js';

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
    // Feine Zeiger (Maus): Enter sendet; einzelne Tests schalten auf Touch um
    globalThis.window = { ...(globalThis.window ?? {}), matchMedia: () => ({ matches: false }) };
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
    assert.equal(currentTaskIndex(['done', 'running', 'pending'], 'running'), 1);
    assert.equal(currentTaskIndex(['done', 'awaiting-input', 'running'], 'awaiting-input'), 1);
    assert.equal(currentTaskIndex(['done', 'running', 'pending'], 'stopped'), -1);
    assert.equal(currentTaskIndex(['done', 'running', 'pending'], 'error'), -1);
    assert.equal(currentTaskIndex(['done', 'done'], 'done'), -1);
});

test('agentProgress: kennt die aktuelle Aufgabe (für die aria-current-Bindung) und sagt alle Zustandswechsel eines Updates an', () => {
    const task = (status, title, label) => ({
        dataset: { status, title, label },
        classList: { contains: (name) => name === 'milled-agent__task' },
    });
    const tasks = [task('done', 'A', 'erledigt'), task('running', 'B', 'läuft'), task('pending', 'C', 'offen')];
    const root = { dataset: { status: 'running', label: 'Plan: Läuft' }, querySelectorAll: () => tasks, contains: () => false };
    globalThis.MutationObserver = class { constructor(cb) { this.cb = cb; } observe() {} disconnect() {} };
    const instance = Object.assign(agentProgress({ open: true, status: 'running' }), { $el: root });
    instance.init();
    assert.equal(instance.isCurrent(tasks[1]), true);
    assert.equal(instance.isCurrent(tasks[0]), false);
    assert.equal(instance.announcement, '', 'das erste Rendern bleibt still');

    tasks[1].dataset.status = 'done';
    tasks[1].dataset.label = 'erledigt';
    tasks[2].dataset.status = 'running';
    tasks[2].dataset.label = 'läuft';
    instance.onChange([{ target: tasks[1], oldValue: 'running' }, { target: tasks[2], oldValue: 'pending' }, { target: tasks[0], oldValue: 'done' }]);
    assert.equal(instance.isCurrent(tasks[1]), false);
    assert.equal(instance.isCurrent(tasks[2]), true);
    assert.equal(instance.announcement, 'B: erledigt. C: läuft', 'beide Änderungen; unveränderte Aufgabe schweigt (C6-61)');

    // Der ganze Plan wechselt: auch das wird angesagt; unterbrochen gibt es keine aktuelle Aufgabe mehr
    root.dataset.status = 'stopped';
    root.dataset.label = 'Plan: Gestoppt';
    instance.onChange([{ target: root, oldValue: 'running' }]);
    assert.equal(instance.announcement, 'Plan: Gestoppt');
    assert.equal(instance.isCurrent(tasks[2]), false, 'unterbrochen: keine aktuelle Aufgabe');
});

test('progressAnnouncement: jede Aufgabe nur einmal, ohne Änderung still, alte Statuswörter zählen weiter als aktuell', () => {
    const plan = { dataset: { status: 'done', label: 'Plan: Fertig' } };
    const a = { dataset: { status: 'done', title: 'A', label: 'erledigt' }, classList: { contains: () => true } };
    assert.equal(progressAnnouncement([{ target: a, oldValue: 'running' }, { target: a, oldValue: 'running' }, { target: plan, oldValue: 'running' }], plan), 'A: erledigt. Plan: Fertig');
    assert.equal(progressAnnouncement([{ target: a, oldValue: 'done' }], plan), '');
    assert.equal(currentTaskIndex(['done', 'requires-action'], 'running'), 1);
    assert.equal(currentTaskIndex(['active'], 'running'), 0);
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

test('conversation: weiche Ränder nur, wo oben oder unten noch Inhalt liegt (gebundener Zustand); initial und resize steuern das Scrollen', () => {
    const viewport = { scrollHeight: 1000, clientHeight: 300, scrollTop: 0, dataset: {}, scrollTo: (o) => (viewport.last = o) };
    globalThis.MutationObserver = class { observe() {} disconnect() {} };
    globalThis.window = { matchMedia: () => ({ matches: false }) };
    const make = (options) => Object.assign(conversation(options), { $refs: { viewport, content: {} } });
    const fade = CONVERSATION_FADE;
    const fades = (instance) => [instance.fades['--milled-fade-top'], instance.fades['--milled-fade-bottom']];

    const smooth = make({ initial: 'smooth', resize: 'instant' });
    smooth.init();
    assert.equal(viewport.last.behavior, 'smooth', 'initial smooth');
    viewport.scrollTop = 0;
    smooth.updateFades();
    assert.deepEqual(fades(smooth), ['0px', fade], 'ganz oben: nur unten ein Rand');
    viewport.scrollTop = 400;
    smooth.updateFades();
    assert.deepEqual(fades(smooth), [fade, fade], 'in der Mitte: beide');
    viewport.scrollTop = 700;
    smooth.updateFades();
    assert.deepEqual(fades(smooth), [fade, '0px'], 'ganz unten: nur oben');
    viewport.clientHeight = 2000;
    smooth.updateFades();
    assert.deepEqual(fades(smooth), ['0px', '0px'], 'passt alles hinein: keine Ränder');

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

test('attachmentKind: gleiche Dateiarten wie <milled:chat-attachment>, MIME-Typ hat Vorrang', () => {
    assert.equal(attachmentKind('Angebot.PDF'), 'pdf');
    assert.equal(attachmentKind('Daten.xlsx'), 'spreadsheet');
    assert.equal(attachmentKind('foto.jpeg'), 'image');
    assert.equal(attachmentKind('Scan', 'application/pdf'), 'pdf');
    assert.equal(attachmentKind('a.zip', '.mp3'), 'audio');
    assert.equal(attachmentKind('ohne-endung'), 'file');
    assert.equal(attachmentKind('.bashrc'), 'file');
});

test('autoCollapse: mit announce wird jeder Statuswechsel einmal angesagt; gestoppt gilt als unterbrochen', () => {
    delete globalThis.document;
    const { instance, el, change } = mount(autoCollapse({ open: false, status: 'running', collapseOn: ['done'], openOn: ['awaiting-input'], announce: true }));
    assert.equal(instance.interrupted, false);
    el.dataset.label = 'deleteOrders: Freigabe nötig';
    change('awaiting-input');
    assert.equal(instance.open, true);
    assert.equal(instance.announcement, 'deleteOrders: Freigabe nötig');
    change('stopped');
    assert.equal(instance.interrupted, true);

    const silent = mount(autoCollapse({ status: 'running', collapseOn: ['done'] }));
    silent.el.dataset.label = 'x';
    silent.change('done');
    assert.equal(silent.instance.announcement, '', 'ohne announce bleibt es still');
});

/** Fokus-fähiges Element für die Tests der Fokus-Rettung */
function focusable(doc, name, extra = {}) {
    return { name, offsetParent: {}, focus() { doc.activeElement = this; }, contains(other) { return other === this; }, ...extra };
}

test('approval: nach Fertig geht der Fokus auf die Bestätigung, nach dem Schließen dorthin, woher er kam (C6-30)', () => {
    const doc = { body: { name: 'body' } };
    doc.activeElement = doc.body;
    globalThis.document = doc;
    const done = focusable(doc, 'fertig');
    const button = focusable(doc, 'weiter');
    const card = { contains: (other) => other === button, querySelector: () => null, parentElement: null };
    const instance = Object.assign(approval([{ id: 'ok', choices: false }]), { $el: card, $refs: { done }, $nextTick: (fn) => fn(), $dispatch() {} });
    instance.init();
    button.focus();
    // Die Fragen verschwinden: der Knopf ist nicht mehr sichtbar
    instance.$nextTick = (fn) => { button.offsetParent = null; doc.activeElement = doc.body; fn(); };
    instance.advance();
    assert.equal(doc.activeElement, done);

    const before = focusable(doc, 'vorher');
    const close = focusable(doc, 'schliessen');
    const second = Object.assign(approval([{ id: 'x' }]), { $el: { contains: (other) => other === close, parentElement: null }, $refs: {}, $dispatch() {} });
    second.init();
    second.onFocusIn({ relatedTarget: before });
    second.onFocusIn({ relatedTarget: close });
    assert.equal(second.returnTo, before, 'nur ein Ziel außerhalb der Karte zählt');
    close.focus();
    second.$nextTick = (fn) => { close.offsetParent = null; doc.activeElement = doc.body; fn(); };
    second.dismiss();
    assert.equal(doc.activeElement, before);
    delete globalThis.document;
});

test('conversation: aria-busy von Hand (data-busy) oder solange darin eine Antwort entsteht; der Knopf gibt den Fokus an den Verlauf', () => {
    const doc = { body: {} };
    doc.activeElement = doc.body;
    globalThis.document = doc;
    let growing = false;
    const viewport = { scrollHeight: 300, clientHeight: 300, scrollTop: 0, dataset: { busy: 'false' }, scrollTo() {}, offsetParent: {}, focus(options) { doc.activeElement = this; this.options = options; } };
    const content = { querySelector: (selector) => (growing && selector === CONVERSATION_BUSY_SELECTOR ? {} : null) };
    globalThis.MutationObserver = class { observe() {} disconnect() {} };
    globalThis.window = { matchMedia: () => ({ matches: false }) };
    const scroll = focusable(doc, 'nach-unten');
    const instance = Object.assign(conversation(), { $refs: { viewport, content, scroll }, $nextTick: (fn) => fn() });
    instance.init();
    assert.equal(instance.busy, false);
    growing = true;
    instance.updateBusy();
    assert.equal(instance.busy, true, 'wachsende Antwort im Verlauf');
    growing = false;
    viewport.dataset.busy = 'true';
    instance.updateBusy();
    assert.equal(instance.busy, true, 'Prop busy');

    scroll.focus();
    instance.$nextTick = (fn) => { scroll.offsetParent = null; doc.activeElement = doc.body; fn(); };
    instance.jumpToBottom();
    assert.equal(doc.activeElement, viewport);
    assert.deepEqual(viewport.options, { preventScroll: true });
    instance.destroy();
    delete globalThis.document;
});

test('promptInput: IME-Enter (keyCode 229) und Enter auf Touch-Tastaturen senden nicht; submitting gilt als submitted', () => {
    const { instance, events, write, setStatus } = mountPrompt();
    write('Hallo');
    instance.onKeydown({ key: 'Enter', keyCode: 229, preventDefault() {} });
    assert.equal(events.length, 0, 'Safari beendet so eine Komposition');
    globalThis.window = { ...globalThis.window, matchMedia: (query) => ({ matches: query === '(pointer: coarse)' }) };
    instance.onKeydown({ key: 'Enter', preventDefault() {} });
    assert.equal(events.length, 0, 'Touch: Enter ist ein Zeilenumbruch');
    instance.onKeydown({ key: 'Enter', ctrlKey: true, preventDefault() {} });
    assert.equal(events.length, 1, 'mit Strg/Cmd sendet es trotzdem');

    setStatus('submitting');
    assert.equal(instance.status, 'submitted');
    assert.equal(instance.busy, true);
});

test('promptInput: Warteschlange mit festen Schlüsseln, Entfernen gibt den Fokus weiter (C6-40)', () => {
    const doc = { body: {} };
    doc.activeElement = doc.body;
    globalThis.document = doc;
    const { instance, write, setStatus, field } = mountPrompt({ queue: true });
    field.offsetParent = {};
    field.focus = function () { doc.activeElement = this; };
    setStatus('streaming');
    write('Erste');
    instance.submit();
    write('Zweite');
    instance.submit();
    assert.deepEqual(instance.queued.map((item) => [item.id, item.text]), [[1, 'Erste'], [2, 'Zweite']]);

    const button = focusable(doc, 'entfernen');
    button.focus();
    instance.$refs.queue = { querySelectorAll: () => [] };
    instance.$nextTick = (fn) => { button.offsetParent = null; doc.activeElement = doc.body; fn(); };
    instance.removeQueued(1, button);
    assert.deepEqual(instance.queued.map((item) => item.text), ['Zweite']);
    assert.equal(doc.activeElement, field, 'kein weiterer Eintrag sichtbar: die Textfläche');
    delete globalThis.document;
});

test('promptInput: kurz antippen schaltet die Aufnahme ein und wieder aus, Halten nimmt nur solange auf (C6-37)', (t) => {
    let recognition;
    globalThis.document = { documentElement: { lang: 'de' } };
    Object.defineProperty(globalThis, 'navigator', { value: { language: 'de-DE' }, configurable: true, writable: true });
    globalThis.window = { SpeechRecognition: class { constructor() { recognition = this; } start() {} stop() { this.onend(); } abort() { this.aborted = true; } } };
    t.mock.timers.enable({ apis: ['Date'] });
    const { instance } = mountPrompt({ voice: true });

    instance.pressVoice();
    t.mock.timers.tick(VOICE_TAP_MS - 100);
    instance.releaseVoice();
    assert.equal(instance.listening, true, 'angetippt: läuft weiter');
    instance.pressVoice();
    assert.equal(instance.listening, false, 'zweiter Druck beendet');
    instance.releaseVoice();
    assert.equal(instance.listening, false);

    instance.pressVoice();
    t.mock.timers.tick(VOICE_TAP_MS + 200);
    instance.releaseVoice();
    assert.equal(instance.listening, false, 'gehalten: Loslassen beendet');

    // Entfernt man das Feld während einer Aufnahme, endet sie (Mikrofon aus, C6-02)
    instance.pressVoice();
    const running = recognition;
    instance.destroy();
    assert.equal(running.aborted, true);
    assert.equal(instance.recognition, null);
    assert.equal(instance.meterLive, false);
});

test('promptInput: Ziehen nimmt nur Dateien an und nichts, wenn das Feld gesperrt ist (C6-36); Anhänge kennen Art und Typnamen', () => {
    const { instance, field } = mountPrompt({ kinds: { pdf: 'PDF-Dokument' } });
    const drag = (types) => ({ dataTransfer: { types, files: [] }, prevented: false, preventDefault() { this.prevented = true; } });

    const text = drag(['text/plain']);
    instance.onDragOver(text);
    assert.equal(text.prevented, false, 'markierter Text darf in die Textfläche');
    assert.equal(instance.dragging, false);

    const files = drag(['Files']);
    instance.onDragOver(files);
    assert.equal(files.prevented, true);
    assert.equal(instance.dragging, true);

    field.disabled = true;
    const locked = drag(['Files']);
    instance.onDrop(locked);
    assert.equal(locked.prevented, false);
    assert.equal(instance.dragging, false);

    const pdf = { name: 'Angebot.pdf', size: 2048, type: 'application/pdf' };
    assert.equal(instance.fileKind(pdf), 'pdf');
    assert.equal(instance.fileIcon({ name: 'x.bin', type: '' }), 'paper-clip');
    assert.match(instance.fileMeta(pdf), /^PDF-Dokument · /);
});

test('attachmentGroup: zählt ohne count selbst, Öffnen und Schließen geben den Fokus weiter (C6-44)', () => {
    const doc = { body: {} };
    doc.activeElement = doc.body;
    globalThis.document = doc;
    const toggle = focusable(doc, 'stapel');
    const collapse = focusable(doc, 'einklappen', { offsetParent: null });
    const items = { querySelectorAll: () => [1, 2, 3], querySelector: () => null };
    const group = Object.assign(attachmentGroup(), { $el: {}, $refs: { toggle, collapse, items } });
    group.init();
    assert.equal(group.count, 3);
    assert.equal(Object.assign(attachmentGroup({ count: 7 }), { $el: {}, $refs: { items } }).count, 7);

    toggle.focus();
    group.$nextTick = (fn) => { toggle.offsetParent = null; collapse.offsetParent = {}; doc.activeElement = doc.body; fn(); };
    group.expand();
    assert.equal(group.open, true);
    assert.equal(doc.activeElement, collapse);

    group.$nextTick = (fn) => { collapse.offsetParent = null; toggle.offsetParent = {}; doc.activeElement = doc.body; fn(); };
    group.collapse();
    assert.equal(doc.activeElement, toggle);
    delete globalThis.document;
});

test('attachment: Entfernen meldet das Ereignis; verschwindet der Anhang, geht der Fokus zum nächsten', () => {
    const doc = { body: {} };
    globalThis.document = doc;
    const nextButton = focusable(doc, 'naechster');
    const next = { classList: { contains: (name) => name === 'milled-attach' }, querySelector: () => nextButton };
    const remove = focusable(doc, 'entfernen');
    const events = [];
    const el = { nextElementSibling: next, previousElementSibling: null, contains: (other) => other === remove, closest: () => null };
    const instance = Object.assign(attachment(), { $el: el, $dispatch: (name, detail) => events.push({ name, detail }) });
    remove.focus();
    instance.remove('a.pdf');
    assert.deepEqual(events, [{ name: 'milled-attachment-remove', detail: { name: 'a.pdf' } }]);
    // Livewire entfernt den Anhang: der Fokus lag darin und ist jetzt auf body
    remove.offsetParent = null;
    doc.activeElement = doc.body;
    instance.destroy();
    assert.equal(doc.activeElement, nextButton);
    delete globalThis.document;
});

test('modelSelector: Pos1/Ende, Tippen springt zu einem Modell, Tab aus dem Panel schließt (C6-26)', () => {
    const liste = [
        { id: 'a', name: 'Alpha', provider: 'X' },
        { id: 'b', name: 'Beta', provider: 'X' },
        { id: 'c', name: 'Gamma', provider: 'Y', disabled: true },
        { id: 'd', name: 'Delta', provider: 'Y' },
    ];
    const fokus = [];
    const knoepfe = Object.fromEntries(liste.map((m) => [m.id, { dataset: { id: m.id }, focus() { fokus.push(m.id); globalThis.document.activeElement = this; } }]));
    globalThis.document = { activeElement: knoepfe.a };
    globalThis.CSS = { escape: (text) => text };
    const inside = {};
    const instance = Object.assign(modelSelector({ models: liste }), {
        $root: { contains: (node) => node === inside },
        $refs: { list: { querySelector: (selector) => knoepfe[/data-id="([^"]+)"/.exec(selector)[1]] } },
        $nextTick: (fn) => fn(),
        $dispatch() {},
    });
    instance.edge(true);
    assert.deepEqual(fokus, ['d'], 'Ende: letztes wählbares Modell');
    instance.edge(false);
    assert.deepEqual(fokus, ['d', 'a']);
    const key = (name, target = { tagName: 'BUTTON' }) => ({ key: name, target, prevented: false, preventDefault() { this.prevented = true; } });
    const typed = key('b');
    instance.jumpTo(typed);
    assert.equal(fokus.at(-1), 'b');
    assert.equal(typed.prevented, true);
    instance.jumpTo(key('g'));
    assert.equal(fokus.at(-1), 'b', 'gesperrtes Gamma wird übersprungen');
    instance.jumpTo(key('d', { tagName: 'INPUT' }));
    assert.equal(fokus.at(-1), 'b', 'im Suchfeld wird getippt, nicht gesprungen');

    instance.open = true;
    instance.onFocusOut({ relatedTarget: inside });
    assert.equal(instance.open, true);
    instance.onFocusOut({ relatedTarget: {} });
    assert.equal(instance.open, false);
    delete globalThis.document;
});

import assert from 'node:assert/strict';
import { test } from 'node:test';
import { joinSpoken, speechRecognitionClass, voiceErrorKey } from '../src/lib/voice.js';

test('joinSpoken: hängt Gesprochenes mit einem Leerzeichen an, wo nötig', () => {
    assert.equal(joinSpoken('', 'Hallo Welt'), 'Hallo Welt');
    assert.equal(joinSpoken('Hallo', ' Welt '), 'Hallo Welt');
    assert.equal(joinSpoken('Hallo ', 'Welt'), 'Hallo Welt');
    assert.equal(joinSpoken('Hallo', ''), 'Hallo');
});

test('speechRecognitionClass: findet die Erkennung mit und ohne Präfix, sonst null', () => {
    class A {}
    class B {}
    assert.equal(speechRecognitionClass({ SpeechRecognition: A, webkitSpeechRecognition: B }), A);
    assert.equal(speechRecognitionClass({ webkitSpeechRecognition: B }), B);
    assert.equal(speechRecognitionClass({}), null);
});

test('voiceErrorKey: Mikrofon verweigert und Fehler werden gemeldet, Stille nicht', () => {
    assert.equal(voiceErrorKey('not-allowed'), 'voice.denied');
    assert.equal(voiceErrorKey('network'), 'voice.error');
    assert.equal(voiceErrorKey('no-speech'), null);
    assert.equal(voiceErrorKey('aborted'), null);
});

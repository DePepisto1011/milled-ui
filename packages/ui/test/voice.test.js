import assert from 'node:assert/strict';
import { test } from 'node:test';
import { joinSpoken, levelsFromBytes, speechRecognitionClass, voiceErrorKey } from '../src/lib/voice.js';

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

test('levelsFromBytes: fasst Frequenzwerte zu Balken zusammen (0 bis 1)', () => {
    const stille = levelsFromBytes(new Uint8Array(64), 8);
    assert.equal(stille.length, 8);
    assert.ok(stille.every((level) => level === 0));
    const laut = levelsFromBytes(new Uint8Array(64).fill(255), 8);
    assert.ok(laut.every((level) => level === 1));
    const links = new Uint8Array(64);
    links.fill(255, 0, 8);
    const pegel = levelsFromBytes(links, 8);
    assert.ok(pegel[0] > pegel[7]);
});

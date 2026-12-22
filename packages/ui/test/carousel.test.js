import test from 'node:test';
import assert from 'node:assert/strict';
import { autoplayRuns, toggleAutoplay } from '../src/lib/carousel.js';

const idle = { userPaused: false, hovered: false, focused: false };

test('autoplayRuns: läuft nur ohne Pause durch Nutzer, Maus oder Fokus', () => {
    assert.equal(autoplayRuns(idle), true);
    assert.equal(autoplayRuns({ ...idle, userPaused: true }), false);
    assert.equal(autoplayRuns({ ...idle, hovered: true }), false);
    assert.equal(autoplayRuns({ ...idle, focused: true }), false);
});

test('autoplayRuns: Verlassen mit der Maus hebt eine Pause durch den Nutzer nicht auf', () => {
    const paused = toggleAutoplay({ ...idle, hovered: true });
    assert.equal(autoplayRuns({ ...paused, hovered: false, focused: false }), false);
});

test('toggleAutoplay: Anhalten behält Maus und Fokus, Abspielen hebt beide auf', () => {
    assert.deepEqual(toggleAutoplay({ ...idle, focused: true }), { userPaused: true, hovered: false, focused: true });
    assert.deepEqual(toggleAutoplay({ userPaused: true, hovered: true, focused: true }), idle);
});

import test from 'node:test';
import assert from 'node:assert/strict';
import { autoplayRuns, slideAnnouncement, toggleAutoplay } from '../src/lib/carousel.js';
import { carousel } from '../src/components/carousel/carousel.js';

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

test('slideAnnouncement füllt die Vorlage „Folie :current von :total“', () => {
    assert.equal(slideAnnouncement('Folie :current von :total', 2, 8), 'Folie 3 von 8');
    assert.equal(slideAnnouncement('Folie :current von :total', 0, 0), '');
});

/** Carousel mit nachgebauter Spur: drei Folien je 100 breit, sichtbar 100 */
function mountCarousel(options) {
    const slides = [0, 100, 200].map((offsetLeft) => ({ offsetLeft }));
    const track = { scrollLeft: 0, clientWidth: 100, scrollWidth: 300, children: slides, scrollTo({ left }) { this.scrollLeft = left; } };
    globalThis.getComputedStyle = () => ({ scrollPaddingLeft: '0' });
    globalThis.window = { matchMedia: () => ({ matches: false }), addEventListener() {}, removeEventListener() {}, dispatchEvent() {} };
    const instance = Object.assign(carousel({ slideOf: 'Folie :current von :total', ...options }), { $refs: { track }, $nextTick: () => {} });
    return { instance, track };
}

test('carousel sagt die Position erst nach eigener Bedienung an, nicht beim Laden', () => {
    const { instance, track } = mountCarousel();
    instance.update();
    assert.equal(instance.announcement, '', 'beim Laden still');
    instance.next();
    track.scrollLeft = 100;
    instance.update();
    assert.equal(instance.announcement, 'Folie 2 von 3');
});

test('carousel bleibt beim laufenden Autoplay stumm', () => {
    const { instance, track } = mountCarousel({ autoplay: true });
    instance.autoplayActive = true;
    instance.interacted = true;
    track.scrollLeft = 100;
    instance.update();
    assert.equal(instance.announcement, '');
    instance.userPaused = true;
    instance.update();
    assert.equal(instance.announcement, 'Folie 2 von 3');
});

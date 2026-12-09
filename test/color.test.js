import test from 'node:test';
import assert from 'node:assert/strict';
import { formatColor, hsvToRgb, parseColor, rgbToHsl, rgbToHsv } from '../src/lib/color.js';

test('parseColor: hex in allen Längen', () => {
    assert.deepEqual(parseColor('#2563eb'), { r: 37, g: 99, b: 235, a: 1 });
    assert.deepEqual(parseColor('fff'), { r: 255, g: 255, b: 255, a: 1 });
    assert.deepEqual(parseColor('#00000080'), { r: 0, g: 0, b: 0, a: 0.5 });
});

test('parseColor: rgb, rgba und hsl', () => {
    assert.deepEqual(parseColor('rgb(37 99 235)'), { r: 37, g: 99, b: 235, a: 1 });
    assert.deepEqual(parseColor('rgba(37, 99, 235, 0.5)'), { r: 37, g: 99, b: 235, a: 0.5 });
    assert.deepEqual(parseColor('hsl(0 100% 50%)'), { r: 255, g: 0, b: 0, a: 1 });
});

test('parseColor: ungültig ergibt null', () => {
    assert.equal(parseColor(''), null);
    assert.equal(parseColor('blau'), null);
    assert.equal(parseColor('#12'), null);
    assert.equal(parseColor('rgb(1,2)'), null);
});

test('HSV und RGB rechnen hin und zurück', () => {
    const rgb = { r: 37, g: 99, b: 235 };
    const back = hsvToRgb(rgbToHsv(rgb));
    assert.ok(Math.abs(back.r - 37) <= 1 && Math.abs(back.g - 99) <= 1 && Math.abs(back.b - 235) <= 1);
    assert.deepEqual(hsvToRgb({ h: 120, s: 1, v: 1 }), { r: 0, g: 255, b: 0 });
});

test('rgbToHsl: Grau hat keine Sättigung', () => {
    assert.deepEqual(rgbToHsl({ r: 128, g: 128, b: 128 }).s, 0);
});

test('formatColor: alle Formate', () => {
    const c = { r: 37, g: 99, b: 235, a: 0.5 };
    assert.equal(formatColor(c, 'hex'), '#2563eb');
    assert.equal(formatColor(c, 'hexa'), '#2563eb80');
    assert.equal(formatColor(c, 'rgb'), 'rgb(37, 99, 235)');
    assert.equal(formatColor(c, 'rgba'), 'rgba(37, 99, 235, 0.5)');
    assert.equal(formatColor({ r: 255, g: 0, b: 0, a: 1 }, 'hsl'), 'hsl(0, 100%, 50%)');
    assert.equal(formatColor({ r: 255, g: 0, b: 0, a: 1 }, 'hsla'), 'hsla(0, 100%, 50%, 1)');
});
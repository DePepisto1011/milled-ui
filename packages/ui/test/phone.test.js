import test from 'node:test';
import assert from 'node:assert/strict';
import { countryList, flagEmoji, formatNational, splitE164, toE164 } from '../src/lib/phone.js';

test('toE164: nationale Schreibweise bekommt Vorwahl, führende Null entfällt', () => {
    assert.equal(toE164('0151 1234 5678', 'DE'), '+4915112345678');
    assert.equal(toE164('(030) 123456', 'DE'), '+4930123456');
});

test('toE164: internationale Schreibweise bleibt erhalten', () => {
    assert.equal(toE164('+43 664 1234567', 'DE'), '+436641234567');
    assert.equal(toE164('0043 664 1234567', 'DE'), '+436641234567');
});

test('toE164: leer, ohne Land und zu kurz', () => {
    assert.equal(toE164('', 'DE'), '');
    assert.equal(toE164('0151 123', ''), '0151 123');
    assert.equal(toE164('12', 'DE'), '12');
});

test('splitE164: längste Vorwahl gewinnt, Reihenfolge bei gleicher Vorwahl', () => {
    assert.deepEqual(splitE164('+4915112345678'), { country: 'DE', national: '15112345678' });
    assert.deepEqual(splitE164('+353861234567'), { country: 'IE', national: '861234567' });
    assert.equal(splitE164('+12025550123', ['CA', 'US']).country, 'CA');
    assert.equal(splitE164('015112345'), null);
});

test('countryList: Auswahl, Reihenfolge und unbekannte Codes', () => {
    assert.deepEqual(countryList(['at', 'de', 'xx']).map((c) => c.code).sort(), ['AT', 'DE']);
    const list = countryList(null, ['CH', 'AT']);
    assert.deepEqual(list.slice(0, 2).map((c) => c.code), ['CH', 'AT']);
    assert.ok(list.length > 30);
});

test('flagEmoji und formatNational', () => {
    assert.equal(flagEmoji('DE'), '🇩🇪');
    assert.equal(formatNational('15112345678'), '151 1234 5678');
    assert.equal(formatNational('123'), '123');
});

test('countryList: Ländernamen in der gewünschten Sprache', () => {
    assert.equal(countryList(['DE'], [], 'de')[0].name, 'Deutschland');
    assert.equal(countryList(['DE'], [], 'en')[0].name, 'Germany');
    assert.deepEqual(countryList(['AT', 'DE', 'GB'], [], 'en').map((c) => c.name), ['Austria', 'Germany', 'United Kingdom']);
});

/**
 * Milled – Telefonnummern für das Phone-Feld
 *
 * Was: Länderliste (Vorwahl + Flagge), Auswertung einer eingegebenen Nummer und Umwandlung in E.164
 *      (z. B. +4915112345678).
 * Warum: Ohne große Bibliothek (libphonenumber) reicht für die meisten Formulare: Länderwahl, Ziffern
 *        säubern, führende Null der nationalen Schreibweise entfernen und die Vorwahl voranstellen.
 *        Eine strenge Prüfung auf echte Nummern gehört auf den Server.
 */

/** Ländercode => [Name, Vorwahl]. Reihenfolge = alphabetisch nach Namen beim Anzeigen. */
export const COUNTRIES = {
    AT: ['Österreich', '43'], AU: ['Australien', '61'], BE: ['Belgien', '32'], BG: ['Bulgarien', '359'],
    BR: ['Brasilien', '55'], CA: ['Kanada', '1'], CH: ['Schweiz', '41'], CN: ['China', '86'],
    CZ: ['Tschechien', '420'], DE: ['Deutschland', '49'], DK: ['Dänemark', '45'], EE: ['Estland', '372'],
    ES: ['Spanien', '34'], FI: ['Finnland', '358'], FR: ['Frankreich', '33'], GB: ['Vereinigtes Königreich', '44'],
    GR: ['Griechenland', '30'], HR: ['Kroatien', '385'], HU: ['Ungarn', '36'], IE: ['Irland', '353'],
    IN: ['Indien', '91'], IS: ['Island', '354'], IT: ['Italien', '39'], JP: ['Japan', '81'],
    KR: ['Südkorea', '82'], LI: ['Liechtenstein', '423'], LT: ['Litauen', '370'], LU: ['Luxemburg', '352'],
    LV: ['Lettland', '371'], MX: ['Mexiko', '52'], NL: ['Niederlande', '31'], NO: ['Norwegen', '47'],
    NZ: ['Neuseeland', '64'], PL: ['Polen', '48'], PT: ['Portugal', '351'], RO: ['Rumänien', '40'],
    RS: ['Serbien', '381'], SE: ['Schweden', '46'], SI: ['Slowenien', '386'], SK: ['Slowakei', '421'],
    TR: ['Türkei', '90'], UA: ['Ukraine', '380'], US: ['USA', '1'], ZA: ['Südafrika', '27'],
};

/** Flagge als Emoji aus dem Ländercode (zwei "Regionalbuchstaben"). */
export function flagEmoji(code) {
    return String(code).toUpperCase().replace(/./g, (c) => String.fromCodePoint(127397 + c.charCodeAt(0)));
}

/**
 * Baut die Länderliste fürs Auswahlmenü.
 *
 * @param {string[]|null} only    nur diese Länder (null = alle bekannten)
 * @param {string[]} first        Länder, die oben stehen sollen (in dieser Reihenfolge)
 * @param {string} locale         Sprache der Ländernamen, z. B. de oder en (Namen vom Browser über Intl.DisplayNames;
 *                                 ohne Unterstützung bleiben die deutschen Namen aus COUNTRIES)
 * @returns {{code:string,name:string,dial:string,flag:string}[]}
 */
export function countryList(only = null, first = [], locale = 'de') {
    const known = Object.keys(COUNTRIES);
    const codes = (only && only.length ? only.map((c) => c.toUpperCase()).filter((c) => known.includes(c)) : known);
    let names = null;
    try {
        names = new Intl.DisplayNames([locale], { type: 'region' });
    } catch {
        names = null;
    }
    const name = (code) => names?.of(code) ?? COUNTRIES[code][0];
    const entry = (code) => ({ code, name: name(code), dial: COUNTRIES[code][1], flag: flagEmoji(code) });
    const top = first.map((c) => c.toUpperCase()).filter((c) => codes.includes(c));
    const rest = codes.filter((c) => !top.includes(c)).sort((a, b) => name(a).localeCompare(name(b), locale));
    return [...top, ...rest].map(entry);
}

/**
 * Wandelt die Eingabe in E.164 um.
 *
 * @param {string} input    was der Nutzer getippt hat (z. B. "0151 1234 5678" oder "+49 151 12345678")
 * @param {string} country  gewähltes Land (für die Vorwahl, wenn die Eingabe nicht mit + beginnt)
 * @returns {string}  "+4915112345678"; leer bei leerer Eingabe; unverändert bei unlesbarer Eingabe
 */
export function toE164(input, country) {
    const text = String(input ?? '').trim();
    const digits = text.replace(/\D/g, '');
    if (digits === '') {
        return '';
    }
    if (text.startsWith('+') || text.startsWith('00')) {
        const international = text.startsWith('00') ? digits.slice(2) : digits;
        return international.length >= 6 && international.length <= 15 ? `+${international}` : text;
    }
    const dial = COUNTRIES[country]?.[1];
    if (!dial) {
        return text;
    }
    // Nationale Schreibweise: führende Null (Verkehrsausscheidungsziffer) entfällt
    const national = digits.replace(/^0+/, '');
    const total = dial.length + national.length;
    return national !== '' && total >= 6 && total <= 15 ? `+${dial}${national}` : text;
}

/**
 * Zerlegt eine E.164-Nummer in Land und nationalen Teil (längste passende Vorwahl gewinnt).
 *
 * @param {string} e164     z. B. "+4915112345678"
 * @param {string[]} codes  mögliche Länder (Reihenfolge entscheidet bei gleicher Vorwahl, z. B. US/CA)
 * @returns {{country:string,national:string}|null}
 */
export function splitE164(e164, codes = Object.keys(COUNTRIES)) {
    const digits = String(e164 ?? '').replace(/\D/g, '');
    if (!String(e164 ?? '').startsWith('+') || digits === '') {
        return null;
    }
    let best = null;
    for (const code of codes) {
        const dial = COUNTRIES[code]?.[1];
        if (dial && digits.startsWith(dial) && (!best || dial.length > COUNTRIES[best][1].length)) {
            best = code;
        }
    }
    return best ? { country: best, national: digits.slice(COUNTRIES[best][1].length) } : null;
}

/** Gruppiert die Ziffern zur besseren Lesbarkeit: "15112345678" => "151 1234 5678". */
export function formatNational(digits) {
    const d = String(digits ?? '').replace(/\D/g, '');
    if (d.length <= 4) {
        return d;
    }
    const head = d.slice(0, 3);
    const rest = d.slice(3);
    return `${head} ${rest.replace(/(\d{4})(?=\d)/g, '$1 ')}`;
}

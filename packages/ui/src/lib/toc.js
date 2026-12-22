/**
 * Milled – reine Hilfsfunktionen für die Sprungnavigation (ohne Alpine und ohne DOM, daher leicht testbar)
 */

/**
 * Macht aus einer Überschrift eine Anker-Kennung: Kleinbuchstaben, Umlaute und ß aufgelöst, alles andere wird zu "-".
 * Ohne brauchbare Zeichen kommt "abschnitt" heraus.
 *
 * @param {string} text
 * @returns {string}
 */
export function slugify(text) {
    const slug = String(text)
        .toLowerCase()
        .replace(/ä/g, 'ae')
        .replace(/ö/g, 'oe')
        .replace(/ü/g, 'ue')
        .replace(/ß/g, 'ss')
        .normalize('NFKD')
        .replace(/[̀-ͯ]/g, '')
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '');

    return slug || 'abschnitt';
}

/**
 * Eine Kennung, die noch nicht vergeben ist (bei doppelten Überschriften wird -2, -3 … angehängt).
 *
 * @param {string} base
 * @param {Set<string>} taken Schon vergebene Kennungen; die neue wird eingetragen.
 * @returns {string}
 */
export function uniqueId(base, taken) {
    let id = base;
    let count = 2;
    while (taken.has(id)) {
        id = `${base}-${count}`;
        count += 1;
    }
    taken.add(id);

    return id;
}

/**
 * Welche Überschrift ist gerade "aktiv"? Die letzte, deren Oberkante schon über der Messlinie (offset) liegt.
 * Ist noch keine erreicht, gilt die erste; ist die Seite ganz unten angekommen, gilt die letzte
 * (sonst käme ein kurzer letzter Abschnitt nie an die Reihe).
 *
 * @param {number[]} tops Oberkanten der Überschriften im Sichtfenster, in Reihenfolge der Seite
 * @param {number} offset Abstand der Messlinie vom oberen Rand des Sichtfensters
 * @param {boolean} [atEnd] Die Seite ist bis zum Ende gescrollt
 * @returns {number} Index der aktiven Überschrift, -1 wenn es keine gibt
 */
export function activeIndex(tops, offset, atEnd = false) {
    if (tops.length === 0) {
        return -1;
    }
    if (atEnd) {
        return tops.length - 1;
    }
    let index = 0;
    tops.forEach((top, i) => {
        if (top <= offset) {
            index = i;
        }
    });

    return index;
}

/**
 * Ist ein Scroll-Bereich (Fenster oder Scroll-Container) bis zum Ende gescrollt? Erst nach dem ersten Scrollen (scrollTop > 0),
 * sonst gälte eine kurze Seite sofort als "am Ende". Toleranz 2 px für gerundete Werte.
 *
 * @param {{scrollTop: number, clientHeight: number, scrollHeight: number}} metrics
 * @returns {boolean}
 */
export function isScrolledToEnd({ scrollTop, clientHeight, scrollHeight }) {
    return scrollTop > 0 && clientHeight + scrollTop >= scrollHeight - 2;
}
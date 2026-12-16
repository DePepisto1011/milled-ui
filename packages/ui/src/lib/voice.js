/**
 * Milled – Spracheingabe (reine Hilfsfunktionen, ohne DOM)
 *
 * Die Aufnahme nutzt die Spracherkennung des Browsers (Web Speech API). Wo es sie nicht gibt, bleibt der Knopf verborgen.
 */

/**
 * Die Spracherkennung des Browsers oder null.
 *
 * @param {object} [win]
 * @returns {(new () => object) | null}
 */
export function speechRecognitionClass(win = globalThis) {
    return win?.SpeechRecognition ?? win?.webkitSpeechRecognition ?? null;
}

/**
 * Setzt den gesprochenen Text hinter den vorhandenen (mit einem Leerzeichen dazwischen, wenn nötig).
 *
 * @param {string} before  Text, der vor der Aufnahme im Feld stand
 * @param {string} spoken  erkannter Text
 * @returns {string}
 */
export function joinSpoken(before, spoken) {
    const said = String(spoken ?? '').trim();
    if (said === '') {
        return before;
    }
    return before === '' || /\s$/.test(before) ? before + said : `${before} ${said}`;
}

/**
 * Meldungsschlüssel (siehe i18n) zu einem Fehlercode der Spracherkennung; null = kein Fehler, den man zeigen müsste.
 *
 * @param {string} code
 * @returns {string | null}
 */
export function voiceErrorKey(code) {
    if (code === 'not-allowed' || code === 'service-not-allowed') {
        return 'voice.denied';
    }
    if (code === 'no-speech' || code === 'aborted') {
        return null;
    }
    return 'voice.error';
}

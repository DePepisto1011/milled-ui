/**
 * Milled – Merken im Browser (localStorage), ohne Fehler wenn der Speicher gesperrt oder voll ist
 * (z. B. privates Fenster, blockierte Cookies).
 */

/**
 * Liest einen Wert; null, wenn nichts gespeichert oder der Speicher nicht erreichbar ist.
 *
 * @param {string} key
 * @returns {string | null}
 */
export function readStored(key) {
    try {
        return globalThis.localStorage?.getItem(key) ?? null;
    } catch {
        return null;
    }
}

/**
 * Schreibt einen Wert; gibt false zurück, wenn der Speicher nicht erreichbar ist.
 *
 * @param {string} key
 * @param {string} value
 * @returns {boolean}
 */
export function writeStored(key, value) {
    try {
        globalThis.localStorage.setItem(key, value);
        return true;
    } catch {
        return false;
    }
}

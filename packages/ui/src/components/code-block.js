/**
 * Milled - code block (Alpine-Komponente)
 */
import { t } from '../lib/i18n.js';

/**
 * Text in die Zwischenablage legen: erst navigator.clipboard (nur auf sicheren Seiten), sonst ein unsichtbares Textfeld.
 *
 * @param {string} text
 * @param {{clipboard?: {writeText: (text: string) => Promise<void>}, document?: Document}} [env]
 * @returns {Promise<boolean>} false, wenn auch der Rückfall nichts kopiert hat (Befund C5-71)
 */
export async function copyText(text, { clipboard = globalThis.navigator?.clipboard, document: doc = globalThis.document } = {}) {
    try {
        await clipboard.writeText(text);
        return true;
    } catch {
        if (!doc?.body) {
            return false;
        }
        const area = doc.createElement('textarea');
        area.value = text;
        area.setAttribute('readonly', '');
        area.style.cssText = 'position:fixed;top:-1000px;opacity:0';
        doc.body.appendChild(area);
        area.select();
        let done = false;
        try {
            done = doc.execCommand('copy') === true;
        } catch {
            done = false;
        }
        area.remove();
        return done;
    }
}

/**
 * Milled - Code-Block: Kopieren-Funktion
 *
 * Was: Kopiert den Text aus dem Code-Element in die Zwischenablage und zeigt kurz ein Häkchen.
 *      Klappt es nicht, bleibt das Häkchen aus und die Live-Region sagt „Kopieren nicht möglich“.
 * Warum: navigator.clipboard funktioniert nur auf sicheren Seiten (https oder localhost).
 *        Als Rückfall wird ein unsichtbares Textfeld verwendet, damit es auch sonst klappt.
 */
export function copy({ wrap = false } = {}) {
    return {
        copied: false,
        // Meldung bei einem Fehler (Live-Region)
        message: '',
        // Umbruch langer Zeilen (Knopf in den Aktionen schaltet um)
        wrapped: wrap,
        timer: null,
        async copy() {
            // Der reine Code steht in einem template (ohne Zeilennummern und Diff-Markierungen)
            const text = this.$refs.source?.content?.textContent ?? this.$refs.code?.textContent ?? '';
            const done = await copyText(text);
            clearTimeout(this.timer);
            this.copied = done;
            this.message = done ? '' : t('code.copy_failed');
            this.timer = setTimeout(() => {
                this.copied = false;
                this.message = '';
            }, 1600);
        },
        destroy() {
            clearTimeout(this.timer);
        },
    };
}

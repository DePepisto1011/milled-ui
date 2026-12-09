/**
 * Milled – Code-Block: Kopieren-Funktion
 *
 * Was: Kopiert den Text aus dem Code-Element in die Zwischenablage und zeigt kurz ein Häkchen.
 * Warum: navigator.clipboard funktioniert nur auf sicheren Seiten (https oder localhost).
 *        Als Rückfall wird ein unsichtbares Textfeld verwendet, damit es auch sonst klappt.
 */
export function copy() {
    return {
        copied: false,
        timer: null,
        async copy() {
            const text = this.$refs.code?.textContent ?? '';
            try {
                await navigator.clipboard.writeText(text);
            } catch {
                const area = document.createElement('textarea');
                area.value = text;
                area.setAttribute('readonly', '');
                area.style.cssText = 'position:fixed;top:-1000px;opacity:0';
                document.body.appendChild(area);
                area.select();
                document.execCommand('copy');
                area.remove();
            }
            this.copied = true;
            clearTimeout(this.timer);
            this.timer = setTimeout(() => (this.copied = false), 1600);
        },
    };
}

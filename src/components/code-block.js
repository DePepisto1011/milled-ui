/**
 * Milled – code block (Alpine-Komponente)
 */
/**
 * Milled – Code-Block: Kopieren-Funktion
 *
 * Was: Kopiert den Text aus dem Code-Element in die Zwischenablage und zeigt kurz ein Häkchen.
 * Warum: navigator.clipboard funktioniert nur auf sicheren Seiten (https oder localhost).
 *        Als Rückfall wird ein unsichtbares Textfeld verwendet, damit es auch sonst klappt.
 */
export function copy({ wrap = false } = {}) {
    return {
        copied: false,
        // Umbruch langer Zeilen (Knopf in den Aktionen schaltet um)
        wrapped: wrap,
        timer: null,
        async copy() {
            // Der reine Code steht in einem template (ohne Zeilennummern und Diff-Markierungen)
            const text = this.$refs.source?.content?.textContent ?? this.$refs.code?.textContent ?? '';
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

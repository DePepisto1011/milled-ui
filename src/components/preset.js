/**
 * Milled – Preset-Baukasten (Alpine-Komponente "milledPresetBuilder")
 *
 * Was: Hält die Auswahl (Grundton, Akzent, Radius, Dichte, Schriften), wendet sie live auf einen Vorschau-Bereich an,
 *      lädt die Schriften und schreibt den Code in die Adresse (?preset=…), damit man die Einstellung teilen kann.
 */
import { PRESET_KEYS, PRESET_OPTIONS, decodePreset, encodePreset, presetCss, presetFontUrl } from '../lib/preset.js';

export function presetBuilder({ code = '', scope = '[data-milled-preset-preview]' } = {}) {
    return {
        options: PRESET_OPTIONS,
        preset: decodePreset(code),
        copied: '',
        init() {
            this.apply();
            this.$watch('preset', () => this.apply(), { deep: true });
        },
        code() {
            return encodePreset(this.preset);
        },
        css() {
            return presetCss(this.preset, ':root');
        },
        blade() {
            return `<x-milled::preset code="${this.code()}" />`;
        },
        shareUrl() {
            const url = new URL(window.location.href);
            url.searchParams.set('preset', this.code());
            return url.toString();
        },
        // Vorschau-Stil und Schriften setzen, Adresse aktualisieren
        apply() {
            let style = document.getElementById('milled-preset-live');
            if (!style) {
                style = document.createElement('style');
                style.id = 'milled-preset-live';
                document.head.appendChild(style);
            }
            style.textContent = presetCss(this.preset, scope);

            const fontUrl = presetFontUrl(this.preset);
            if (fontUrl && !document.querySelector(`link[href="${fontUrl}"]`)) {
                const link = document.createElement('link');
                link.rel = 'stylesheet';
                link.href = fontUrl;
                document.head.appendChild(link);
            }

            const url = new URL(window.location.href);
            url.searchParams.set('preset', this.code());
            window.history.replaceState(window.history.state, '', url);
        },
        // Zufälliges Preset (wie "Shuffle" bei shadcn/create)
        shuffle() {
            const next = {};
            for (const key of PRESET_KEYS) {
                const list = this.options[key];
                next[key] = list[Math.floor(Math.random() * list.length)].id;
            }
            this.preset = next;
        },
        reset() {
            this.preset = decodePreset('');
        },
        async copyText(text, what) {
            try {
                await navigator.clipboard.writeText(text);
            } catch {
                const area = document.createElement('textarea');
                area.value = text;
                document.body.appendChild(area);
                area.select();
                document.execCommand('copy');
                area.remove();
            }
            this.copied = what;
            setTimeout(() => (this.copied = ''), 1500);
        },
    };
}

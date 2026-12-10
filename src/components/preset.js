/**
 * Milled – Preset-Baukasten (Alpine-Komponente "milledPresetBuilder")
 *
 * Was: Hält die Auswahl (Grundton, Akzent, Radius, Dichte, Schriften), wendet sie live auf einen Vorschau-Bereich an,
 *      lädt die Schriften und schreibt den Code in die Adresse (?preset=…), damit man die Einstellung teilen kann.
 */
import {
    CUSTOM_ACCENT, PRESET_KEYS, PRESET_OPTIONS, accentContrastReport, decodePreset, encodePreset, matchStyle, normalizeHex,
    presetCss, presetFontUrl, presetFromInput, presetFromJson, presetStyles, presetToJson,
} from '../lib/preset.js';

export function presetBuilder({ code = '', scope = '[data-milled-preset-preview]' } = {}) {
    return {
        options: PRESET_OPTIONS,
        preset: decodePreset(code),
        copied: '',
        // Eingabe der eigenen Akzentfarbe (Hex); wird erst übernommen, wenn sie gültig ist
        customInput: decodePreset(code).customAccent ?? '#b45309',
        init() {
            // Schriften der Auswahllisten laden, damit jede Option in ihrer eigenen Schrift erscheint
            this.loadAllFonts('font');
            this.loadAllFonts('heading');
            this.apply();
            // Taste R würfelt ein neues Preset (wie bei shadcn/create), nicht während einer Eingabe
            window.addEventListener('keydown', (event) => {
                const typing = /^(INPUT|TEXTAREA|SELECT)$/.test(event.target.tagName) || event.target.isContentEditable;
                if (!typing && !event.ctrlKey && !event.metaKey && !event.altKey && event.key.toLowerCase() === 'r') {
                    this.shuffle();
                }
            });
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
            // "Eigene Farbe" gewählt, aber noch keine Farbe gesetzt: die zuletzt eingegebene übernehmen
            if (this.preset.accent === CUSTOM_ACCENT && !this.preset.customAccent) {
                this.setCustom(normalizeHex(this.customInput) ?? '#b45309');
                return;
            }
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
        // Alle Schriften einer Liste laden, damit jede Option in ihrer eigenen Schrift erscheint
        loadAllFonts(key) {
            const families = this.options[key].map((o) => o.bunny).filter(Boolean);
            const url = `https://fonts.bunny.net/css?family=${[...new Set(families)].join('|')}&display=swap`;
            if (!document.querySelector(`link[href="${url}"]`)) {
                const link = document.createElement('link');
                link.rel = 'stylesheet';
                link.href = url;
                document.head.appendChild(link);
            }
        },
        // Eigene Akzentfarbe wählen (aus Farbfeld oder Hex-Eingabe)
        setCustom(value) {
            this.customInput = value;
            const hex = normalizeHex(value);
            if (hex) {
                this.preset = { ...this.preset, accent: CUSTOM_ACCENT, customAccent: hex };
            }
        },
        isCustom() {
            return this.preset.accent === CUSTOM_ACCENT;
        },
        customValid() {
            return normalizeHex(this.customInput) !== null;
        },
        // Kontrastprüfung der eigenen Farbe gegen den gewählten Grundton
        report() {
            return this.isCustom() ? accentContrastReport(this.preset.customAccent, this.preset.base) : [];
        },
        reportOk() {
            return this.report().every((r) => r.ok);
        },
        // ----- Styles (fertige Presets) -----
        styles: presetStyles(),
        currentStyle() {
            return this.styles.find((s) => s.id === matchStyle(this.preset)) ?? null;
        },
        applyStyle(id) {
            const style = this.styles.find((s) => s.id === id);
            if (style) {
                this.preset = { ...style.preset };
                this.notice = `Style ${style.label} geladen.`;
            }
        },

        // ----- Code laden (Code oder geteilter Link) -----
        notice: '',
        codeInput: '',
        codeError: '',
        loadCode() {
            const preset = presetFromInput(this.codeInput);
            if (!preset) {
                this.codeError = 'Kein gültiger Preset-Code. Erwartet wird z. B. m1003100 oder ein geteilter Link.';
                return false;
            }
            this.preset = preset;
            this.codeError = '';
            this.codeInput = '';
            this.notice = 'Preset geladen.';
            return true;
        },

        // ----- JSON exportieren und importieren -----
        presetName: '',
        importText: '',
        importError: '',
        json() {
            return presetToJson(this.preset, this.presetName || this.currentStyle()?.label || '');
        },
        downloadJson() {
            const blob = new Blob([this.json()], { type: 'application/json' });
            const link = document.createElement('a');
            link.href = URL.createObjectURL(blob);
            link.download = `milled-preset-${this.code()}.json`;
            link.click();
            setTimeout(() => URL.revokeObjectURL(link.href), 1000);
        },
        importJson(text = this.importText) {
            try {
                const { preset, name } = presetFromJson(text);
                this.preset = preset;
                this.presetName = name;
                this.importError = '';
                this.importText = '';
                this.notice = name ? `Preset ${name} importiert.` : 'Preset importiert.';
                return true;
            } catch (error) {
                this.importError = error.message;
                return false;
            }
        },
        async importFile(event) {
            const file = event.target.files?.[0];
            if (file) {
                this.importText = await file.text();
                event.target.value = '';
                return this.importJson();
            }
            return false;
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

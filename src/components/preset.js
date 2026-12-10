/**
 * Milled – Preset-Baukasten (Alpine-Komponente "milledPresetBuilder")
 *
 * Was: Hält die Auswahl (Grundton, Akzent, Radius, Dichte, Schriften), wendet sie live auf einen Vorschau-Bereich an,
 *      lädt die Schriften und schreibt den Code in die Adresse (?preset=…), damit man die Einstellung teilen kann.
 */
import { CUSTOM_ACCENT, PRESET_KEYS, PRESET_OPTIONS, accentContrastReport, decodePreset, encodePreset, normalizeHex, presetCss, presetFontUrl } from '../lib/preset.js';

export function presetBuilder({ code = '', scope = '[data-milled-preset-preview]' } = {}) {
    return {
        options: PRESET_OPTIONS,
        preset: decodePreset(code),
        copied: '',
        // Eingabe der eigenen Akzentfarbe (Hex); wird erst übernommen, wenn sie gültig ist
        customInput: decodePreset(code).customAccent ?? '#b45309',
        // Geöffnete Auswahlliste (z. B. 'accent') und markierte Zeile darin
        picker: null,
        active: 0,
        init() {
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
        /** Liste der Optionen einer Einstellung; beim Akzent kommt "Eigene Farbe" dazu. */
        list(key) {
            const items = this.options[key];
            return key === 'accent' ? [...items, { id: CUSTOM_ACCENT, label: 'Eigene Farbe' }] : items;
        },
        /** Beschriftung des aktuellen Werts, z. B. "Stein (warm)" oder "#b45309". */
        current(key) {
            if (key === 'accent' && this.isCustom()) {
                return this.preset.customAccent;
            }
            return this.options[key].find((o) => o.id === this.preset[key])?.label ?? '';
        },
        openPicker(key) {
            if (this.picker === key) {
                this.closePicker();
                return;
            }
            this.picker = key;
            this.active = Math.max(0, this.list(key).findIndex((o) => o.id === this.preset[key]));
            if (key === 'font' || key === 'heading') {
                this.loadAllFonts(key);
            }
            this.$nextTick(() => this.$refs[`list-${key}`]?.focus());
        },
        closePicker(focusTrigger = true) {
            const key = this.picker;
            this.picker = null;
            if (focusTrigger && key) {
                this.$nextTick(() => this.$refs[`trigger-${key}`]?.focus());
            }
        },
        choose(key, id) {
            if (key === 'accent' && id === CUSTOM_ACCENT) {
                this.setCustom(this.customInput);
                this.closePicker(false);
                this.$nextTick(() => document.getElementById('preset-custom')?.focus());
                return;
            }
            this.preset = { ...this.preset, [key]: id };
            this.closePicker();
        },
        // Pfeiltasten, Home/Ende, Enter/Leertaste, Esc in der offenen Liste
        onPickerKey(event, key) {
            const items = this.list(key);
            const moves = { ArrowDown: 1, ArrowUp: -1 };
            if (event.key in moves) {
                event.preventDefault();
                this.active = (this.active + moves[event.key] + items.length) % items.length;
            } else if (event.key === 'Home' || event.key === 'End') {
                event.preventDefault();
                this.active = event.key === 'Home' ? 0 : items.length - 1;
            } else if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                this.choose(key, items[this.active].id);
            } else if (event.key === 'Escape' || event.key === 'Tab') {
                if (event.key === 'Escape') {
                    event.preventDefault();
                }
                this.closePicker(event.key === 'Escape');
            }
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

/**
 * Milled – preset (Alpine-Komponente)
 */
import { CUSTOM_ACCENT, CUSTOM_PRIMARY, PRESET_ALL_KEYS, PRESET_OPTIONS, primaryContrastReport, decodePreset, encodePreset, matchStyle, normalizeHex, presetCss, presetFontUrl, presetFromInput, presetFromJson, presetStyles, presetToJson } from '../lib/preset.js';
import { t } from '../lib/i18n.js';

export function presetBuilder({ code = '', scope = '[data-milled-preset-preview]' } = {}) {
    return {
        options: PRESET_OPTIONS,
        preset: decodePreset(code),
        // Icon-Set beim Laden der Seite (ein Wechsel lädt die Seite neu, siehe init)
        iconSet: null,
        copied: '',
        // Eingabe der eigenen Primärfarbe (Hex); wird erst übernommen, wenn sie gültig ist
        customInput: decodePreset(code).customPrimary ?? '#b45309',
        // Dasselbe für die Akzentfarbe
        customAccentInput: decodePreset(code).customAccent ?? '#f5c400',
        // keydown-Handler der Tastenkürzel (für destroy)
        shortcutHandler: null,
        init() {
            // Schriften der Auswahllisten laden, damit jede Option in ihrer eigenen Schrift erscheint
            this.loadAllFonts('font');
            this.loadAllFonts('heading');
            this.apply();
            this.history = [this.code()];
            // Handler merken: destroy() meldet ihn ab, sonst feuern die Kürzel nach wire:navigate oder erneutem Mounten mehrfach (Befund C2-85)
            this.shortcutHandler = (event) => this.onShortcut(event);
            window.addEventListener('keydown', this.shortcutHandler);
            this.iconSet = this.preset.icons;
            this.$watch('preset', () => {
                this.apply();
                this.remember();
                // Icons rendert der Server (<milled:icon>): bei einem anderen Icon-Set die Seite mit dem neuen Code neu laden
                if (this.preset.icons !== this.iconSet) {
                    this.iconSet = this.preset.icons;
                    window.location.assign(this.shareUrl());
                }
            }, { deep: true });
        },

        destroy() {
            if (this.shortcutHandler) {
                window.removeEventListener('keydown', this.shortcutHandler);
                this.shortcutHandler = null;
            }
        },

        // ----- Tastenkürzel (wie bei shadcn/create), nicht während einer Eingabe -----
        // R Zufall · Umschalt+R Zurücksetzen · O Preset öffnen · D Hell/Dunkel · Strg+Z / Strg+Umschalt+Z
        onShortcut(event) {
            const typing = /^(INPUT|TEXTAREA|SELECT)$/.test(event.target.tagName) || event.target.isContentEditable;
            if (typing || event.altKey || event.defaultPrevented) {
                return;
            }
            const key = event.key.toLowerCase();
            const mod = event.ctrlKey || event.metaKey;
            const actions = mod
                ? { z: () => (event.shiftKey ? this.redo() : this.undo()), y: () => this.redo() }
                : { r: () => (event.shiftKey ? this.reset() : this.shuffle()), o: () => this.openPreset(), d: () => this.toggleDark() };
            if (actions[key]) {
                event.preventDefault();
                actions[key]();
            }
        },

        // ----- Verlauf: Rückgängig und Wiederholen -----
        history: [],
        historyIndex: 0,
        remember() {
            const code = this.code();
            if (code === this.history[this.historyIndex]) {
                return;
            }
            this.history = [...this.history.slice(0, this.historyIndex + 1), code].slice(-100);
            this.historyIndex = this.history.length - 1;
        },
        canUndo() {
            return this.historyIndex > 0;
        },
        canRedo() {
            return this.historyIndex < this.history.length - 1;
        },
        undo() {
            if (this.canUndo()) {
                this.historyIndex--;
                this.preset = decodePreset(this.history[this.historyIndex]);
            }
        },
        redo() {
            if (this.canRedo()) {
                this.historyIndex++;
                this.preset = decodePreset(this.history[this.historyIndex]);
            }
        },

        // ----- Hell/Dunkel: schaltet die Darstellung der ganzen Seite um (die Vorschau folgt ihr) -----
        // Nutzt die App eine eigene Speicherung (window.milledSetAppearance), wird die Wahl dort gemerkt.
        toggleDark() {
            const dark = !document.documentElement.classList.contains('dark');
            // Wie der Umschalter der App: zum Gegenteil, bei Gleichstand mit dem System zurück auf "System"
            if (typeof window.milledToggleAppearance === 'function') {
                window.milledToggleAppearance();
            } else if (typeof window.milledSetAppearance === 'function') {
                window.milledSetAppearance(dark ? 'dark' : 'light');
            } else {
                document.documentElement.classList.toggle('dark', dark);
            }
        },

        // Dialog "Preset öffnen" (Code, Link oder JSON)
        openPreset() {
            this.codeError = '';
            this.importError = '';
            window.dispatchEvent(new CustomEvent('milled-modal-open', { detail: 'preset-open' }));
        },
        code() {
            return encodePreset(this.preset);
        },
        css() {
            return presetCss(this.preset, ':root');
        },
        // Gekürzter Code für die schmale Leiste (z. B. "m10z31…e750"); kopiert wird immer der volle Code
        shortCode() {
            const code = this.code();
            return code.length > 14 ? `${code.slice(0, 7)}…${code.slice(-5)}` : code;
        },
        blade() {
            return `<milled:preset code="${this.code()}" />`;
        },
        shareUrl() {
            const url = new URL(window.location.href);
            url.searchParams.set('preset', this.code());
            return url.toString();
        },
        // Vorschau-Stil und Schriften setzen, Adresse aktualisieren
        apply() {
            // "Eigene Farbe" gewählt, aber noch keine Farbe gesetzt: die zuletzt eingegebene übernehmen
            if (this.preset.primary === CUSTOM_PRIMARY && !this.preset.customPrimary) {
                this.setCustom(normalizeHex(this.customInput) ?? '#b45309');
                return;
            }
            if (this.preset.accent === CUSTOM_ACCENT && !this.preset.customAccent) {
                this.setCustomAccent(normalizeHex(this.customAccentInput) ?? '#f5c400');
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
        // Eigene Primärfarbe wählen (aus Farbfeld oder Hex-Eingabe)
        setCustom(value) {
            this.customInput = value;
            const hex = normalizeHex(value);
            if (hex) {
                this.preset = { ...this.preset, primary: CUSTOM_PRIMARY, customPrimary: hex };
            }
        },
        isCustom() {
            return this.preset.primary === CUSTOM_PRIMARY;
        },
        // Eigene Akzentfarbe (wie die Primärfarbe: Farbfeld oder Hex-Eingabe, mit Kontrastprüfung)
        setCustomAccent(value) {
            this.customAccentInput = value;
            const hex = normalizeHex(value);
            if (hex) {
                this.preset = { ...this.preset, accent: CUSTOM_ACCENT, customAccent: hex };
            }
        },
        isCustomAccent() {
            return this.preset.accent === CUSTOM_ACCENT;
        },
        customAccentValid() {
            return normalizeHex(this.customAccentInput) !== null;
        },
        accentReport() {
            return this.isCustomAccent() ? primaryContrastReport(this.preset.customAccent, this.preset.base, 'accent') : [];
        },
        accentReportOk() {
            return this.accentReport().every((r) => r.ok);
        },
        customValid() {
            return normalizeHex(this.customInput) !== null;
        },
        // Kontrastprüfung der eigenen Farbe gegen den gewählten Grundton
        report() {
            return this.isCustom() ? primaryContrastReport(this.preset.customPrimary, this.preset.base) : [];
        },
        reportOk() {
            return this.report().every((r) => r.ok);
        },
        // ----- Styles (fertige Presets) -----
        styles: presetStyles(),
        currentStyle() {
            return this.styles.find((s) => s.id === matchStyle(this.preset)) ?? null;
        },
        // Für die Style-Auswahl (x-model): Id des passenden Styles oder "eigen"; eine Wahl lädt den Style
        get styleId() {
            return matchStyle(this.preset) ?? 'eigen';
        },
        set styleId(id) {
            if (id !== 'eigen' && id !== matchStyle(this.preset)) {
                this.applyStyle(id);
            }
        },
        applyStyle(id) {
            const style = this.styles.find((s) => s.id === id);
            if (style) {
                this.preset = { ...style.preset };
                this.notice = t('preset.style_loaded', { name: style.label });
            }
        },

        // ----- Code laden (Code oder geteilter Link) -----
        notice: '',
        codeInput: '',
        codeError: '',
        loadCode() {
            const preset = presetFromInput(this.codeInput);
            if (!preset) {
                this.codeError = t('preset.code');
                return false;
            }
            this.preset = preset;
            this.codeError = '';
            this.codeInput = '';
            this.notice = t('preset.loaded');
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
                this.notice = name ? t('preset.imported_named', { name }) : t('preset.imported');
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
            for (const key of PRESET_ALL_KEYS) {
                const list = this.options[key];
                // Die Akzentfarbe bleibt beim Zufall wie die Primärfarbe (sie wird nur bewusst gesetzt)
                next[key] = key === 'accent' ? 'primary' : list[Math.floor(Math.random() * list.length)].id;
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

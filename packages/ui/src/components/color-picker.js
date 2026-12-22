/**
 * Milled – color picker (Alpine-Komponente)
 */
import { COLOR_FORMATS, formatColor, formatHasAlpha, formatPlaceholder, hsvToRgb, parseColor, rgbToHsv, sliderKey } from '../lib/color.js';
import { boundValue } from '../lib/forms.js';
import { bindHidden, publish } from '../lib/publish.js';

/**
 * Color Picker: Farbfläche (Sättigung/Helligkeit), Farbton- und Transparenz-Regler, Farbfelder, Eingabe.
 * Intern HSV; ausgegeben wird im Format hex | hexa | rgb | rgba | hsl | hsla.
 */
export function colorPicker({ value = '', format = 'hex' } = {}) {
    const fmt = COLOR_FORMATS.includes(format) ? format : 'hex';
    const initial = parseColor(value);
    const hsv = initial ? rgbToHsv(initial) : { h: 0, s: 0, v: 0 };
    return {
        format: fmt,
        open: false,
        h: hsv.h,
        s: hsv.s,
        v: hsv.v,
        a: initial ? initial.a : 1,
        has: !!initial,
        text: initial ? formatColor(initial, fmt) : '',
        copied: false,
        // wire:model sitzt am versteckten Feld: Startwert und Livewire-Updates von dort übernehmen (Audit A-09)
        init() {
            const read = () => {
                const value = boundValue(this.$refs.hidden);
                // Eigener, schon gemeldeter Wert: nichts tun (sonst springt eine laufende Eingabe)
                const typed = parseColor(this.text);
                if (value === this.output() || (typed && formatColor(typed, this.format) === value)) {
                    return;
                }
                this.apply(value);
            };
            this.stopHidden = bindHidden(this.$root, this.$refs.hidden, () => {
                read();
                this.$nextTick(read);
            });
        },
        destroy() {
            this.stopHidden?.();
        },
        // Wert von außen übernehmen, ohne ihn erneut zu melden
        apply(value) {
            const parsed = parseColor(value);
            if (!parsed) {
                Object.assign(this, { has: false, text: '', h: 0, s: 0, v: 0, a: 1 });
                return;
            }
            Object.assign(this, rgbToHsv(parsed), { a: parsed.a, has: true });
            this.text = this.output();
        },
        rgb() {
            return hsvToRgb({ h: this.h, s: this.s, v: this.v });
        },
        // Aktuelle Farbe als Text im gewählten Format
        output() {
            return this.has ? formatColor({ ...this.rgb(), a: this.a }, this.format) : '';
        },
        // Reine Farbe ohne Transparenz für den Hintergrund der Flächen
        css() {
            const c = this.rgb();
            return `rgb(${c.r} ${c.g} ${c.b} / ${this.a})`;
        },
        hueColor() {
            const c = hsvToRgb({ h: this.h, s: 1, v: 1 });
            return `rgb(${c.r} ${c.g} ${c.b})`;
        },
        opaque() {
            const c = this.rgb();
            return `rgb(${c.r} ${c.g} ${c.b})`;
        },
        publishValue() {
            this.has = true;
            this.text = this.output();
            publish(this.$refs.hidden, this.text);
        },
        // Eingabe per Tipp: gültige Farbe übernehmen, sonst beim Verlassen zurücksetzen
        fromText() {
            const parsed = parseColor(this.text);
            if (this.text.trim() === '') {
                this.clear();
                return;
            }
            if (parsed) {
                Object.assign(this, rgbToHsv(parsed), { a: parsed.a });
                this.has = true;
                publish(this.$refs.hidden, formatColor(parsed, this.format));
            }
        },
        normalize() {
            this.text = this.output();
        },
        setSwatch(color) {
            const parsed = parseColor(color);
            if (parsed) {
                Object.assign(this, rgbToHsv(parsed), { a: parsed.a });
                this.publishValue();
            }
        },
        // Ziehen auf der Farbfläche (Maus/Touch/Stift)
        dragArea(event) {
            const el = event.currentTarget;
            const move = (e) => {
                const r = el.getBoundingClientRect();
                this.s = Math.min(1, Math.max(0, (e.clientX - r.left) / r.width));
                this.v = 1 - Math.min(1, Math.max(0, (e.clientY - r.top) / r.height));
                this.publishValue();
            };
            this.track(event, move);
        },
        dragSlider(event, channel) {
            const el = event.currentTarget;
            const move = (e) => {
                const r = el.getBoundingClientRect();
                const t = Math.min(1, Math.max(0, (e.clientX - r.left) / r.width));
                if (channel === 'alpha') {
                    this.a = Math.round(t * 100) / 100;
                } else {
                    this.h = t * 360;
                }
                this.publishValue();
            };
            this.track(event, move);
        },
        track(event, move) {
            event.preventDefault();
            move(event);
            const stop = () => {
                window.removeEventListener('pointermove', move);
                window.removeEventListener('pointerup', stop);
            };
            window.addEventListener('pointermove', move);
            window.addEventListener('pointerup', stop);
        },
        // Öffnen und Schließen; beim Öffnen liegt der Fokus auf der Farbfläche (Audit C2-53)
        toggle() {
            this.open = !this.open;
            if (this.open) {
                this.$nextTick(() => this.$refs.area?.focus());
            }
        },
        // Tasten auf Fläche und Reglern (Audit C2-49): Pfeile, Shift/Bild auf/ab = großer Schritt, Pos1/Ende = Rand
        keyArea(event) {
            // Auf der Fläche: links/rechts und Pos1/Ende = Sättigung, hoch/runter und Bild auf/ab = Helligkeit
            const channel = ['ArrowUp', 'ArrowDown', 'PageUp', 'PageDown'].includes(event.key) ? 'v' : 's';
            const next = sliderKey(event, { value: this[channel], min: 0, max: 1, step: 0.02, page: 0.1 });
            if (next === null) {
                return;
            }
            event.preventDefault();
            this[channel] = next;
            this.publishValue();
        },
        keySlider(event, channel) {
            const next =
                channel === 'alpha'
                    ? sliderKey(event, { value: this.a, min: 0, max: 1, step: 0.01, page: 0.1 })
                    : sliderKey(event, { value: this.h, min: 0, max: 360, step: 1, page: 10 });
            if (next === null) {
                return;
            }
            event.preventDefault();
            this[channel === 'alpha' ? 'a' : 'h'] = channel === 'alpha' ? Math.round(next * 100) / 100 : next;
            this.publishValue();
        },
        supportsDropper() {
            return typeof window.EyeDropper === 'function';
        },
        async pickFromScreen() {
            try {
                const result = await new window.EyeDropper().open();
                this.setSwatch(result.sRGBHex);
            } catch {
                // Abgebrochen: nichts tun
            }
        },
        async copy() {
            try {
                await navigator.clipboard.writeText(this.output());
                this.copied = true;
                setTimeout(() => (this.copied = false), 1500);
            } catch {
                // Zwischenablage nicht verfügbar
            }
        },
        clear() {
            this.has = false;
            this.text = '';
            this.h = 0;
            this.s = 0;
            this.v = 0;
            this.a = 1;
            publish(this.$refs.hidden, '');
        },
        placeholder: formatPlaceholder(fmt),
        hasAlpha: formatHasAlpha(fmt),
    };
}

/**
 * Milled – Alpine-Komponenten für Toggle, Carousel, Phone und Color Picker
 *
 * Was: Verhalten dieser vier Komponenten. Rechenlogik steckt getestet in lib/color.js und lib/phone.js.
 * Warum: Jeder Wert landet in einem versteckten Feld (publish), damit Formulare und Livewire (wire:model) ihn lesen.
 */
import { COLOR_FORMATS, formatColor, formatHasAlpha, formatPlaceholder, hsvToRgb, parseColor, rgbToHsv } from '../lib/color.js';
import { countryList, formatNational, splitE164, toE164 } from '../lib/phone.js';
import { publish } from '../lib/publish.js';

/** Toggle: knopfförmiger Schalter (aria-pressed). Der Zustand steht in einer versteckten Checkbox. */
export function toggle({ checked = false } = {}) {
    return {
        on: !!checked,
        flip() {
            this.on = !this.on;
            const box = this.$refs.box;
            if (box) {
                box.checked = this.on;
                box.dispatchEvent(new Event('input', { bubbles: true }));
                box.dispatchEvent(new Event('change', { bubbles: true }));
            }
        },
    };
}

/**
 * Toggle-Gruppe: single = höchstens ein Wert (nochmal klicken schaltet aus), multiple = Liste von Werten.
 * Pfeiltasten/Home/Ende wechseln den Fokus zwischen den Knöpfen (nur einer ist per Tab erreichbar).
 */
export function toggleGroup({ type = 'single', value = null, disabled = false } = {}) {
    return {
        type,
        value: type === 'multiple' ? [...(value ?? [])] : value,
        disabled,
        isOn(entry) {
            return this.type === 'multiple' ? this.value.includes(entry) : this.value === entry;
        },
        press(entry) {
            if (this.type === 'multiple') {
                this.value = this.isOn(entry) ? this.value.filter((v) => v !== entry) : [...this.value, entry];
            } else {
                this.value = this.value === entry ? null : entry;
            }
            this.focusTarget = entry;
        },
        focusTarget: null,
        // Per Tab erreichbar: der zuletzt bediente, sonst der erste gewählte, sonst der erste Knopf
        isFocusTarget(entry) {
            const items = this.items().map((el) => el.dataset.toggleValue);
            const target = this.focusTarget ?? (this.type === 'multiple' ? this.value[0] : this.value) ?? items[0];
            return entry === (items.includes(target) ? target : items[0]);
        },
        items() {
            return Array.from(this.$root.querySelectorAll('.milled-toggle-group__item')).filter((el) => !el.disabled);
        },
        onKey(event) {
            const keys = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1, Home: 'first', End: 'last' };
            if (!(event.key in keys)) {
                return;
            }
            const items = this.items();
            const index = items.indexOf(document.activeElement);
            if (index === -1) {
                return;
            }
            event.preventDefault();
            const step = keys[event.key];
            const next = step === 'first' ? 0 : step === 'last' ? items.length - 1 : (index + step + items.length) % items.length;
            this.focusTarget = items[next].dataset.toggleValue;
            items[next].focus();
        },
    };
}

/**
 * Carousel: waagerecht scrollende Folien mit Einrasten (CSS scroll-snap).
 * Pfeile, Indikatoren und externe Bedienelemente (Name) steuern nur das Scrollen der Spur.
 */
export function carousel({ name = '', advance = 'slide', scroll = 'smooth', wrap = 'none', autoplay = false, interval = 5000 } = {}) {
    return {
        name,
        canPrev: false,
        canNext: false,
        current: 0,
        count: 0,
        timer: null,
        paused: false,
        init() {
            this.$nextTick(() => this.update());
            window.addEventListener('resize', () => this.update());
            if (autoplay && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                this.timer = setInterval(() => {
                    if (!this.paused) {
                        this.next(true);
                    }
                }, Math.max(1000, Number(interval) || 5000));
            }
        },
        slides() {
            return Array.from(this.$refs.track.children);
        },
        // Linker Einrastabstand (bei bleed): Folien rasten um diesen Wert versetzt ein
        pad() {
            return parseFloat(getComputedStyle(this.$refs.track).scrollPaddingLeft) || 0;
        },
        // Scroll-Position, bei der eine Folie links einrastet
        stop(slide) {
            return slide.offsetLeft - this.pad();
        },
        behavior() {
            return scroll === 'instant' || window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth';
        },
        // Liest Scrollposition und aktualisiert Pfeile/Indikator und meldet den Zustand an externe Bedienelemente
        update() {
            if (!this.$refs.track) {
                return;
            }
            const track = this.$refs.track;
            const slides = this.slides();
            this.count = slides.length;
            this.canPrev = track.scrollLeft > 1;
            this.canNext = track.scrollLeft + track.clientWidth < track.scrollWidth - 1;
            let best = 0;
            slides.forEach((slide, i) => {
                if (Math.abs(this.stop(slide) - track.scrollLeft) < Math.abs(this.stop(slides[best]) - track.scrollLeft)) {
                    best = i;
                }
            });
            // Am Ende der Spur zählt die letzte Folie als aktuell, auch wenn sie nicht ganz an den Rand rastet
            this.current = !this.canNext && slides.length ? slides.length - 1 : best;
            if (name) {
                window.dispatchEvent(new CustomEvent('milled-carousel-state', { detail: { name, canPrev: this.canPrev || wrap === 'rewind', canNext: this.canNext || wrap === 'rewind' } }));
            }
        },
        goTo(index) {
            const slide = this.slides()[index];
            if (slide) {
                this.$refs.track.scrollTo({ left: this.stop(slide), behavior: this.behavior() });
            }
        },
        next(fromTimer = false) {
            if (!fromTimer) {
                this.paused = true;
            }
            const track = this.$refs.track;
            if (!this.canNext) {
                if (wrap === 'rewind') {
                    this.goTo(0);
                }
                return;
            }
            if (advance === 'page') {
                track.scrollBy({ left: track.clientWidth, behavior: this.behavior() });
                return;
            }
            const slides = this.slides();
            const target = slides.findIndex((slide) => this.stop(slide) > track.scrollLeft + 2);
            this.goTo(target === -1 ? slides.length - 1 : target);
        },
        prev() {
            this.paused = true;
            const track = this.$refs.track;
            if (!this.canPrev) {
                if (wrap === 'rewind') {
                    this.goTo(this.count - 1);
                }
                return;
            }
            if (advance === 'page') {
                track.scrollBy({ left: -track.clientWidth, behavior: this.behavior() });
                return;
            }
            const slides = this.slides();
            let target = 0;
            slides.forEach((slide, i) => {
                if (this.stop(slide) < track.scrollLeft - 2) {
                    target = i;
                }
            });
            this.goTo(target);
        },
        onKey(event) {
            if (event.key === 'ArrowRight') {
                event.preventDefault();
                this.next();
            } else if (event.key === 'ArrowLeft') {
                event.preventDefault();
                this.prev();
            }
        },
        // Befehle von externen Bedienelementen mit gleichem Namen
        external(event) {
            if (name && event.detail.name === name) {
                event.detail.action === 'next' ? this.next() : this.prev();
            }
        },
    };
}

/** Externe Carousel-Pfeile: hören auf den Zustand des Carousels mit gleichem Namen. */
export function carouselControls({ name = '' } = {}) {
    return {
        canPrev: false,
        canNext: false,
        init() {
            // Das Carousel meldet seinen Zustand sofort; falls es früher fertig war, fragen wir ihn hier noch einmal ab
            this.$nextTick(() => window.dispatchEvent(new CustomEvent('milled-carousel-ping', { detail: { name } })));
        },
        state(event) {
            if (event.detail.name === name) {
                this.canPrev = event.detail.canPrev;
                this.canNext = event.detail.canNext;
            }
        },
        send(action) {
            window.dispatchEvent(new CustomEvent('milled-carousel-do', { detail: { name, action } }));
        },
    };
}

/** Phone: Länderauswahl plus Nummernfeld. Der Wert (E.164) steht im versteckten Feld. */
export function phone({ value = '', country = '', countries = null, first = [] } = {}) {
    const list = countryList(countries, first);
    const parsed = splitE164(value, list.map((c) => c.code));
    const start = parsed?.country ?? (list.some((c) => c.code === String(country).toUpperCase()) ? String(country).toUpperCase() : '');
    return {
        list,
        country: start,
        number: parsed ? formatNational(parsed.national) : value,
        open: false,
        query: '',
        active: 0,
        selected() {
            return this.list.find((c) => c.code === this.country) ?? null;
        },
        filtered() {
            const q = this.query.trim().toLowerCase().replace(/^\+/, '');
            return q === '' ? this.list : this.list.filter((c) => c.name.toLowerCase().includes(q) || c.dial.startsWith(q) || c.code.toLowerCase() === q);
        },
        toggle() {
            this.open = !this.open;
            if (this.open) {
                this.query = '';
                this.active = Math.max(0, this.list.findIndex((c) => c.code === this.country));
                this.$nextTick(() => {
                    this.$refs.search?.focus();
                    this.$refs.list?.querySelector('[aria-selected=true]')?.scrollIntoView({ block: 'center' });
                });
            }
        },
        close() {
            this.open = false;
        },
        choose(code) {
            this.country = code;
            this.open = false;
            this.sync();
            this.$refs.input?.focus();
        },
        // Eingabe säubern und als E.164 melden; beginnt sie mit +, passt sich das Land an
        sync() {
            const text = this.number.trim();
            if (text.startsWith('+')) {
                const found = splitE164(toE164(text, this.country), this.list.map((c) => c.code));
                if (found) {
                    this.country = found.country;
                }
            }
            publish(this.$refs.hidden, toE164(text, this.country));
        },
        onKey(event) {
            const items = this.filtered();
            if (event.key === 'ArrowDown') {
                event.preventDefault();
                this.active = Math.min(items.length - 1, this.active + 1);
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                this.active = Math.max(0, this.active - 1);
            } else if (event.key === 'Enter') {
                event.preventDefault();
                if (items[this.active]) {
                    this.choose(items[this.active].code);
                }
            } else if (event.key === 'Escape') {
                event.stopPropagation();
                this.open = false;
                this.$refs.trigger?.focus();
            }
            this.$nextTick(() => this.$refs.list?.querySelector('[data-active="true"]')?.scrollIntoView({ block: 'nearest' }));
        },
    };
}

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
        // Pfeiltasten auf Fläche und Reglern
        keyArea(event) {
            const step = event.shiftKey ? 0.1 : 0.02;
            const map = { ArrowLeft: ['s', -step], ArrowRight: ['s', step], ArrowUp: ['v', step], ArrowDown: ['v', -step] };
            if (map[event.key]) {
                event.preventDefault();
                const [key, delta] = map[event.key];
                this[key] = Math.min(1, Math.max(0, this[key] + delta));
                this.publishValue();
            }
        },
        keySlider(event, channel) {
            const dir = event.key === 'ArrowRight' || event.key === 'ArrowUp' ? 1 : event.key === 'ArrowLeft' || event.key === 'ArrowDown' ? -1 : 0;
            if (dir) {
                event.preventDefault();
                if (channel === 'alpha') {
                    this.a = Math.min(1, Math.max(0, Math.round((this.a + dir * (event.shiftKey ? 0.1 : 0.01)) * 100) / 100));
                } else {
                    this.h = Math.min(360, Math.max(0, this.h + dir * (event.shiftKey ? 10 : 1)));
                }
                this.publishValue();
            }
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

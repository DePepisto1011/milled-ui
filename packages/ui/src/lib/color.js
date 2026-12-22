/**
 * Milled – Farb-Rechnung für den Color Picker
 *
 * Was: Liest CSS-Farben (hex, rgb, hsl, mit/ohne Transparenz), rechnet zwischen RGB, HSV und HSL um
 *      und gibt eine Farbe im gewünschten Format aus.
 * Warum: Der Picker arbeitet intern mit HSV (Farbton, Sättigung, Helligkeit), weil sich so die
 *        Farbfläche und der Farbton-Regler einfach zeichnen lassen. Als Ergebnis braucht der Nutzer aber hex/rgb/hsl.
 */

const clamp = (n, min, max) => Math.min(max, Math.max(min, n));

/**
 * Liest eine CSS-Farbe.
 *
 * @param {string} text  z. B. "#2563eb", "#fff", "rgb(37 99 235)", "rgba(37,99,235,.5)", "hsl(220 80% 50%)"
 * @returns {{r:number,g:number,b:number,a:number}|null}  r/g/b 0–255, a 0–1; null bei ungültiger Eingabe
 */
export function parseColor(text) {
    const value = String(text ?? '').trim().toLowerCase();
    if (value === '') {
        return null;
    }

    const hex = value.match(/^#?([0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/);
    if (hex) {
        let digits = hex[1];
        if (digits.length <= 4) {
            digits = digits.split('').map((c) => c + c).join('');
        }
        const n = (i) => parseInt(digits.slice(i, i + 2), 16);
        return { r: n(0), g: n(2), b: n(4), a: digits.length === 8 ? Math.round((n(6) / 255) * 100) / 100 : 1 };
    }

    const fn = value.match(/^(rgba?|hsla?)\(\s*([^)]+)\)$/);
    if (!fn) {
        return null;
    }
    const parts = fn[2].split(/[\s,\/]+/).filter(Boolean);
    if (parts.length < 3 || parts.length > 4) {
        return null;
    }
    const number = (p, scale = 1) => (p.endsWith('%') ? (parseFloat(p) / 100) * scale : parseFloat(p));
    const nums = parts.map((p, i) => (i === 3 ? number(p, 1) : number(p, i === 0 && fn[1].startsWith('hsl') ? 360 : 255)));
    if (nums.some((n) => Number.isNaN(n))) {
        return null;
    }
    const a = parts.length === 4 ? clamp(nums[3], 0, 1) : 1;

    if (fn[1].startsWith('rgb')) {
        return { r: clamp(Math.round(nums[0]), 0, 255), g: clamp(Math.round(nums[1]), 0, 255), b: clamp(Math.round(nums[2]), 0, 255), a };
    }
    // hsl: Sättigung und Helligkeit stehen in Prozent
    const s = clamp(parseFloat(parts[1]) / 100, 0, 1);
    const l = clamp(parseFloat(parts[2]) / 100, 0, 1);
    const { r, g, b } = hslToRgb(((nums[0] % 360) + 360) % 360, s, l);
    return { r, g, b, a };
}

/** HSL (h 0–360, s/l 0–1) nach RGB (0–255). */
export function hslToRgb(h, s, l) {
    const c = (1 - Math.abs(2 * l - 1)) * s;
    const x = c * (1 - Math.abs(((h / 60) % 2) - 1));
    const m = l - c / 2;
    const [r, g, b] = [[c, x, 0], [x, c, 0], [0, c, x], [0, x, c], [x, 0, c], [c, 0, x]][Math.floor(h / 60) % 6];
    return { r: Math.round((r + m) * 255), g: Math.round((g + m) * 255), b: Math.round((b + m) * 255) };
}

/** RGB (0–255) nach HSL (h 0–360, s/l 0–1). */
export function rgbToHsl({ r, g, b }) {
    const [R, G, B] = [r / 255, g / 255, b / 255];
    const max = Math.max(R, G, B);
    const min = Math.min(R, G, B);
    const l = (max + min) / 2;
    const d = max - min;
    if (d === 0) {
        return { h: 0, s: 0, l };
    }
    const s = d / (1 - Math.abs(2 * l - 1));
    const h = max === R ? ((G - B) / d) % 6 : max === G ? (B - R) / d + 2 : (R - G) / d + 4;
    return { h: Math.round(((h * 60) + 360) % 360), s, l };
}

/** RGB (0–255) nach HSV (h 0–360, s/v 0–1). */
export function rgbToHsv({ r, g, b }) {
    const [R, G, B] = [r / 255, g / 255, b / 255];
    const max = Math.max(R, G, B);
    const min = Math.min(R, G, B);
    const d = max - min;
    let h = 0;
    if (d !== 0) {
        h = max === R ? ((G - B) / d) % 6 : max === G ? (B - R) / d + 2 : (R - G) / d + 4;
        h = ((h * 60) + 360) % 360;
    }
    return { h, s: max === 0 ? 0 : d / max, v: max };
}

/** HSV (h 0–360, s/v 0–1) nach RGB (0–255). */
export function hsvToRgb({ h, s, v }) {
    const c = v * s;
    const x = c * (1 - Math.abs(((h / 60) % 2) - 1));
    const m = v - c;
    const [r, g, b] = [[c, x, 0], [x, c, 0], [0, c, x], [0, x, c], [x, 0, c], [c, 0, x]][Math.floor((h % 360) / 60) % 6];
    return { r: Math.round((r + m) * 255), g: Math.round((g + m) * 255), b: Math.round((b + m) * 255) };
}

/** Formate, die der Picker ausgeben kann. */
export const COLOR_FORMATS = ['hex', 'hexa', 'rgb', 'rgba', 'hsl', 'hsla'];

/** Gibt true zurück, wenn das Format eine Transparenz enthält. */
export function formatHasAlpha(format) {
    return format === 'hexa' || format === 'rgba' || format === 'hsla';
}

/**
 * Schreibt eine Farbe im gewünschten Format.
 *
 * @param {{r:number,g:number,b:number,a:number}} color
 * @param {string} format  hex | hexa | rgb | rgba | hsl | hsla
 * @returns {string} z. B. "#2563eb", "rgb(37, 99, 235)", "hsla(220, 83%, 53%, 0.5)"
 */
export function formatColor(color, format = 'hex') {
    const two = (n) => Math.round(n).toString(16).padStart(2, '0');
    const alpha = Math.round(clamp(color.a, 0, 1) * 100) / 100;
    switch (format) {
        case 'hexa':
            return `#${two(color.r)}${two(color.g)}${two(color.b)}${two(alpha * 255)}`;
        case 'rgb':
            return `rgb(${color.r}, ${color.g}, ${color.b})`;
        case 'rgba':
            return `rgba(${color.r}, ${color.g}, ${color.b}, ${alpha})`;
        case 'hsl':
        case 'hsla': {
            const { h, s, l } = rgbToHsl(color);
            const base = `${Math.round(h)}, ${Math.round(s * 100)}%, ${Math.round(l * 100)}%`;
            return format === 'hsl' ? `hsl(${base})` : `hsla(${base}, ${alpha})`;
        }
        default:
            return `#${two(color.r)}${two(color.g)}${two(color.b)}`;
    }
}

/** Platzhalter für ein Format, z. B. "#000000" für hex. */
export function formatPlaceholder(format) {
    return formatColor({ r: 0, g: 0, b: 0, a: 1 }, format);
}

/**
 * Neuer Wert eines Reglers nach einem Tastendruck (Muster "Slider", Audit C2-49).
 * Pfeil rechts/hoch = +step, links/runter = -step, Shift + Pfeil oder Bild auf/ab = +-page, Pos1/Ende = min/max.
 *
 * @param {{key: string, shiftKey?: boolean}} event
 * @param {{value: number, min: number, max: number, step: number, page: number}} range
 * @returns {number|null} neuer Wert (auf min..max begrenzt) oder null, wenn die Taste den Regler nicht betrifft
 */
export function sliderKey(event, { value, min, max, step, page }) {
    const arrows = { ArrowRight: 1, ArrowUp: 1, ArrowLeft: -1, ArrowDown: -1 };
    let next;
    if (event.key in arrows) {
        next = value + arrows[event.key] * (event.shiftKey ? page : step);
    } else if (event.key === 'PageUp' || event.key === 'PageDown') {
        next = value + (event.key === 'PageUp' ? page : -page);
    } else if (event.key === 'Home') {
        next = min;
    } else if (event.key === 'End') {
        next = max;
    } else {
        return null;
    }
    return clamp(next, min, max);
}

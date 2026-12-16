/**
 * Milled - Karte: reine Hilfsfunktionen (ohne Browser und ohne MapLibre, daher testbar)
 *
 * Die Karte selbst ist MapLibre GL mit den kostenlosen Stilen von OpenFreeMap (ohne Schlüssel, ohne Anmeldung).
 * Orte sind überall [Länge, Breite], also [longitude, latitude].
 */

/** Öffentliche Stile von OpenFreeMap (https://openfreemap.org): hell und dunkel. */
export const DEFAULT_STYLES = {
    light: 'https://tiles.openfreemap.org/styles/positron',
    dark: 'https://tiles.openfreemap.org/styles/dark',
};

/**
 * Hell oder dunkel: erzwungene Wahl, sonst data-milled-theme / data-theme / die Klasse dark am Wurzelelement,
 * zuletzt die Einstellung des Systems. data-milled-theme="light" gewinnt gegen die Klasse dark.
 *
 * @param {'light'|'dark'|null|undefined} forced
 * @param {{classList?: {contains: (name: string) => boolean}, getAttribute?: (name: string) => string|null}} root
 * @param {boolean} systemDark
 * @returns {'light'|'dark'}
 */
export function resolveTheme(forced, root, systemDark = false) {
    if (forced === 'light' || forced === 'dark') {
        return forced;
    }
    for (const attribute of ['data-milled-theme', 'data-theme']) {
        const value = String(root?.getAttribute?.(attribute) ?? '').toLowerCase();
        if (value === 'dark' || value.endsWith('-dark')) {
            return 'dark';
        }
        if (value === 'light' || value.endsWith('-light')) {
            return 'light';
        }
    }
    if (root?.classList?.contains('dark')) {
        return 'dark';
    }
    if (root?.classList?.contains('light')) {
        return 'light';
    }
    return systemDark ? 'dark' : 'light';
}

/**
 * Welcher Stil gilt: ein einzelner Stil (style) überstimmt hell/dunkel (styles); fehlt eine Seite, gilt die andere,
 * fehlt alles, gelten die Stile von OpenFreeMap.
 *
 * @param {{light?: string|object, dark?: string|object}|null} styles
 * @param {string|object|null} style
 * @param {'light'|'dark'} theme
 */
export function pickStyle(styles, style, theme) {
    if (style) {
        return style;
    }
    const given = styles ?? {};
    return given[theme] ?? given[theme === 'dark' ? 'light' : 'dark'] ?? DEFAULT_STYLES[theme];
}

/**
 * Gebogene Verbindung zweier Orte als Linie aus vielen Punkten (quadratische Kurve; curve = Stärke der Biegung
 * relativ zur Entfernung, negativ biegt zur anderen Seite, 0 = gerade). Über die Datumsgrenze wird der kürzere Weg genommen.
 *
 * @param {[number, number]} from
 * @param {[number, number]} to
 * @param {number} curve
 * @param {number} steps
 * @returns {[number, number][]}
 */
export function arcCoordinates(from, to, curve = 0.18, steps = 48) {
    const [lng1, lat1] = from;
    let lng2 = to[0];
    // kürzeren Weg um die Erde wählen
    if (lng2 - lng1 > 180) {
        lng2 -= 360;
    } else if (lng2 - lng1 < -180) {
        lng2 += 360;
    }
    const lat2 = to[1];
    const dx = lng2 - lng1;
    const dy = lat2 - lat1;
    const control = [(lng1 + lng2) / 2 - dy * curve, (lat1 + lat2) / 2 + dx * curve];
    const points = [];
    for (let step = 0; step <= steps; step++) {
        const t = step / steps;
        const a = (1 - t) ** 2;
        const b = 2 * (1 - t) * t;
        const c = t ** 2;
        points.push([a * lng1 + b * control[0] + c * lng2, a * lat1 + b * control[1] + c * lat2]);
    }
    return points;
}

/** GeoJSON-Linie aus Orten. */
export function lineFeature(coordinates, properties = {}) {
    return { type: 'Feature', properties, geometry: { type: 'LineString', coordinates } };
}

/**
 * Punkte für Cluster als GeoJSON-FeatureCollection. Erlaubt sind eine FeatureCollection, eine Liste von [Länge, Breite]
 * oder eine Liste von Objekten mit longitude/latitude (oder lng/lat); weitere Felder werden zu Eigenschaften.
 *
 * @param {unknown} data
 * @returns {{type: 'FeatureCollection', features: object[]}}
 */
export function toPointCollection(data) {
    if (data && !Array.isArray(data) && data.type === 'FeatureCollection') {
        return data;
    }
    const features = [];
    for (const item of Array.isArray(data) ? data : []) {
        let coordinates = null;
        let properties = {};
        if (Array.isArray(item) && item.length >= 2) {
            coordinates = [Number(item[0]), Number(item[1])];
        } else if (item && typeof item === 'object') {
            const { longitude, latitude, lng, lat, ...rest } = item;
            coordinates = [Number(longitude ?? lng), Number(latitude ?? lat)];
            properties = rest;
        }
        if (coordinates && coordinates.every(Number.isFinite)) {
            features.push({ type: 'Feature', properties, geometry: { type: 'Point', coordinates } });
        }
    }
    return { type: 'FeatureCollection', features };
}

/** Zahl in Grenzen halten. */
export function clamp(value, min, max) {
    return Math.min(Math.max(value, min), max);
}

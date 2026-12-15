// Karten für <milled:map>: erzeugt aus Natural-Earth-Daten (Public Domain, https://www.naturalearthdata.com) kompakte SVG-Pfade.
// Aufruf: node tools/build-maps.mjs [Ordner mit ne_110m_admin_0_countries.geojson und ne_50m_admin_0_countries.geojson]
// Ohne Ordner werden die Dateien von GitHub (nvkelso/natural-earth-vector) geladen. Ergebnis: packages/ui/maps/{world,europe}.json
//
// Format jeder Datei:
//   { name, width: 1000, bounds: {x, y, w, h}, center: [lng, lat], countries: [{ id: "DE", name: "Deutschland", d: "M…Z" }] }
// Die Koordinaten der Pfade liegen in Mercator-Einheiten: x = (lng + 180) / 360 * 1000, y = (1 - ln(tan(pi/4 + lat/2)) / pi) / 2 * 1000.
import { existsSync, mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = join(dirname(fileURLToPath(import.meta.url)), '..');
const out = join(root, 'packages', 'ui', 'maps');
const SOURCE = 'https://raw.githubusercontent.com/nvkelso/natural-earth-vector/master/geojson';
const W = 1000;

const mercX = (lng) => ((lng + 180) / 360) * W;
const mercY = (lat) => {
    const clamped = Math.max(-85.0511, Math.min(85.0511, lat));
    return ((1 - Math.log(Math.tan(Math.PI / 4 + (clamped * Math.PI) / 360)) / Math.PI) / 2) * W;
};

async function load(file, folder) {
    if (folder && existsSync(join(folder, file))) {
        return JSON.parse(readFileSync(join(folder, file), 'utf8'));
    }
    const response = await fetch(`${SOURCE}/${file}`);
    if (!response.ok) {
        throw new Error(`${file}: ${response.status}`);
    }
    return response.json();
}

/** Punkte entfernen, die dem vorigen näher liegen als epsilon (grobe Vereinfachung genügt für diese Maßstäbe). */
function thin(points, epsilon) {
    const out = [points[0]];
    for (let i = 1; i < points.length; i += 1) {
        const last = out[out.length - 1];
        if (Math.hypot(points[i][0] - last[0], points[i][1] - last[1]) >= epsilon) {
            out.push(points[i]);
        }
    }
    return out;
}

/** Sutherland-Hodgman: Ring an einem Rechteck abschneiden (nur für das Europa-Fenster). */
function clip(ring, box) {
    const edges = [
        (p) => p[0] >= box.x0, (p) => p[0] <= box.x1, (p) => p[1] >= box.y0, (p) => p[1] <= box.y1,
    ];
    const cross = [
        (a, b) => [box.x0, a[1] + ((b[1] - a[1]) * (box.x0 - a[0])) / (b[0] - a[0])],
        (a, b) => [box.x1, a[1] + ((b[1] - a[1]) * (box.x1 - a[0])) / (b[0] - a[0])],
        (a, b) => [a[0] + ((b[0] - a[0]) * (box.y0 - a[1])) / (b[1] - a[1]), box.y0],
        (a, b) => [a[0] + ((b[0] - a[0]) * (box.y1 - a[1])) / (b[1] - a[1]), box.y1],
    ];
    let current = ring;
    for (let e = 0; e < 4 && current.length > 0; e += 1) {
        const input = current;
        current = [];
        for (let i = 0; i < input.length; i += 1) {
            const a = input[i];
            const b = input[(i + 1) % input.length];
            if (edges[e](a)) {
                current.push(a);
                if (!edges[e](b)) {
                    current.push(cross[e](a, b));
                }
            } else if (edges[e](b)) {
                current.push(cross[e](a, b));
            }
        }
    }
    return current;
}

function build({ name, data, epsilon, box = null, latRange, center }) {
    const fmt = (n) => String(Math.round(n * 10) / 10);
    const countries = [];
    for (const feature of data.features) {
        const props = feature.properties;
        const id = props.ISO_A2_EH && props.ISO_A2_EH !== '-99' ? props.ISO_A2_EH : props.ISO_A2;
        if (id === 'AQ' || !feature.geometry) {
            continue;
        }
        const polygons = feature.geometry.type === 'Polygon' ? [feature.geometry.coordinates] : feature.geometry.coordinates;
        let d = '';
        for (const polygon of polygons) {
            for (const ring of polygon) {
                let points = ring.map(([lng, lat]) => [mercX(lng), mercY(lat)]);
                if (box) {
                    points = clip(points, box);
                }
                points = thin(points, epsilon);
                if (points.length < 3) {
                    continue;
                }
                d += `M${points.map(([x, y]) => `${fmt(x)} ${fmt(y)}`).join('L')}Z`;
            }
        }
        if (d !== '') {
            countries.push({ id: id && id !== '-99' ? id : props.ADM0_A3, name: props.NAME_DE || props.NAME, d });
        }
    }
    const y0 = mercY(latRange[1]);
    const y1 = mercY(latRange[0]);
    const x0 = box ? box.x0 : 0;
    const x1 = box ? box.x1 : W;
    return { name, width: W, bounds: { x: x0, y: y0, w: x1 - x0, h: y1 - y0 }, center, countries };
}

const folder = process.argv[2] ?? null;
mkdirSync(out, { recursive: true });

const world = build({ name: 'world', data: await load('ne_110m_admin_0_countries.geojson', folder), epsilon: 0.12, latRange: [-58, 84], center: [10, 25] });
writeFileSync(join(out, 'world.json'), JSON.stringify(world));

const europeBox = { x0: mercX(-32), x1: mercX(52), y0: mercY(73), y1: mercY(33) };
const europe = build({ name: 'europe', data: await load('ne_50m_admin_0_countries.geojson', folder), epsilon: 0.07, box: europeBox, latRange: [33, 73], center: [12, 51] });
writeFileSync(join(out, 'europe.json'), JSON.stringify(europe));

for (const map of [world, europe]) {
    const size = JSON.stringify(map).length;
    console.log(`${map.name}: ${map.countries.length} Länder, ${Math.round(size / 1024)} KB`);
}

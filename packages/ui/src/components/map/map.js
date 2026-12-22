/**
 * Milled - map (Alpine-Komponente)
 *
 * Die Karte ist MapLibre GL (BSD-3) mit den freien Stilen von OpenFreeMap. MapLibre wird erst geladen, wenn die Karte
 * ins Bild kommt (eigener Baustein, nicht Teil des Haupt-Skripts).
 */
import { arcCoordinates, lineFeature, pickStyle, resolveTheme, toPointCollection } from '../../lib/map.js';
import { onMorphed } from '../../lib/livewire.js';

let maplibre = null;

/** MapLibre einmal laden (Skript, Worker und Stylesheet kommen aus dem Paket, nicht von einem Fremdserver). */
function loadMapLibre() {
    maplibre ??= (async () => {
        const [library, worker] = await Promise.all([import('maplibre-gl'), import('maplibre-gl/dist/maplibre-gl-worker.mjs?url'), import('maplibre-gl/dist/maplibre-gl.css')]);
        library.setWorkerUrl(worker.default);
        return library;
    })();
    maplibre.catch(() => (maplibre = null));
    return maplibre;
}

/** Eine CSS-Farbe (auch var(--x)) in den echten Farbwert auflösen: MapLibre kennt keine CSS-Variablen. */
function cssColor(root, value, fallback) {
    const probe = document.createElement('span');
    probe.style.color = fallback;
    probe.style.color = value || fallback;
    probe.style.display = 'none';
    root.appendChild(probe);
    const color = getComputedStyle(probe).color;
    probe.remove();
    return color;
}

const number = (value, fallback) => (Number.isFinite(Number(value)) && value !== '' && value !== undefined ? Number(value) : fallback);

/**
 * Karte: Ziehen verschiebt, Mausrad (mit Strg bzw. Cmd), Doppelklick, Tasten und die Knöpfe zoomen; Drehen mit der rechten
 * Maustaste oder zwei Fingern, Neigen mit Strg + Ziehen. Markierungen, Fenster, Routen, Bögen und Cluster stehen als
 * versteckte Elemente (data-milled-map-item) in der Karte und werden hier in MapLibre übernommen.
 * Meldet das Ende jeder Bewegung als milled-map-move { zoom, center, bearing, pitch } an die Karte (bubbles).
 *
 * @param {{center?: [number, number], zoom?: number, minZoom?: number, maxZoom?: number, pitch?: number, bearing?: number,
 *   styles?: {light?: string|object, dark?: string|object}|null, style?: string|object|null, theme?: 'light'|'dark'|null,
 *   interactive?: boolean, cooperative?: boolean, attribution?: string, texts?: Record<string, string>}} options
 */
export function map({ center = [0, 20], zoom = 1, minZoom = 0, maxZoom = 18, pitch = 0, bearing = 0, styles = null, style = null, theme = null, interactive = true, cooperative = true, attribution = 'bottom-left', texts = {} } = {}) {
    return {
        ready: false,
        failed: false,
        zoom,
        bearing,
        pitch,
        fullscreen: false,
        locating: false,
        instance: null,
        root: null,
        library: null,
        activeStyle: null,
        markers: [],
        popups: [],
        observers: [],
        /** Stand der Markierungen und Fenster (HTML), aus dem die gesetzten erzeugt wurden */
        itemsSource: '',
        /** true, während Markierungen und Fenster ersetzt werden (dann kein milled-map-popup-close) */
        replacing: false,

        init() {
            this.root = this.$el;
            const onFullscreen = () => (this.fullscreen = document.fullscreenElement === this.root);
            document.addEventListener('fullscreenchange', onFullscreen);
            this.observers.push(() => document.removeEventListener('fullscreenchange', onFullscreen));
            // Livewire: Die Kartenfläche steht in wire:ignore, die versteckten Vorlagen nicht. Ändert ein Update Markierungen
            // oder Fenster, werden sie neu gesetzt (Befund C5-45). Routen, Bögen und Cluster bleiben beim Stand des Starts.
            this.observers.push(onMorphed(this.root, () => this.refreshItems()));
            // Erst laden, wenn die Karte in die Nähe des Bildes kommt: spart Skript und Kacheln auf langen Seiten
            if (typeof IntersectionObserver === 'undefined') {
                this.start();
                return;
            }
            const visibility = new IntersectionObserver((entries) => {
                if (entries.some((entry) => entry.isIntersecting)) {
                    visibility.disconnect();
                    this.start();
                }
            }, { rootMargin: '240px' });
            visibility.observe(this.root);
            this.observers.push(() => visibility.disconnect());
        },

        currentTheme() {
            // Wie der Look von Milled selbst: dunkel nur mit der Klasse dark bzw. data-(milled-)theme, nicht nach der Einstellung des Systems
            return resolveTheme(theme, document.documentElement, false);
        },

        async start() {
            try {
                this.library = await loadMapLibre();
            } catch {
                this.failed = true;
                return;
            }
            const library = this.library;
            this.activeStyle = pickStyle(styles, style, this.currentTheme());
            const instance = new library.Map({
                container: this.$refs.canvas,
                style: this.activeStyle,
                center,
                zoom,
                minZoom,
                maxZoom,
                pitch,
                bearing,
                interactive,
                attributionControl: false,
                cooperativeGestures: interactive && cooperative,
                locale: texts,
            });
            this.instance = instance;
            this.root.milledMap = instance;
            instance.addControl(new library.AttributionControl({ compact: true }), attribution);

            instance.on('style.load', () => this.addOverlays());
            instance.on('load', () => {
                this.ready = true;
                // Die Namensnennung bleibt lesbar (Info-Knopf), klappt aber zu, damit sie auf kleinen Karten nichts überdeckt
                const attrib = this.root.querySelector('.maplibregl-ctrl-attrib');
                attrib?.classList.remove('maplibregl-compact-show');
                attrib?.removeAttribute('open');
                this.addItems();
            });
            instance.on('error', () => {
                if (!this.ready) {
                    this.failed = true;
                }
            });
            instance.on('move', () => this.sync());
            instance.on('moveend', () => {
                this.sync();
                this.root.dispatchEvent(new CustomEvent('milled-map-move', { bubbles: true, detail: { zoom: this.zoom, center: instance.getCenter().toArray(), bearing: this.bearing, pitch: this.pitch } }));
            });

            // Hell/Dunkel folgt der Seite: Klassen und Attribute am Wurzelelement
            const retheme = () => this.applyTheme();
            const attributes = new MutationObserver(retheme);
            attributes.observe(document.documentElement, { attributes: true, attributeFilter: ['class', 'data-theme', 'data-milled-theme'] });
            this.observers.push(() => attributes.disconnect());
        },

        applyTheme() {
            const next = pickStyle(styles, style, this.currentTheme());
            if (this.instance && next !== this.activeStyle) {
                this.activeStyle = next;
                this.instance.setStyle(next);
            }
        },

        sync() {
            this.zoom = Math.round(this.instance.getZoom() * 100) / 100;
            this.bearing = this.instance.getBearing();
            this.pitch = this.instance.getPitch();
        },

        items(kind) {
            return Array.from(this.root.querySelectorAll(`[data-milled-map-item="${kind}"]`));
        },

        // ----- Ebenen: Routen, Bögen, Cluster (nach jedem Stilwechsel neu) -----
        addOverlays() {
            const instance = this.instance;
            const lineLayer = (id, feature, item, defaults) => {
                if (instance.getSource(id)) {
                    return;
                }
                const dash = item.dataset.dashed === 'true' ? [2, 2] : null;
                instance.addSource(id, { type: 'geojson', data: feature });
                instance.addLayer({
                    id,
                    type: 'line',
                    source: id,
                    layout: { 'line-cap': 'round', 'line-join': 'round' },
                    paint: {
                        'line-color': cssColor(this.root, item.dataset.color, 'var(--color-milled-primary)'),
                        'line-width': number(item.dataset.width, defaults.width),
                        'line-opacity': number(item.dataset.opacity, defaults.opacity),
                        ...(dash ? { 'line-dasharray': dash } : {}),
                    },
                });
            };
            this.items('route').forEach((item, index) => {
                const coordinates = JSON.parse(item.dataset.coordinates || '[]');
                if (coordinates.length >= 2) {
                    lineLayer(`milled-route-${index}`, lineFeature(coordinates), item, { width: 3, opacity: 0.9 });
                }
            });
            this.items('arc').forEach((item, index) => {
                const from = JSON.parse(item.dataset.from || 'null');
                const to = JSON.parse(item.dataset.to || 'null');
                if (from && to) {
                    lineLayer(`milled-arc-${index}`, lineFeature(arcCoordinates(from, to, number(item.dataset.curve, 0.18))), item, { width: 2.5, opacity: 0.85 });
                }
            });
            this.items('cluster').forEach((item, index) => this.addCluster(`milled-cluster-${index}`, item));
        },

        addCluster(id, item) {
            const instance = this.instance;
            if (instance.getSource(id)) {
                return;
            }
            const color = cssColor(this.root, item.dataset.color, 'var(--color-milled-primary)');
            const ink = cssColor(this.root, 'var(--color-milled-primary-contrast)', '#fff');
            const data = item.dataset.url || toPointCollection(JSON.parse(item.dataset.points || '[]'));
            instance.addSource(id, { type: 'geojson', data, cluster: true, clusterRadius: number(item.dataset.radius, 50), clusterMaxZoom: 14 });
            instance.addLayer({
                id: `${id}-circles`,
                type: 'circle',
                source: id,
                filter: ['has', 'point_count'],
                paint: { 'circle-color': color, 'circle-opacity': 0.85, 'circle-radius': ['step', ['get', 'point_count'], 16, 10, 20, 50, 26, 200, 32], 'circle-stroke-width': 3, 'circle-stroke-color': color, 'circle-stroke-opacity': 0.25 },
            });
            instance.addLayer({
                id: `${id}-count`,
                type: 'symbol',
                source: id,
                filter: ['has', 'point_count'],
                layout: { 'text-field': ['get', 'point_count_abbreviated'], 'text-size': 12, 'text-font': ['Noto Sans Bold'], 'text-allow-overlap': true },
                paint: { 'text-color': ink },
            });
            instance.addLayer({
                id: `${id}-points`,
                type: 'circle',
                source: id,
                filter: ['!', ['has', 'point_count']],
                paint: { 'circle-color': color, 'circle-radius': 5, 'circle-stroke-width': 2, 'circle-stroke-color': cssColor(this.root, 'var(--color-milled-surface)', '#fff') },
            });
            instance.on('click', `${id}-circles`, async (event) => {
                const feature = event.features?.[0];
                if (!feature) {
                    return;
                }
                const zoomTo = await instance.getSource(id).getClusterExpansionZoom(feature.properties.cluster_id);
                instance.easeTo({ center: feature.geometry.coordinates, zoom: zoomTo });
            });
            instance.on('mouseenter', `${id}-circles`, () => (instance.getCanvas().style.cursor = 'pointer'));
            instance.on('mouseleave', `${id}-circles`, () => (instance.getCanvas().style.cursor = ''));
        },

        // ----- Markierungen und Fenster -----
        addItems() {
            this.itemsSource = this.itemsSignature();
            this.items('marker').forEach((item) => this.addMarker(item));
            this.items('popup').forEach((item) => this.addPopup(item));
        },

        itemsSignature() {
            return [...this.items('marker'), ...this.items('popup')].map((item) => item.outerHTML).join('\n');
        },

        /** Nach einem Livewire-Update: Markierungen und Fenster nur dann neu setzen, wenn sich ihre Vorlagen geändert haben. */
        refreshItems() {
            // Vor dem Laden liest addItems() ohnehin den aktuellen Stand
            if (!this.ready || !this.instance || this.itemsSignature() === this.itemsSource) {
                return;
            }
            this.replacing = true;
            this.markers.forEach((marker) => marker.remove());
            this.popups.forEach((popup) => popup.remove());
            this.replacing = false;
            this.markers = [];
            this.popups = [];
            this.addItems();
        },

        part(item, name) {
            return item.querySelector(`[data-part="${name}"]`);
        },

        addMarker(item) {
            const library = this.library;
            const lngLat = [Number(item.dataset.lng), Number(item.dataset.lat)];
            if (!lngLat.every(Number.isFinite)) {
                return;
            }
            const popupSource = this.part(item, 'popup');
            const element = document.createElement('div');
            element.className = 'milled-map__marker';
            const pin = document.createElement('button');
            pin.type = 'button';
            pin.className = `milled-map__pin${item.dataset.pulse === 'true' ? ' milled-map__pin--pulse' : ''}`;
            pin.setAttribute('aria-label', item.dataset.name || 'Ort');
            if (item.dataset.color) {
                pin.style.setProperty('--milled-map-pin', item.dataset.color);
            }
            if (item.dataset.ring) {
                pin.style.setProperty('--milled-map-ring', item.dataset.ring);
            }
            const dot = document.createElement('span');
            dot.className = 'milled-map__dot';
            dot.setAttribute('aria-hidden', 'true');
            pin.appendChild(dot);
            element.appendChild(pin);
            const label = this.part(item, 'label');
            if (label) {
                const text = label.cloneNode(true);
                text.className = `milled-map__label milled-map__label--${item.dataset.labelPosition === 'top' ? 'top' : 'bottom'}`;
                text.removeAttribute('data-part');
                element.appendChild(text);
            }
            const tooltip = this.part(item, 'tooltip');
            if (tooltip) {
                const text = tooltip.cloneNode(true);
                text.className = 'milled-map__tooltip';
                text.setAttribute('role', 'tooltip');
                text.removeAttribute('data-part');
                // Der Tooltip beschreibt den Punkt (Befund C5-47); ist er zugleich der Name, wäre er doppelt
                if (text.textContent.trim() !== (item.dataset.name ?? '').trim()) {
                    this.tipCount = (this.tipCount ?? 0) + 1;
                    text.id = `${this.root.id || 'milled-map'}-tip-${this.tipCount}`;
                    pin.setAttribute('aria-describedby', text.id);
                }
                element.appendChild(text);
            }

            const marker = new library.Marker({ element, anchor: 'center', draggable: item.dataset.draggable === 'true' }).setLngLat(lngLat).addTo(this.instance);
            if (popupSource && popupSource.textContent.trim() !== '') {
                const popup = this.createPopup(popupSource, { closeButton: item.dataset.closeButton === 'true', closeOnClick: true, offset: 16 });
                marker.setPopup(popup);
                pin.setAttribute('aria-haspopup', 'true');
                pin.setAttribute('aria-expanded', 'false');
                popup.on('open', () => pin.setAttribute('aria-expanded', 'true'));
                popup.on('close', () => pin.setAttribute('aria-expanded', 'false'));
                if (item.dataset.open === 'true') {
                    marker.togglePopup();
                }
            }
            marker.on('dragend', () => {
                const { lng, lat } = marker.getLngLat();
                this.root.dispatchEvent(new CustomEvent('milled-map-marker-drag', { bubbles: true, detail: { name: item.dataset.name, longitude: lng, latitude: lat } }));
            });
            this.markers.push(marker);
        },

        createPopup(source, options) {
            const content = document.createElement('div');
            content.className = 'milled-map__popup-body';
            // Kopieren statt verschieben: die Vorlage im versteckten Bereich bleibt so, wie der Server sie geliefert hat
            content.append(...Array.from(source.childNodes, (node) => node.cloneNode(true)));
            return new this.library.Popup({ maxWidth: '18rem', className: 'milled-map__popup', ...options }).setDOMContent(content);
        },

        addPopup(item) {
            const lngLat = [Number(item.dataset.lng), Number(item.dataset.lat)];
            if (!lngLat.every(Number.isFinite)) {
                return;
            }
            const popup = this.createPopup(this.part(item, 'popup') ?? item, { closeButton: item.dataset.closeButton === 'true', closeOnClick: false, offset: 8 }).setLngLat(lngLat).addTo(this.instance);
            popup.on('close', () => {
                if (!this.replacing) {
                    this.root.dispatchEvent(new CustomEvent('milled-map-popup-close', { bubbles: true, detail: { name: item.dataset.name } }));
                }
            });
            this.popups.push(popup);
        },

        /** Esc: Fenster der Markierungen und freie Fenster schließen (freie schließen sonst nur über ihren Knopf; Befund C5-48). */
        closePopups() {
            this.markers.forEach((marker) => marker.getPopup()?.isOpen() && marker.togglePopup());
            this.popups.forEach((popup) => popup.isOpen?.() && popup.remove());
        },

        // ----- Bedienung -----
        zoomIn() { this.instance?.zoomIn(); },
        zoomOut() { this.instance?.zoomOut(); },
        get canZoomIn() { return this.zoom < maxZoom - 0.01; },
        get canZoomOut() { return this.zoom > minZoom + 0.01; },

        /** Nach Norden drehen und aufrichten. */
        resetNorth() {
            this.instance?.easeTo({ bearing: 0, pitch: 0 });
        },

        locate() {
            if (!navigator.geolocation || this.locating) {
                return;
            }
            this.locating = true;
            navigator.geolocation.getCurrentPosition(
                ({ coords }) => {
                    this.locating = false;
                    this.instance.flyTo({ center: [coords.longitude, coords.latitude], zoom: Math.max(this.instance.getZoom(), 12) });
                    this.root.dispatchEvent(new CustomEvent('milled-map-locate', { bubbles: true, detail: { longitude: coords.longitude, latitude: coords.latitude } }));
                },
                () => (this.locating = false),
                { enableHighAccuracy: false, timeout: 10000 },
            );
        },

        async toggleFullscreen() {
            if (document.fullscreenElement === this.root) {
                await document.exitFullscreen();
            } else {
                await this.root.requestFullscreen?.();
            }
        },

        destroy() {
            this.observers.forEach((stop) => stop());
            this.instance?.remove();
            this.instance = null;
        },
    };
}

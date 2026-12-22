/**
 * Milled – Chart (Alpine-Komponente)
 *
 * Was: (1) Startet die Einblend-Animation, sobald das Diagramm ins Bild kommt (Linie zeichnet sich, Balken wachsen …).
 *      (2) Tooltip: findet zum Zeiger den nächsten Wert, zeigt Hilfslinie, aktiven Punkt und eine Karte mit den Werten.
 * Warum: Das SVG kommt fertig vom Server; die Positionen der Werte und die formatierten Texte stehen als JSON in
 *        data-milled-chart-tip am <figure> (aus chart.blade.php), hier wird nur noch gerechnet und angezeigt.
 *        Livewire: Der Morph aktualisiert SVG und data-milled-chart-tip, die Alpine-Komponente bleibt aber bestehen. Deshalb wird
 *        tip bei jeder Zeigerbewegung und nach jedem Morph aus dem Attribut gelesen statt aus einer beim Start kopierten Variable
 *        (Befund C5-14).
 *        Animation hängt am Zustand data-chart-state: wait = noch versteckt, play = läuft bzw. fertig.
 *        Ohne JavaScript oder bei "Bewegung reduzieren" bleibt der Zustand leer: das Diagramm ist sofort fertig da.
 *
 * @param {{animate?: boolean, tip?: object|null}} options
 *   tip (Linie, Fläche, Balken): { width, top, plotHeight, band, bar, horizontal, xs: number[], titles: string[], series: {name, color, values: string[]}[] }
 *       xs sind bei waagerechten Balken die y-Positionen der Bänder
 *   tip (Radar): { radar: {cx, cy, n, width}, titles: string[] (je Achse), series }
 *   tip (rund): { slices: {name, color, value: string}[] }
 *
 *      (3) Maßstab: setzt --milled-chart-scale (gezeichnete Breite / viewBox-Breite), damit die Achsenschrift im SVG
 *          ungefähr 11 px groß bleibt (chart.css teilt die Schriftgröße dadurch; Befund C5-15).
 *      (4) Tastatur: Das <figure> ist fokussierbar; Pfeile, Home und End wählen den Wert, Esc schließt die Karte
 *          (Befunde C5-16, C5-20, C5-22).
 */
import { onMorphed } from '../lib/livewire.js';
import { chartScale, stepIndex } from '../lib/chart.js';

export function chart({ animate = true, tip: fallbackTip = null } = {}) {
    // Zuletzt gelesener Text aus data-milled-chart-tip und das Ergebnis (nur neu parsen, wenn sich der Text ändert)
    let tipSource;
    let tipCache = fallbackTip;
    return {
        observer: null,
        stopMorph: null,
        resizer: null,

        /** Tooltip-Daten: aus data-milled-chart-tip am <figure>, sonst der Wert aus den Optionen (oder null). */
        tipData() {
            const raw = this.$el?.dataset?.milledChartTip;
            if (raw === undefined || raw === tipSource) {
                return tipCache;
            }
            tipSource = raw;
            try {
                tipCache = JSON.parse(raw);
            } catch {
                tipCache = null;
            }
            return tipCache;
        },
        /** Index des Werts unter dem Zeiger (null = keiner) */
        active: null,
        /** x-Position der Hilfslinie in Einheiten der Zeichenfläche */
        cursorX: 0,
        tipStyle: '',

        init() {
            // Nach einem Livewire-Update können Werte und Positionen andere sein: Karte schließen, tip neu lesen.
            // Der Morph setzt auch das style-Attribut zurück: den Maßstab neu schreiben.
            this.stopMorph = onMorphed(this.$el, () => {
                this.active = null;
                this.tipData();
                this.rescale();
            });
            this.rescale();
            if (typeof ResizeObserver !== 'undefined') {
                this.resizer = new ResizeObserver(() => this.rescale());
                const svg = this.$el.querySelector('svg');
                if (svg) {
                    this.resizer.observe(svg);
                }
            }
            const reduced = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
            if (!animate || reduced || typeof IntersectionObserver === 'undefined') {
                return;
            }
            this.$el.dataset.chartState = 'wait';
            this.observer = new IntersectionObserver((entries) => {
                if (entries.some((entry) => entry.isIntersecting)) {
                    this.$el.dataset.chartState = 'play';
                    this.observer.disconnect();
                }
            }, { threshold: 0.25 });
            this.observer.observe(this.$el);
        },

        /** Zeiger bewegt sich über das Diagramm: nächsten Wert suchen und die Karte neben ihm platzieren. */
        move(event) {
            const tip = this.tipData();
            if (!tip?.xs || !this.$refs.svg) {
                return;
            }
            const svg = this.$refs.svg.getBoundingClientRect();
            if (svg.width === 0) {
                return;
            }
            const scale = svg.width / tip.width;
            const pointer = ((tip.horizontal ? event.clientY - svg.top : event.clientX - svg.left)) / scale;
            let best = 0;
            tip.xs.forEach((x, i) => {
                if (Math.abs(x - pointer) < Math.abs(tip.xs[best] - pointer)) {
                    best = i;
                }
            });
            this.active = best;
            this.cursorX = tip.xs[best];

            // Karte rechts neben dem Wert, in der rechten Hälfte links davon (damit sie nie über den Rand ragt)
            const figure = this.$el.getBoundingClientRect();
            const px = svg.left - figure.left + tip.xs[best] * scale;
            if (tip.horizontal) {
                // Waagerechte Balken: Karte neben dem Zeiger, auf Höhe des Bandes
                const py = svg.top - figure.top + tip.xs[best] * scale;
                const flipX = event.clientX - figure.left > figure.width * 0.55;
                this.tipStyle = `left: ${event.clientX - figure.left}px; top: ${py}px; transform: translate(${flipX ? 'calc(-100% - 14px)' : '14px'}, -50%)`;
                return;
            }
            const flip = px > figure.width * 0.55;
            const y = svg.top - figure.top + tip.top * scale;
            this.tipStyle = `left: ${px}px; top: ${y}px; transform: translateX(${flip ? 'calc(-100% - 14px)' : '14px'})`;
        },

        /** Radar: Achse suchen, deren Richtung dem Zeiger am nächsten ist; die Karte folgt dem Zeiger. */
        moveRadar(event) {
            const tip = this.tipData();
            if (!tip?.radar || !this.$refs.svg) {
                return;
            }
            const svg = this.$refs.svg.getBoundingClientRect();
            if (svg.width === 0) {
                return;
            }
            const scale = svg.width / tip.radar.width;
            const dx = (event.clientX - svg.left) / scale - tip.radar.cx;
            const dy = (event.clientY - svg.top) / scale - tip.radar.cy;
            // Winkel ab 12 Uhr im Uhrzeigersinn (die erste Achse zeigt nach oben)
            const turn = ((Math.atan2(dy, dx) + Math.PI / 2) + 2 * Math.PI) % (2 * Math.PI);
            this.active = Math.round(turn / (2 * Math.PI / tip.radar.n)) % tip.radar.n;

            const figure = this.$el.getBoundingClientRect();
            const flip = event.clientX - figure.left > figure.width * 0.6;
            this.tipStyle = `left: ${event.clientX - figure.left}px; top: ${event.clientY - figure.top}px; transform: translate(${flip ? 'calc(-100% - 14px)' : '14px'}, -50%)`;
        },

        /** Runde Diagramme: Zeiger über Segment i; die Karte folgt dem Zeiger. */
        hover(index, event) {
            const tip = this.tipData();
            if (!tip?.slices) {
                return;
            }
            this.active = index;
            const figure = this.$el.getBoundingClientRect();
            const flip = event.clientX - figure.left > figure.width * 0.6;
            this.tipStyle = `left: ${event.clientX - figure.left}px; top: ${event.clientY - figure.top}px; transform: translate(${flip ? 'calc(-100% - 14px)' : '14px'}, -120%)`;
        },

        leave() {
            this.active = null;
        },

        /** Maßstab gezeichnete Breite / viewBox-Breite als --milled-chart-scale an das <figure>. */
        rescale() {
            const svg = this.$el?.querySelector?.('svg');
            const viewBox = svg?.viewBox?.baseVal;
            if (!svg || !viewBox?.width) {
                return;
            }
            this.$el.style.setProperty('--milled-chart-scale', String(chartScale(svg.getBoundingClientRect().width, viewBox.width)));
        },

        /** Anzahl der Werte, die per Tastatur gewählt werden können (Positionen, Achsen oder Segmente). */
        keyCount(tip) {
            return tip?.xs?.length ?? tip?.radar?.n ?? tip?.slices?.length ?? 0;
        },

        /** Tastatur am <figure>: Pfeile, Home, End wählen den Wert, Esc schließt die Karte. */
        key(event) {
            const tip = this.tipData();
            const next = stepIndex(this.active, event.key, this.keyCount(tip), !tip?.xs);
            if (next === undefined) {
                return;
            }
            event.preventDefault();
            if (next === null) {
                this.leave();
                return;
            }
            this.active = next;
            this.placeAt(next, tip);
        },

        /** Karte für den Wert i ohne Zeiger platzieren (Tastatur). */
        placeAt(index, tip) {
            if (tip?.xs && this.$refs.svg) {
                const svg = this.$refs.svg.getBoundingClientRect();
                const figure = this.$el.getBoundingClientRect();
                const scale = svg.width / tip.width || 1;
                this.cursorX = tip.xs[index];
                if (tip.horizontal) {
                    const py = svg.top - figure.top + tip.xs[index] * scale;
                    this.tipStyle = `left: ${svg.left - figure.left + svg.width / 2}px; top: ${py}px; transform: translate(-50%, -50%)`;
                    return;
                }
                const px = svg.left - figure.left + tip.xs[index] * scale;
                const flip = px > figure.width * 0.55;
                const y = svg.top - figure.top + tip.top * scale;
                this.tipStyle = `left: ${px}px; top: ${y}px; transform: translateX(${flip ? 'calc(-100% - 14px)' : '14px'})`;
                return;
            }
            // Radar und runde Diagramme: Karte oben mittig über dem Diagramm
            this.tipStyle = 'left: 50%; top: 0; transform: translate(-50%, 0)';
        },

        get title() {
            const tip = this.tipData();
            return this.active === null || !tip?.titles ? '' : (tip.titles[this.active] ?? '');
        },

        /** Zeilen der Karte: je Reihe Farbe, Name und formatierter Wert */
        get rows() {
            const tip = this.tipData();
            if (this.active === null || !tip) {
                return [];
            }
            if (tip.slices) {
                return tip.slices[this.active] ? [tip.slices[this.active]] : [];
            }
            return (tip.series ?? []).map((s) => ({ name: s.name, color: s.color, value: s.values[this.active] }));
        },

        destroy() {
            this.observer?.disconnect();
            this.resizer?.disconnect();
            this.stopMorph?.();
        },
    };
}

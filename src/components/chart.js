/**
 * Milled – Chart (Alpine-Komponente)
 *
 * Was: (1) Startet die Einblend-Animation, sobald das Diagramm ins Bild kommt (Linie zeichnet sich, Balken wachsen …).
 *      (2) Tooltip: findet zum Zeiger den nächsten Wert, zeigt Hilfslinie, aktiven Punkt und eine Karte mit den Werten.
 * Warum: Das SVG kommt fertig vom Server; die Positionen der Werte und die formatierten Texte stehen in `tip`
 *        (aus chart.blade.php), hier wird nur noch gerechnet und angezeigt.
 *        Animation hängt am Zustand data-chart-state: wait = noch versteckt, play = läuft bzw. fertig.
 *        Ohne JavaScript oder bei "Bewegung reduzieren" bleibt der Zustand leer: das Diagramm ist sofort fertig da.
 *
 * @param {{animate?: boolean, tip?: object|null}} options
 *   tip: { width, top, plotHeight, band, bar, xs: number[], titles: string[], series: {name, color, values: string[]}[] }
 */
export function chart({ animate = true, tip = null } = {}) {
    return {
        observer: null,
        /** Index des Werts unter dem Zeiger (null = keiner) */
        active: null,
        /** x-Position der Hilfslinie in Einheiten der Zeichenfläche */
        cursorX: 0,
        tipStyle: '',

        init() {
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
            if (!tip || !this.$refs.svg) {
                return;
            }
            const svg = this.$refs.svg.getBoundingClientRect();
            if (svg.width === 0) {
                return;
            }
            const scale = svg.width / tip.width;
            const pointer = (event.clientX - svg.left) / scale;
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
            const flip = px > figure.width * 0.55;
            const y = svg.top - figure.top + tip.top * scale;
            this.tipStyle = `left: ${px}px; top: ${y}px; transform: translateX(${flip ? 'calc(-100% - 14px)' : '14px'})`;
        },

        leave() {
            this.active = null;
        },

        get title() {
            return this.active === null ? '' : tip.titles[this.active];
        },

        /** Zeilen der Karte: je Reihe Farbe, Name und formatierter Wert */
        get rows() {
            return this.active === null ? [] : tip.series.map((s) => ({ name: s.name, color: s.color, value: s.values[this.active] }));
        },

        destroy() {
            this.observer?.disconnect();
        },
    };
}

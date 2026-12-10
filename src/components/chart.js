/**
 * Milled – Chart (Alpine-Komponente für die Einblend-Animation)
 *
 * Was: Startet die Animation des Diagramms, sobald es ins Bild kommt (Linie zeichnet sich, Balken wachsen …).
 * Warum: Unten auf der Seite soll die Animation nicht schon vorbei sein, wenn man hinscrollt.
 *        Die Animation selbst steht im CSS (chart.css) und hängt am Zustand data-chart-state:
 *          wait = noch versteckt, play = Animation läuft bzw. ist fertig.
 *        Ohne JavaScript oder bei "Bewegung reduzieren" bleibt der Zustand leer: das Diagramm ist sofort fertig da.
 */
export function chart() {
    return {
        observer: null,
        init() {
            const reduced = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
            if (reduced || typeof IntersectionObserver === 'undefined') {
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
        destroy() {
            this.observer?.disconnect();
        },
    };
}

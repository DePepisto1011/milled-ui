/**
 * Milled – carousel (Alpine-Komponente)
 */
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

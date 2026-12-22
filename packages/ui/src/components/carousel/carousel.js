/**
 * Milled - carousel (Alpine-Komponente)
 */
import { autoplayRuns, slideAnnouncement, toggleAutoplay } from '../../lib/carousel.js';

/**
 * Carousel: waagerecht scrollende Folien mit Einrasten (CSS scroll-snap).
 * Pfeile, Indikatoren und externe Bedienelemente (Name) steuern nur das Scrollen der Spur.
 * Autoplay: läuft nur ohne userPaused (Knopf "Anhalten" oder eigene Bedienung, bleibt) und ohne Maus oder Fokus im Carousel.
 */
export function carousel({ name = '', advance = 'slide', scroll = 'smooth', wrap = 'none', autoplay = false, interval = 5000, drag = true, slideOf = ':current / :total' } = {}) {
    return {
        name,
        // Live-Ansage „Folie x von y“: erst nach eigener Bedienung, nie beim Autoplay (Befund C5-68)
        announcement: '',
        interacted: false,
        canPrev: false,
        canNext: false,
        current: 0,
        count: 0,
        timer: null,
        autoplayActive: false,
        userPaused: false,
        hovered: false,
        focused: false,
        onResize: null,
        init() {
            this.$nextTick(() => this.update());
            if (drag) {
                this.$nextTick(() => this.enableDrag());
            }
            this.onResize = () => this.update();
            window.addEventListener('resize', this.onResize);
            if (autoplay && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                this.autoplayActive = true;
                this.timer = setInterval(() => {
                    if (autoplayRuns(this)) {
                        this.next(true);
                    }
                }, Math.max(1000, Number(interval) || 5000));
            }
        },
        destroy() {
            clearInterval(this.timer);
            this.timer = null;
            window.removeEventListener('resize', this.onResize);
        },
        // Knopf Anhalten/Abspielen
        toggleAutoplay() {
            Object.assign(this, toggleAutoplay({ userPaused: this.userPaused, hovered: this.hovered, focused: this.focused }));
        },
        // Eigene Bedienung (Pfeile, Tasten, Punkte, Ziehen) hält das Autoplay dauerhaft an, bis man wieder "Abspielen" wählt
        pauseByUser() {
            this.interacted = true;
            if (this.autoplayActive) {
                this.userPaused = true;
            }
        },
        // Fokus verlässt das Carousel erst, wenn das neue Ziel außerhalb liegt
        focusOut(event) {
            this.focused = this.$root.contains(event.relatedTarget);
        },
        /**
         * Ziehen mit Maus und Stift (wie eine Hand): Touch scrollt schon von selbst, hier kommt dasselbe Gefühl für Maus und Stift.
         * Nach dem Loslassen gleitet die Spur mit Schwung zur nächsten Folie (Geschwindigkeit bestimmt, wie weit).
         */
        enableDrag() {
            const track = this.$refs.track;
            let state = null;
            let suppressClick = false;

            const restoreSnap = () => {
                track.style.scrollSnapType = '';
                track.classList.remove('is-dragging', 'is-settling');
            };

            track.addEventListener('dragstart', (event) => event.preventDefault());
            track.addEventListener('click', (event) => {
                if (suppressClick) {
                    event.preventDefault();
                    event.stopPropagation();
                    suppressClick = false;
                }
            }, true);

            track.addEventListener('pointerdown', (event) => {
                if (event.pointerType === 'touch' || event.button !== 0 || event.target.closest('input, textarea, select, [contenteditable], [data-no-drag]')) {
                    return;
                }
                if (track.scrollWidth <= track.clientWidth + 1) {
                    return;
                }
                state = { id: event.pointerId, x: event.clientX, left: track.scrollLeft, lastX: event.clientX, lastT: performance.now(), velocity: 0, moved: false };
            });

            track.addEventListener('pointermove', (event) => {
                if (!state || event.pointerId !== state.id) {
                    return;
                }
                const dx = event.clientX - state.x;
                if (!state.moved) {
                    if (Math.abs(dx) < 5) {
                        return;
                    }
                    state.moved = true;
                    this.pauseByUser();
                    track.setPointerCapture(event.pointerId);
                    track.classList.add('is-dragging');
                    track.style.scrollSnapType = 'none';
                }
                const now = performance.now();
                const dt = Math.max(1, now - state.lastT);
                state.velocity = 0.8 * state.velocity + 0.2 * ((event.clientX - state.lastX) / dt);
                state.lastX = event.clientX;
                state.lastT = now;
                track.scrollLeft = state.left - dx;
            });

            const release = (event) => {
                if (!state || event.pointerId !== state.id) {
                    return;
                }
                const wasMoved = state.moved;
                const velocity = performance.now() - state.lastT > 100 ? 0 : state.velocity;
                state = null;
                if (!wasMoved) {
                    return;
                }
                suppressClick = true;
                setTimeout(() => { suppressClick = false; }, 0);
                if (track.hasPointerCapture(event.pointerId)) {
                    track.releasePointerCapture(event.pointerId);
                }

                // Zielfolie: aktuelle Position plus Schwung (bis ca. 250 ms Auslauf), dann die nächstliegende Einrastposition
                const slides = this.slides();
                const max = track.scrollWidth - track.clientWidth;
                const projected = track.scrollLeft - velocity * 250;
                let best = slides[0];
                slides.forEach((slide) => {
                    if (Math.abs(Math.min(this.stop(slide), max) - projected) < Math.abs(Math.min(this.stop(best), max) - projected)) {
                        best = slide;
                    }
                });
                const target = best ? Math.max(0, Math.min(this.stop(best), max)) : track.scrollLeft;

                track.classList.remove('is-dragging');
                track.classList.add('is-settling');
                track.scrollTo({ left: target, behavior: this.behavior() });
                const done = () => restoreSnap();
                if ('onscrollend' in window) {
                    track.addEventListener('scrollend', done, { once: true });
                    setTimeout(done, 900);
                } else {
                    setTimeout(done, 450);
                }
            };
            track.addEventListener('pointerup', release);
            track.addEventListener('pointercancel', release);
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
            if (this.interacted && !(this.autoplayActive && !this.userPaused)) {
                const text = slideAnnouncement(slideOf, this.current, this.count);
                if (text !== this.announcement) {
                    this.announcement = text;
                }
            }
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
                this.pauseByUser();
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
            this.pauseByUser();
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

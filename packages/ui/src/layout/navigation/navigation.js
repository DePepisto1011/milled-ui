/**
 * Milled – Navigationen (Alpine-Komponenten)
 *
 * navMenu:   Menüpunkt mit Aufklapp-Panel (Dropdown oder Mega-Menü) nach dem Disclosure-Muster:
 *            ein Button mit aria-expanded steuert das Panel; darin normale Links (kein role="menu",
 *            denn es ist Website-Navigation und kein Anwendungsmenü).
 * mobileNav: Handy-Menü mit Unterebenen, die seitlich hineingleiten (Drill-down).
 */
import { nextNavMenuToggle, nextNavStack } from '../../lib/nav.js';

/** Verzögerungen beim Überfahren mit der Maus: kurz warten, damit beim Vorbeiziehen nichts aufklappt oder flackert. */
const HOVER_OPEN_MS = 90;
const HOVER_CLOSE_MS = 220;

export function navMenu() {
    return {
        open: false,
        /** Panel wurde per Überfahren geöffnet und noch nicht per Klick bestätigt */
        openedByHover: false,
        timer: null,
        id: Math.random().toString(36).slice(2),

        init() {
            // Es ist immer nur ein Panel offen: öffnet ein anderes, schließt dieses
            this.onOther = (event) => {
                if (event.detail !== this.id) {
                    this.open = false;
                }
            };
            window.addEventListener('milled-nav-menu-open', this.onOther);
        },

        destroy() {
            window.removeEventListener('milled-nav-menu-open', this.onOther);
            clearTimeout(this.timer);
        },

        show() {
            clearTimeout(this.timer);
            if (!this.open) {
                this.open = true;
                window.dispatchEvent(new CustomEvent('milled-nav-menu-open', { detail: this.id }));
            }
        },

        hide(focusTrigger = false) {
            clearTimeout(this.timer);
            this.open = false;
            this.openedByHover = false;
            if (focusTrigger) {
                this.$refs.trigger?.focus();
            }
        },

        /** Klick: nach einem Öffnen per Überfahren bleibt das Panel offen (lib/nav.js nextNavMenuToggle) */
        toggle() {
            const next = nextNavMenuToggle({ open: this.open, openedByHover: this.openedByHover });
            this.openedByHover = next.openedByHover;
            next.open ? this.show() : this.hide();
        },

        /** Nur bei echter Maus (nicht bei Touch, dort zählt der Tipp) */
        canHover() {
            return window.matchMedia?.('(hover: hover) and (pointer: fine)').matches;
        },

        enter() {
            if (this.canHover()) {
                clearTimeout(this.timer);
                this.timer = setTimeout(() => {
                    if (!this.open) {
                        this.openedByHover = true;
                    }
                    this.show();
                }, HOVER_OPEN_MS);
            }
        },

        leave() {
            if (this.canHover()) {
                this.openedByHover = false;
                clearTimeout(this.timer);
                this.timer = setTimeout(() => this.hide(), HOVER_CLOSE_MS);
            }
        },

        /** Fokus verlässt Menüpunkt und Panel (z. B. per Tab): schließen */
        focusOut(event) {
            if (!this.$root.contains(event.relatedTarget)) {
                this.hide();
            }
        },

        /** Pfeil nach unten auf dem Auslöser: öffnen und zum ersten Link springen */
        firstLink() {
            this.show();
            this.$nextTick(() => this.$refs.panel?.querySelector('a, button')?.focus());
        },
    };
}

/** Namen im Handy-Menü, die abgeschnitten werden können: Name einer Ebene und Beschriftung der Einträge */
const TRUNCATABLE = '.milled-mobile-nav__heading, .milled-mobile-nav__text > span:first-child';

/** true, wenn der Text im Element nicht ganz hineinpasst (abgeschnittene Zeile oder Zeilen darüber hinaus) */
export function isTruncated(element) {
    return element.scrollWidth > element.clientWidth + 1 || element.scrollHeight > element.clientHeight + 1;
}

export function mobileNav() {
    return {
        stack: [],

        init() {
            this.onResize = () => this.markTruncated();
            this.$nextTick(this.onResize);
            window.addEventListener('resize', this.onResize);
        },

        destroy() {
            window.removeEventListener('resize', this.onResize);
        },

        /** Setzt den vollen Namen als Tooltip (title) an abgeschnittene Namen und entfernt ihn sonst wieder */
        markTruncated() {
            this.$root.querySelectorAll(TRUNCATABLE).forEach((element) => {
                if (element.offsetParent === null) {
                    return;
                }
                if (isTruncated(element)) {
                    element.title = element.textContent.trim();
                } else if (element.title) {
                    element.removeAttribute('title');
                }
            });
        },

        isOpen(name) {
            return this.stack.includes(name);
        },

        go(name) {
            this.stack = nextNavStack(this.stack, 'open', name);
            this.$nextTick(() => this.markTruncated());
            // Fokus auf den Zurück-Knopf der neuen Ebene, damit Tastatur und Screenreader dort weitermachen
            this.$nextTick(() => this.$root.querySelector(`[data-milled-mobile-level="${CSS.escape(name)}"] [data-milled-mobile-back]`)?.focus({ preventScroll: true }));
        },

        back() {
            const closing = this.stack.at(-1);
            this.stack = nextNavStack(this.stack, 'back');
            // Fokus zurück auf den Eintrag, der die Ebene geöffnet hat
            this.$nextTick(() => this.$root.querySelector(`[data-milled-mobile-open="${CSS.escape(closing ?? '')}"]`)?.focus({ preventScroll: true }));
        },

        reset() {
            this.stack = nextNavStack(this.stack, 'reset');
        },
    };
}

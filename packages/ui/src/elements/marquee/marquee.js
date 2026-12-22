/**
 * Milled – Marquee (Alpine-Komponente milledMarquee)
 *
 * Was: Legt neben den Inhalt eine bereinigte Kopie (ohne IDs, Feldnamen, wire:-/Alpine-Attribute) für die nahtlose Schleife
 *      und zieht sie nach, wenn sich der Inhalt ändert (z. B. nach einem Livewire-Update). paused steuert den Pause-Knopf.
 * Warum: Stand früher inline im x-data der Blade-Datei; so ist die Logik testbar (lib/marquee.js) und destroy() räumt auf.
 */
import { stripCopy } from '../../lib/marquee.js';

export function marquee() {
    return {
        paused: false,
        observer: null,
        init() {
            this.fill();
            if (typeof MutationObserver !== 'undefined') {
                this.observer = new MutationObserver(() => this.fill());
                this.observer.observe(this.$refs.source, { childList: true, subtree: true, characterData: true });
            }
        },
        destroy() {
            this.observer?.disconnect();
            this.observer = null;
        },
        /** Kopie neu ziehen: Inhalt klonen, unsichere Attribute entfernen, in die zweite Gruppe setzen. */
        fill() {
            const copy = stripCopy(this.$refs.source.cloneNode(true));
            this.$refs.copy.replaceChildren(...copy.childNodes);
        },
        toggle() {
            this.paused = !this.paused;
        },
    };
}

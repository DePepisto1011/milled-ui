/**
 * Milled – dropdown (Alpine-Komponente)
 */
import { menuKeyboard, linkTrigger } from '../../lib/menu.js';
import { floatingPosition } from '../../lib/table.js';

/**
 * In einem Bereich, der Überlauf abschneidet (data-milled-scroll, z. B. scrollende Tabelle oder Dialog-Körper), schwebt das
 * Fenster mit position: fixed über allem; beim Scrollen oder Ändern der Fenstergröße ruft es onLeave() auf (schließen), damit es
 * nicht vom Auslöser wegwandert. Gibt die Aufräumfunktion zurück (oder null, wenn nichts zu tun war).
 *
 * @param {HTMLElement} root      Wurzel der Komponente
 * @param {HTMLElement|null} panel Menü oder Popover-Fläche (trägt milled-float--{placement})
 * @param {HTMLElement|null} trigger Element, an dem das Fenster ausgerichtet wird
 * @param {() => void} onLeave
 * @returns {(() => void)|null}
 */
export function floatInScroll(root, panel, trigger, onLeave) {
    if (!panel || !trigger || !root.closest('[data-milled-scroll]')) {
        return null;
    }
    const placement = panel.className.match(/milled-float--((?:bottom|top|right)-(?:start|end))/)?.[1] ?? 'bottom-start';
    const { top, left } = floatingPosition(trigger.getBoundingClientRect(), panel.getBoundingClientRect(), { width: window.innerWidth, height: window.innerHeight }, placement);
    Object.assign(panel.style, { position: 'fixed', top: `${top}px`, left: `${left}px`, right: 'auto', bottom: 'auto' });
    const onScroll = (event) => !panel.contains(event.target) && onLeave();
    window.addEventListener('scroll', onScroll, true);
    window.addEventListener('resize', onScroll);
    return () => {
        window.removeEventListener('scroll', onScroll, true);
        window.removeEventListener('resize', onScroll);
        for (const property of ['position', 'top', 'left', 'right', 'bottom']) {
            panel.style.removeProperty(property);
        }
    };
}

/** Dropdown: öffnet beim Klick auf den Auslöser (Slot "trigger") oder mit Pfeil runter/hoch am Auslöser. */
export function dropdown() {
    return {
        open: false,
        ...menuKeyboard,
        init() {
            // ARIA steht im Server-HTML am Knopf (x-bind:aria-expanded). Nur ein Auslöser ohne Knopf im Server-HTML
            // (z. B. per JavaScript eingefügt) wird hier nachträglich verbunden.
            const trigger = this.$refs.trigger?.querySelector('button, a[href], [tabindex]');
            if (trigger && !trigger.hasAttribute('aria-haspopup')) {
                linkTrigger(this.$refs.trigger, this.$refs.menu, 'menu');
                this.$watch('open', (value) => trigger.setAttribute('aria-expanded', String(value)));
            }
        },
        destroy() {
            this.unfloat?.();
        },
        toggle() {
            this.open ? this.close() : this.show();
        },
        /** Öffnen und einen Eintrag fokussieren (0 = erster, -1 = letzter). */
        show(index = 0) {
            this.open = true;
            // Erst nach dem Rendern fokussieren, sonst ist der Eintrag noch unsichtbar.
            this.$nextTick(() => {
                this.float();
                this.focusItem(index);
            });
        },
        float() {
            this.unfloat?.();
            const anchor = this.$refs.trigger?.firstElementChild ?? this.$refs.trigger;
            this.unfloat = floatInScroll(this.$el, this.$refs.menu, anchor, () => this.close(false));
        },
        close(returnFocus = true) {
            this.open = false;
            this.unfloat?.();
            this.unfloat = null;
            if (returnFocus) {
                // Fokus zurück zum Auslöser, damit Tastaturnutzer nicht "verloren" gehen.
                this.$refs.trigger?.querySelector('button, a, [tabindex]')?.focus();
            }
        },
    };
}

/** Context-Menu: öffnet per Rechtsklick direkt an der Mausposition (oder mit Umschalt+F10 am Bereich). */
export function contextMenu() {
    return {
        open: false,
        x: 0,
        y: 0,
        ...menuKeyboard,
        show(event) {
            this.x = event.clientX;
            this.y = event.clientY;
            this.open = true;
            this.$nextTick(() => {
                // Menü an den Bildschirmrand schieben, falls es sonst abgeschnitten würde.
                const rect = this.$refs.menu.getBoundingClientRect();
                this.x = Math.max(8, Math.min(this.x, window.innerWidth - rect.width - 8));
                this.y = Math.max(8, Math.min(this.y, window.innerHeight - rect.height - 8));
                this.focusItem(0);
            });
        },
        /** Schließen; Fokus zurück auf den Bereich (tabindex="0"), sonst fiele er auf <body> (C3-28). */
        close(returnFocus = true) {
            const wasOpen = this.open;
            this.open = false;
            if (returnFocus && wasOpen && this.$refs.menu?.contains(document.activeElement)) {
                this.$el.focus?.();
            }
        },
    };
}

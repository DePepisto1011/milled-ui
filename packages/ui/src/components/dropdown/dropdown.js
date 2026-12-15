/**
 * Milled – dropdown (Alpine-Komponente)
 */
import { menuKeyboard, linkTrigger } from '../../lib/menu.js';
import { floatingPosition } from '../../lib/table.js';

/** Dropdown: öffnet beim Klick auf den Auslöser (Slot "trigger"). */
export function dropdown() {
    return {
        open: false,
        ...menuKeyboard,
        init() {
            // aria-haspopup/aria-expanded gehören auf den Button, nicht auf den Container.
            const trigger = linkTrigger(this.$refs.trigger, this.$refs.menu, 'menu');
            this.$watch('open', (value) => trigger?.setAttribute('aria-expanded', String(value)));
        },
        toggle() {
            this.open ? this.close() : this.show();
        },
        show() {
            this.open = true;
            // Erst nach dem Rendern fokussieren, sonst ist der Eintrag noch unsichtbar.
            this.$nextTick(() => {
                this.float();
                this.focusItem(0);
            });
        },
        // In einem Bereich, der Überlauf abschneidet (data-milled-scroll, z. B. scrollende Tabelle), schwebt das Menü
        // mit position: fixed über allem; beim Scrollen schließt es, damit es nicht vom Auslöser wegwandert.
        float() {
            const menu = this.$refs.menu;
            if (!menu || !this.$el.closest('[data-milled-scroll]')) {
                return;
            }
            const placement = menu.className.match(/milled-menu--([a-z-]+)/)?.[1] ?? 'bottom-start';
            const trigger = (this.$refs.trigger.firstElementChild ?? this.$refs.trigger).getBoundingClientRect();
            const { top, left } = floatingPosition(trigger, menu.getBoundingClientRect(), { width: window.innerWidth, height: window.innerHeight }, placement);
            Object.assign(menu.style, { position: 'fixed', top: `${top}px`, left: `${left}px`, right: 'auto', bottom: 'auto' });
            this.onScroll = (event) => !menu.contains(event.target) && this.close(false);
            window.addEventListener('scroll', this.onScroll, true);
            window.addEventListener('resize', this.onScroll);
        },
        close(returnFocus = true) {
            this.open = false;
            if (this.onScroll) {
                window.removeEventListener('scroll', this.onScroll, true);
                window.removeEventListener('resize', this.onScroll);
                this.onScroll = null;
            }
            if (returnFocus) {
                // Fokus zurück zum Auslöser, damit Tastaturnutzer nicht "verloren" gehen.
                this.$refs.trigger?.querySelector('button, a, [tabindex]')?.focus();
            }
        },
    };
}

/** Context-Menu: öffnet per Rechtsklick direkt an der Mausposition. */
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
        close() {
            this.open = false;
        },
    };
}

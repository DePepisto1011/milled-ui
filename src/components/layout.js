/**
 * Milled – Alpine-Komponenten für Layout & Navigation (Modal, Drawer, Tabs, Accordion, Popover)
 *
 * Was: Zustand und Tastatursteuerung. Das Aussehen steckt in layout.css.
 */
import { focusables, nextFocusIndex } from '../lib/focus.js';
import { linkTrigger } from '../lib/menu.js';

/**
 * Overlay (Modal und Drawer): öffnet per Ereignis, hält den Fokus im Dialog, schließt mit Esc.
 * Öffnen:   $dispatch('milled-modal-open', 'name')
 * Schließen: $dispatch('milled-modal-close', 'name')  (ohne Namen = alle)
 */
export function overlay({ name = '' } = {}) {
    return {
        name,
        open: false,
        previous: null,
        init() {
            // Der Zustand "open" darf auch von außen gesetzt werden (x-model / wire:model); Sperre, Fokus und Rückgabe hängen daran.
            this.$watch('open', (isOpen) => {
                if (isOpen) {
                    document.documentElement.classList.add('milled-scroll-lock');
                    this.$nextTick(() => {
                        const dialog = this.$refs.dialog;
                        (dialog.querySelector('[autofocus]') ?? focusables(dialog)[0] ?? dialog).focus();
                    });
                } else {
                    document.documentElement.classList.remove('milled-scroll-lock');
                    // Fokus zurück auf das Element, das den Dialog geöffnet hat; außerdem das Ereignis "close" melden
                    this.previous?.focus?.();
                    this.$root.dispatchEvent(new CustomEvent('close'));
                }
            });
        },
        show() {
            this.previous = document.activeElement;
            this.open = true;
        },
        hide() {
            this.open = false;
        },        onOpen(event) {
            if (event.detail === this.name) {
                this.show();
            }
        },
        onClose(event) {
            if (!event.detail || event.detail === this.name) {
                this.hide();
            }
        },
        trap(event) {
            if (event.key !== 'Tab') {
                return;
            }
            const items = focusables(this.$refs.dialog);
            event.preventDefault();
            const next = nextFocusIndex(items.indexOf(document.activeElement), items.length, event.shiftKey);
            (items[next] ?? this.$refs.dialog).focus();
        },
    };
}

/**
 * Layout (Seitengerüst): merkt, ob die Sidebar am Desktop eingeklappt ist (im Browser gespeichert).
 * Ereignis "milled-sidebar-collapse" (z. B. vom Sidebar-Knopf) schaltet um.
 */
export function shell({ collapsible = false } = {}) {
    const key = 'milled-sidebar-collapsed';
    return {
        collapsed: collapsible && localStorage.getItem(key) === '1',
        collapsible,
        init() {
            this.$el.dataset.collapsible = collapsible ? 'true' : 'false';
        },
        toggle() {
            if (!collapsible) {
                return;
            }
            this.collapsed = !this.collapsed;
            localStorage.setItem(key, this.collapsed ? '1' : '0');
        },
    };
}

/** Tabs: ein aktiver Reiter, Pfeiltasten wechseln zwischen den Reitern. */
export function tabs({ active = '' } = {}) {
    return {
        active,
        select(name) {
            this.active = name;
        },
        onKey(event) {
            const keys = { ArrowRight: 1, ArrowLeft: -1, Home: 'first', End: 'last' };
            if (!(event.key in keys)) {
                return;
            }
            const buttons = Array.from(this.$refs.list.querySelectorAll('[role="tab"]:not([disabled])'));
            const index = buttons.indexOf(document.activeElement);
            let next;
            if (keys[event.key] === 'first') {
                next = 0;
            } else if (keys[event.key] === 'last') {
                next = buttons.length - 1;
            } else {
                next = (index + keys[event.key] + buttons.length) % buttons.length;
            }
            event.preventDefault();
            buttons[next]?.focus();
            buttons[next]?.click();
        },
    };
}

/** Accordion: einzelne Einträge auf- und zuklappen (optional mehrere gleichzeitig offen). */
export function accordion({ multiple = false, open = [] } = {}) {
    return {
        multiple,
        opened: [...open],
        isOpen(id) {
            return this.opened.includes(id);
        },
        toggle(id) {
            if (this.isOpen(id)) {
                this.opened = this.opened.filter((x) => x !== id);
            } else {
                this.opened = this.multiple ? [...this.opened, id] : [id];
            }
        },
    };
}

/** Popover: frei befüllbares Fenster am Auslöser. */
export function popover() {
    return {
        open: false,
        init() {
            const trigger = linkTrigger(this.$refs.trigger, this.$refs.panel, 'dialog');
            this.$watch('open', (value) => trigger?.setAttribute('aria-expanded', String(value)));
        },
        toggle() {
            this.open = !this.open;
        },
        close(returnFocus = false) {
            this.open = false;
            if (returnFocus) {
                this.$refs.trigger?.querySelector('button, a, [tabindex]')?.focus();
            }
        },
    };
}

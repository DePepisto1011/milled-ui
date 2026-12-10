/**
 * Milled – Einstellungs-Auswahl (setting-picker) und Navigationsgruppe (nav-group)
 *
 * setting-picker: Zeile mit Titel, aktuellem Wert und kleiner Vorschau; ein Klick öffnet eine Auswahlliste
 *                 (role=listbox). Tastatur: Pfeiltasten, Home/Ende, Enter/Leertaste wählt, Esc schließt.
 *                 Der Wert steht in einem versteckten Feld und lässt sich mit x-model/wire:model binden.
 * nav-group:      Navigationseintrag mit Unterpunkten, der auf- und zuklappt.
 */
import { publish } from '../lib/publish.js';

export function settingPicker({ value = '', options = [] } = {}) {
    return {
        value,
        options,
        open: false,
        active: 0,
        init() {
            this.$watch('value', (next) => publish(this.$refs.hidden, next ?? ''));
        },
        selected() {
            return this.options.find((o) => o.value === this.value) ?? null;
        },
        toggle() {
            this.open ? this.close() : this.show();
        },
        show() {
            this.open = true;
            this.active = Math.max(0, this.options.findIndex((o) => o.value === this.value));
            this.$nextTick(() => {
                this.$refs.list?.focus();
                this.$refs.list?.querySelector(`[data-index="${this.active}"]`)?.scrollIntoView({ block: 'nearest' });
            });
        },
        close(focusTrigger = true) {
            if (!this.open) {
                return;
            }
            this.open = false;
            if (focusTrigger) {
                this.$nextTick(() => this.$refs.trigger?.focus());
            }
        },
        choose(index) {
            const option = this.options[index];
            if (!option || option.disabled) {
                return;
            }
            this.value = option.value;
            this.$dispatch('milled-picked', { value: option.value });
            this.close();
        },
        onKey(event) {
            const count = this.options.length;
            const moves = { ArrowDown: 1, ArrowUp: -1 };
            if (event.key in moves) {
                event.preventDefault();
                this.active = (this.active + moves[event.key] + count) % count;
            } else if (event.key === 'Home' || event.key === 'End') {
                event.preventDefault();
                this.active = event.key === 'Home' ? 0 : count - 1;
            } else if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                this.choose(this.active);
                return;
            } else if (event.key === 'Escape') {
                event.preventDefault();
                this.close();
                return;
            } else if (event.key === 'Tab') {
                this.close(false);
                return;
            }
            this.$nextTick(() => this.$refs.list?.querySelector(`[data-index="${this.active}"]`)?.scrollIntoView({ block: 'nearest' }));
        },
    };
}

/**
 * Navigationsgruppe: klappt Unterpunkte auf (open). Ist ein Unterpunkt die aktuelle Seite, ist die Gruppe beim Laden offen.
 * In einer eingeklappten Sidebar erscheinen die Unterpunkte stattdessen als Liste neben dem Symbol (flyout);
 * ein Klick daneben, Esc oder die Wahl eines Unterpunkts schließt sie.
 */
export function navGroup({ open = false } = {}) {
    return {
        open,
        flyout: false,
        init() {
            if (this.$root.querySelector('.milled-nav-group__items [aria-current="page"]')) {
                this.open = true;
            }
        },
        floating() {
            return !!this.$root.closest('.milled-shell[data-collapsed="true"] .milled-shell__sidebar');
        },
        toggle() {
            if (this.floating()) {
                this.flyout = !this.flyout;
                if (this.flyout) {
                    this.$nextTick(() => this.$root.querySelector('.milled-nav-group__items a, .milled-nav-group__items button')?.focus());
                }
            } else {
                this.open = !this.open;
            }
        },
        expanded() {
            return this.floating() ? this.flyout : this.open;
        },
        closeFlyout(focusTrigger = false) {
            if (!this.flyout) {
                return;
            }
            this.flyout = false;
            if (focusTrigger) {
                this.$refs.trigger?.focus();
            }
        },
    };
}
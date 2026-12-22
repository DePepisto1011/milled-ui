/**
 * Milled – setting picker (Alpine-Komponente)
 */
import { bindHidden, publish } from '../../lib/publish.js';
import { edgeActive, moveActive, optionsFromElements } from '../../lib/select-menu.js';

export function settingPicker({ value = '', options = [] } = {}) {
    return {
        value,
        options,
        open: false,
        active: 0,
        init() {
            this.$watch('value', (next) => publish(this.$refs.hidden, next ?? ''));
            // wire:model sitzt mit x-modelable an der Wurzel. Nach jedem Livewire-Update das versteckte Feld (name) nachziehen,
            // das der Morph auf den Startwert zurücksetzt; verlässt der Fokus die Komponente, bekommt die Wurzel "blur".
            this.stopHidden = bindHidden(this.$root, this.$root, () => {
                // Geänderte Optionen (Livewire-Morph) aus den Einträgen lesen, wie beim Select Menu (Audit C2-74)
                const items = this.$refs.list?.querySelectorAll('[role="option"][data-index]');
                if (items?.length) {
                    this.options = optionsFromElements(items).map(({ value, label, disabled }) => ({ value, label, disabled }));
                }
                if (this.active >= this.options.length) {
                    this.active = 0;
                }
                const hidden = this.$refs.hidden;
                if (hidden && hidden.value !== (this.value ?? '')) {
                    hidden.value = this.value ?? '';
                }
            });
        },
        destroy() {
            this.stopHidden?.();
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
            const all = this.options.map((_, index) => index);
            const moves = { ArrowDown: 1, ArrowUp: -1 };
            if (event.key in moves) {
                event.preventDefault();
                this.active = Math.max(0, moveActive(this.options, all, this.active, moves[event.key]));
            } else if (event.key === 'Home' || event.key === 'End') {
                event.preventDefault();
                this.active = Math.max(0, edgeActive(this.options, all, event.key === 'End'));
            } else if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                this.choose(this.active);
                return;
            } else if (event.key === 'Escape') {
                // Nur die Liste schließen, nicht auch einen umgebenden Dialog
                event.preventDefault();
                event.stopPropagation();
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

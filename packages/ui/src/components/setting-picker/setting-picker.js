/**
 * Milled – setting picker (Alpine-Komponente)
 */
import { publish } from '../../lib/publish.js';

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

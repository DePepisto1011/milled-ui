/**
 * Milled – tabs (Alpine-Komponente)
 */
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

/**
 * Milled – accordion (Alpine-Komponente)
 */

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

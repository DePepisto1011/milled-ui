/**
 * Milled – command (Alpine-Komponente)
 */
/**
 * Command-Palette: Suchfeld + filterbare Liste, Auswahl per Pfeiltasten und Enter.
 * Einträge sind Elemente mit data-milled-command-item (Text wird durchsucht).
 */
export function command() {
    return {
        open: false,
        query: '',
        active: 0,
        empty: false,
        previous: null,
        show() {
            this.previous = document.activeElement;
            this.open = true;
            this.query = '';
            this.filter();
            this.$nextTick(() => this.$refs.input?.focus());
        },
        close() {
            this.open = false;
            // Fokus zurück zu dem Element, das die Palette geöffnet hat.
            this.previous?.focus?.();
        },
        items() {
            return Array.from(this.$refs.list?.querySelectorAll('[data-milled-command-item]') ?? []);
        },
        visibleItems() {
            return this.items().filter((el) => !el.hidden);
        },
        filter() {
            const term = this.query.trim().toLowerCase();
            this.items().forEach((el) => {
                const text = (el.dataset.keywords ?? '') + ' ' + el.textContent;
                el.hidden = term !== '' && !text.toLowerCase().includes(term);
            });
            // Gruppen ausblenden, wenn sie keinen sichtbaren Eintrag mehr haben.
            this.$refs.list?.querySelectorAll('[data-milled-command-group]').forEach((group) => {
                group.hidden = !group.querySelector('[data-milled-command-item]:not([hidden])');
            });
            this.active = 0;
            this.empty = this.visibleItems().length === 0;
            this.mark();
        },
        mark() {
            const visible = this.visibleItems();
            // Jeder Eintrag braucht eine ID, damit das Suchfeld per aria-activedescendant auf ihn zeigen kann.
            this.items().forEach((el, i) => {
                el.id ||= `milled-command-item-${i}`;
                el.removeAttribute('aria-selected');
            });
            const current = visible[this.active];
            if (current) {
                current.setAttribute('aria-selected', 'true');
                current.scrollIntoView({ block: 'nearest' });
                this.$refs.input?.setAttribute('aria-activedescendant', current.id);
            } else {
                this.$refs.input?.removeAttribute('aria-activedescendant');
            }
        },
        move(delta) {
            const count = this.visibleItems().length;
            if (count === 0) {
                return;
            }
            this.active = (this.active + delta + count) % count;
            this.mark();
        },
        choose() {
            const current = this.visibleItems()[this.active];
            if (current) {
                current.click();
                this.close();
            }
        },
    };
}

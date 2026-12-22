/**
 * Milled – select menu (Alpine-Komponente)
 *
 * Was: Eigene Selectbox: Auslöser im Look der Eingabefelder, Liste mit Gruppen, Häkchen, optionaler Suche und
 *      Tastatursteuerung (Pfeile, Home/Ende, Enter, Esc, Tippen springt zum Eintrag).
 * Warum: Das native <select> sieht auf jedem System anders aus und lässt sich kaum gestalten (z. B. auf dem Handy).
 */
import { bindHidden, publish } from '../lib/publish.js';
import { floatingPosition } from '../lib/table.js';
import { edgeActive, moveActive, optionsFromElements, typeahead, visibleOptions } from '../lib/select-menu.js';

/**
 * @param {{value?: string|null, listId?: string, options?: {value: string, label: string, disabled?: boolean, group?: string|null, href?: string|null}[]}} config
 */
export function selectMenu({ value = null, options = [], listId = 'milled-select-menu' } = {}) {
    return {
        value,
        options,
        open: false,
        query: '',
        active: -1,
        typed: '',
        typedTimer: null,
        init() {
            this.$watch('value', (next) => publish(this.$refs.hidden, next ?? ''));
            // wire:model sitzt mit x-modelable an der Wurzel, Livewire liest den Wert dort. Nach jedem Update:
            // Optionen neu aus den Einträgen lesen (Audit C2-35) und das versteckte Feld (name) nachziehen, das der Morph
            // auf den Startwert zurücksetzt. Verlässt der Fokus die Komponente, bekommt die Wurzel "blur" (wire:model.blur).
            this.stopHidden = bindHidden(this.$root, this.$root, () => this.refresh());
            // Suchtext ändert die sichtbaren Einträge: erste passende Option aktiv setzen
            this.$watch('query', () => {
                const visible = this.visible();
                if (!visible.includes(this.active) || this.options[this.active]?.disabled) {
                    this.active = edgeActive(this.options, visible);
                }
            });
        },
        destroy() {
            this.stopHidden?.();
            this.close(false);
            clearTimeout(this.typedTimer);
        },
        // Zustand mit dem (evtl. neu gerenderten) DOM abgleichen
        refresh() {
            const items = this.$refs.list?.querySelectorAll('[role="option"][data-index]');
            if (items?.length) {
                this.options = optionsFromElements(items);
            } else if (items) {
                this.options = [];
            }
            if (this.active >= this.options.length) {
                this.active = -1;
            }
            const hidden = this.$refs.hidden;
            if (hidden && hidden.value !== (this.value ?? '')) {
                hidden.value = this.value ?? '';
            }
        },
        visible() {
            return visibleOptions(this.options, this.query);
        },
        isVisible(index) {
            return this.visible().includes(index);
        },
        // Für Gruppen-Überschriften: Ist in der Gruppe noch etwas sichtbar?
        groupVisible(group) {
            return this.visible().some((index) => this.options[index].group === group);
        },
        selected() {
            return this.options.find((o) => o.value === this.value) ?? null;
        },
        toggle() {
            this.open ? this.close() : this.show();
        },
        show() {
            this.open = true;
            this.query = '';
            const current = this.options.findIndex((o) => o.value === this.value);
            this.active = current >= 0 && !this.options[current].disabled ? current : edgeActive(this.options, this.visible());
            this.$nextTick(() => {
                this.float();
                (this.$refs.search ?? this.$refs.list)?.focus();
                this.scrollToActive();
            });
        },
        close(focusTrigger = true) {
            if (!this.open) {
                return;
            }
            this.open = false;
            if (this.onScroll) {
                window.removeEventListener('scroll', this.onScroll, true);
                window.removeEventListener('resize', this.onScroll);
                this.onScroll = null;
            }
            if (focusTrigger) {
                this.$nextTick(() => this.$refs.trigger?.focus());
            }
        },
        // In Bereichen, die Überlauf abschneiden (data-milled-scroll), schwebt die Liste mit position: fixed
        float() {
            const panel = this.$refs.panel;
            if (!panel || !this.$el.closest('[data-milled-scroll]')) {
                return;
            }
            const rect = panel.getBoundingClientRect();
            const { top, left } = floatingPosition(this.$refs.trigger.getBoundingClientRect(), rect, { width: window.innerWidth, height: window.innerHeight });
            Object.assign(panel.style, { position: 'fixed', top: `${top}px`, left: `${left}px`, width: `${rect.width}px` });
            this.onScroll = (event) => !panel.contains(event.target) && this.close(false);
            window.addEventListener('scroll', this.onScroll, true);
            window.addEventListener('resize', this.onScroll);
        },
        choose(index) {
            const option = this.options[index];
            if (!option || option.disabled) {
                return;
            }
            this.value = option.value;
            this.$dispatch('milled-picked', { value: option.value });
            this.close();
            // Einträge mit Link (z. B. Navigation): Seite öffnen
            if (option.href) {
                window.location.href = option.href;
            }
        },
        optionId(index) {
            return `${listId}-${index}`;
        },
        scrollToActive() {
            this.$nextTick(() => this.$refs.list?.querySelector(`[data-index="${this.active}"]`)?.scrollIntoView({ block: 'nearest' }));
        },
        onKey(event) {
            const visible = this.visible();
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                this.active = moveActive(this.options, visible, this.active, event.key === 'ArrowDown' ? 1 : -1);
            } else if (event.key === 'Home' || event.key === 'End') {
                // Im Suchfeld bewegen Home/Ende den Cursor im Text
                if (event.target === this.$refs.search) {
                    return;
                }
                event.preventDefault();
                this.active = edgeActive(this.options, visible, event.key === 'End');
            } else if (event.key === 'Enter' || (event.key === ' ' && event.target !== this.$refs.search)) {
                event.preventDefault();
                this.choose(this.active);
                return;
            } else if (event.key === 'Escape') {
                // Nur die Liste schließen, nicht auch einen umgebenden Dialog (Audit C2-38)
                event.preventDefault();
                event.stopPropagation();
                this.close();
                return;
            } else if (event.key === 'Tab') {
                this.close(false);
                return;
            } else if (event.target !== this.$refs.search && event.key.length === 1 && !event.ctrlKey && !event.metaKey && !event.altKey) {
                // Tippen springt zum passenden Eintrag (ohne Suchfeld)
                clearTimeout(this.typedTimer);
                this.typed += event.key;
                this.typedTimer = setTimeout(() => (this.typed = ''), 600);
                const match = typeahead(this.options, visible, this.active, this.typed);
                if (match >= 0) {
                    this.active = match;
                }
            } else {
                return;
            }
            this.scrollToActive();
        },
    };
}

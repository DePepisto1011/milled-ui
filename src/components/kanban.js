/**
 * Milled – Kanban und Sortierliste (Drag & Drop)
 *
 * Was: Karten lassen sich per Maus ziehen und zwischen Spalten verschieben. Per Tastatur geht es mit
 *      Alt + Pfeiltasten (Alt+←/→ = andere Spalte, Alt+↑/↓ = Reihenfolge).
 * Warum: Die Reihenfolge steht im HTML selbst. Nach jeder Änderung wird das Ereignis "milled-kanban-move"
 *        ausgelöst, damit die Anwendung (z. B. Livewire) die neue Ordnung speichern kann:
 *        x-on:milled-kanban-move="$wire.move($event.detail)"
 *        detail = { id, from, to, index }
 */
import { insertionIndex } from '../lib/sort.js';

export function kanban() {
    return {
        dragging: null,
        from: null,
        status: '',
        init() {
            this.refreshCounts();
        },
        // Aktualisiert die Zahlen in den Spaltenköpfen (Anzahl Karten je Spalte).
        refreshCounts() {
            this.$root.querySelectorAll('[data-milled-column]').forEach((column) => {
                const badge = column.querySelector('[data-milled-count]');
                if (badge) {
                    badge.textContent = String(this.cards(this.listOf(column)).length);
                }
            });
        },
        columnOf(el) {
            return el?.closest('[data-milled-column]') ?? null;
        },
        listOf(column) {
            return column?.querySelector('[data-milled-list]') ?? null;
        },
        cards(list, except = null) {
            return Array.from(list.querySelectorAll(':scope > [data-milled-card]')).filter((c) => c !== except);
        },
        start(event) {
            const card = event.target.closest('[data-milled-card]');
            if (!card) {
                return;
            }
            this.dragging = card;
            this.from = this.columnOf(card)?.dataset.id ?? null;
            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('text/plain', card.dataset.id ?? '');
            // Erst nach dem Start markieren, sonst wird auch das Ziehbild "durchsichtig".
            requestAnimationFrame(() => card.classList.add('milled-card-item--dragging'));
        },
        over(event) {
            const column = this.columnOf(event.target);
            if (!this.dragging || !column) {
                return;
            }
            event.preventDefault();
            const list = this.listOf(column);
            const rects = this.cards(list, this.dragging).map((c) => c.getBoundingClientRect());
            const index = insertionIndex(rects, event.clientY);
            const others = this.cards(list, this.dragging);
            // Nur verschieben, wenn sich die Position wirklich ändert (verhindert Flackern).
            if (others[index] !== this.dragging.nextElementSibling || this.dragging.parentElement !== list) {
                list.insertBefore(this.dragging, others[index] ?? null);
            }
            column.classList.add('milled-column--over');
        },
        leave(event) {
            const column = this.columnOf(event.target);
            if (column && !column.contains(event.relatedTarget)) {
                column.classList.remove('milled-column--over');
            }
        },
        end() {
            this.dragging?.classList.remove('milled-card-item--dragging');
            this.$root.querySelectorAll('.milled-column--over').forEach((c) => c.classList.remove('milled-column--over'));
            this.dragging = null;
        },
        drop(event) {
            if (!this.dragging) {
                return;
            }
            event.preventDefault();
            this.announce(this.dragging);
            const card = this.dragging;
            this.end();
            this.notify(card);
        },
        // Meldet die neue Position an die Anwendung.
        notify(card) {
            const column = this.columnOf(card);
            const list = this.listOf(column);
            this.$dispatch('milled-kanban-move', {
                id: card.dataset.id ?? null,
                from: this.from,
                to: column?.dataset.id ?? null,
                index: this.cards(list).indexOf(card),
            });
            this.from = this.columnOf(card)?.dataset.id ?? null;
            this.refreshCounts();
        },
        announce(card) {
            const column = this.columnOf(card);
            const list = this.listOf(column);
            const title = column?.querySelector('[data-milled-column-title]')?.textContent.trim() ?? '';
            this.status = `${card.textContent.trim().slice(0, 40)} verschoben nach ${title}, Position ${this.cards(list).indexOf(card) + 1} von ${this.cards(list).length}`;
        },
        key(event) {
            const card = event.target.closest('[data-milled-card]');
            if (!card || !event.altKey || !event.key.startsWith('Arrow')) {
                return;
            }
            event.preventDefault();
            this.from = this.columnOf(card)?.dataset.id ?? null;
            const column = this.columnOf(card);
            const list = this.listOf(column);
            const siblings = this.cards(list);
            const position = siblings.indexOf(card);

            if (event.key === 'ArrowUp' && position > 0) {
                list.insertBefore(card, siblings[position - 1]);
            } else if (event.key === 'ArrowDown' && position < siblings.length - 1) {
                list.insertBefore(siblings[position + 1], card);
            } else if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
                const columns = Array.from(this.$root.querySelectorAll('[data-milled-column]'));
                const target = columns[columns.indexOf(column) + (event.key === 'ArrowRight' ? 1 : -1)];
                if (!target) {
                    return;
                }
                this.listOf(target).appendChild(card);
            } else {
                return;
            }
            card.focus();
            this.announce(card);
            this.notify(card);
        },
    };
}

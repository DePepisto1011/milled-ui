/**
 * Milled – kanban (Alpine-Komponente)
 *
 * Karten ziehen und per Tastatur verschieben; mit data-editable="true" am Board zusätzlich:
 * Spalten hinzufügen, umbenennen, verschieben, löschen und Karten hinzufügen, umbenennen, löschen.
 * Jede Änderung wird als Ereignis gemeldet (siehe kanban.blade.php).
 */
import { t } from '../../lib/i18n.js';
import { insertionIndex } from '../../lib/sort.js';
import { onMorphed } from '../../lib/livewire.js';
import { once, reinsert } from '../../lib/undo.js';

export function kanban() {
    return {
        dragging: null,
        draggingColumn: null,
        from: null,
        status: '',
        counter: 0,
        editor: null,
        editing: false,
        init() {
            this.refreshCounts();
            // Nach einem Livewire-Update stimmen Zähler und gemerkte Elemente evtl. nicht mehr (Befund C5-24)
            this.stopMorph = onMorphed(this.$root, () => this.afterMorph());
            // Beim Ausschalten von "Anpassen": offene Eingaben, Rückfragen und Formulare schließen
            this.$watch('editing', (on) => {
                if (on) {
                    return;
                }
                this.commit(false);
                this.$root.querySelectorAll('[data-milled-confirm]').forEach((box) => {
                    box.hidden = true;
                });
                this.$root.querySelectorAll('[data-milled-column]').forEach((column) => {
                    const form = column.querySelector('[data-milled-add-form]');
                    if (form && !form.hidden) {
                        form.hidden = true;
                        form.reset();
                        const add = column.querySelector('.milled-column__add');
                        if (add) {
                            add.hidden = false;
                        }
                    }
                });
            });
        },
        destroy() {
            this.stopMorph?.();
        },
        /**
         * Nach einem Livewire-Update: Zähler neu berechnen. Hat der Morph die gezogene Karte/Spalte oder das offene Eingabefeld
         * ersetzt, den Zustand dazu verwerfen (der Server hat dann den Titel bzw. die Reihenfolge vorgegeben).
         */
        afterMorph() {
            const gone = (el) => el && !this.$root.contains(el);
            if (gone(this.dragging) || gone(this.draggingColumn)) {
                this.end();
            }
            if (this.editor && gone(this.editor.input)) {
                this.editor = null;
            }
            this.refreshCounts();
        },
        // Spalten stehen im Container "board" (mit Schalter "Anpassen") oder direkt im Wurzelelement
        board() {
            return this.$refs.board ?? this.$root;
        },
        toggleEditing() {
            this.editing = !this.editing;
            this.status = this.editing ? t('kanban.editing_on') : t('kanban.editing_off');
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
        columns() {
            return Array.from(this.board().querySelectorAll(':scope > [data-milled-column]'));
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
        titleOf(column) {
            return column?.querySelector('[data-milled-column-title]')?.textContent.trim() ?? '';
        },
        cardTitle(card) {
            return (card.querySelector('[data-milled-card-title]') ?? card).textContent.trim().slice(0, 60);
        },
        uid(prefix) {
            let id;
            do {
                this.counter += 1;
                id = prefix + '-' + Date.now().toString(36) + this.counter;
            } while (this.$root.querySelector('[data-id="' + id + '"]'));
            return id;
        },
        fromTemplate(selector) {
            return this.$root.querySelector(selector)?.content.firstElementChild?.cloneNode(true) ?? null;
        },
        // Neue Kennung für einen Klon aus der Vorlage; ein wire:key aus der Vorlage wird mitgeführt, damit er eindeutig bleibt
        assignId(element, id, keyPrefix) {
            element.dataset.id = id;
            if (element.hasAttribute('wire:key')) {
                element.setAttribute('wire:key', keyPrefix + id);
            }
        },

        // ---------- Karten ziehen ----------
        start(event) {
            const grip = event.target.closest('[data-milled-column-grip]');
            if (grip) {
                this.draggingColumn = this.columnOf(grip);
                event.dataTransfer.effectAllowed = 'move';
                event.dataTransfer.setData('text/plain', this.draggingColumn.dataset.id ?? '');
                event.dataTransfer.setDragImage(this.draggingColumn, 24, 24);
                requestAnimationFrame(() => this.draggingColumn?.classList.add('milled-column--dragging'));
                return;
            }
            const card = event.target.closest('[data-milled-card]');
            if (!card || this.editor) {
                return;
            }
            this.dragging = card;
            this.from = this.columnOf(card)?.dataset.id ?? null;
            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('text/plain', card.dataset.id ?? '');
            // Erst nach dem Start markieren, sonst wird auch das Ziehbild "durchsichtig".
            requestAnimationFrame(() => {
                if (this.dragging === card) {
                    card.classList.add('milled-card-item--dragging');
                }
            });
        },
        over(event) {
            if (this.draggingColumn) {
                const target = this.columnOf(event.target);
                event.preventDefault();
                if (!target || target === this.draggingColumn) {
                    return;
                }
                const box = target.getBoundingClientRect();
                const after = event.clientX > box.left + box.width / 2;
                const ref = after ? target.nextElementSibling : target;
                if (ref !== this.draggingColumn && this.draggingColumn.nextElementSibling !== ref) {
                    this.board().insertBefore(this.draggingColumn, ref);
                }
                return;
            }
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
            this.draggingColumn?.classList.remove('milled-column--dragging');
            this.$root.querySelectorAll('.milled-column--over').forEach((c) => c.classList.remove('milled-column--over'));
            this.dragging = null;
            this.draggingColumn = null;
        },
        drop(event) {
            if (this.draggingColumn) {
                event.preventDefault();
                const column = this.draggingColumn;
                this.end();
                this.notifyColumn(column);
                return;
            }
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
        notifyColumn(column) {
            const index = this.columns().indexOf(column);
            // Ansage übersetzt (Befund C5-27)
            this.status = t('kanban.column_moved', { title: this.titleOf(column), position: index + 1, total: this.columns().length });
            this.$dispatch('milled-kanban-column-move', { id: column.dataset.id ?? null, index });
        },
        announce(card) {
            const column = this.columnOf(card);
            const list = this.listOf(column);
            this.status = t('kanban.card_moved', {
                title: this.cardTitle(card).slice(0, 40),
                column: this.titleOf(column),
                position: this.cards(list).indexOf(card) + 1,
                total: this.cards(list).length,
            });
        },
        /** Rückfrage "Spalte löschen" schließen; der Fokus geht zurück an den Löschknopf der Spalte (Befund C5-28). */
        cancelDelete(column) {
            const box = column?.querySelector('[data-milled-confirm]');
            if (box) {
                box.hidden = true;
            }
            column?.querySelector('[data-action="delete-column"]')?.focus();
        },
        key(event) {
            // Rückfrage beim Löschen einer Spalte: Esc wie Abbrechen
            const confirm = event.target.closest?.('[data-milled-confirm]');
            if (confirm && event.key === 'Escape') {
                event.preventDefault();
                this.cancelDelete(this.columnOf(confirm));
                return;
            }
            // Eingabefelder beim Umbenennen: Enter übernimmt, Escape verwirft
            if (event.target.matches?.('.milled-kanban__input')) {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    this.commit(true);
                } else if (event.key === 'Escape') {
                    event.preventDefault();
                    this.commit(false);
                }
                return;
            }
            if (event.target.closest?.('[data-milled-add-form]')) {
                if (event.key === 'Escape') {
                    this.closeAdd(this.columnOf(event.target));
                }
                return;
            }
            // Spalte per Tastatur verschieben: Alt + Pfeil links/rechts am Griff
            const grip = event.target.closest?.('[data-milled-column-grip]');
            if (grip && event.altKey && (event.key === 'ArrowLeft' || event.key === 'ArrowRight')) {
                event.preventDefault();
                const column = this.columnOf(grip);
                const columns = this.columns();
                const other = columns[columns.indexOf(column) + (event.key === 'ArrowRight' ? 1 : -1)];
                if (!other) {
                    return;
                }
                this.board().insertBefore(column, event.key === 'ArrowRight' ? other.nextElementSibling : other);
                grip.focus();
                this.notifyColumn(column);
                return;
            }
            const card = event.target.closest?.('[data-milled-card]');
            if (!card || !event.altKey || !event.key.startsWith('Arrow') || event.target !== card) {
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
                const columns = this.columns();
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

        // ---------- Bearbeiten (nur mit editable) ----------
        click(event) {
            if (event.target.closest('[data-milled-add-column]')) {
                this.addColumn();
                return;
            }
            const button = event.target.closest('[data-action]');
            if (!button) {
                return;
            }
            const column = this.columnOf(button);
            const card = button.closest('[data-milled-card]');
            switch (button.dataset.action) {
                case 'rename-column':
                    this.renameColumn(column);
                    break;
                case 'delete-column':
                    this.askDeleteColumn(column);
                    break;
                case 'confirm-delete-column':
                    this.deleteColumn(column);
                    break;
                case 'cancel-delete-column':
                    this.cancelDelete(column);
                    break;
                case 'open-add-card':
                    this.openAdd(column);
                    break;
                case 'cancel-add-card':
                    this.closeAdd(column);
                    break;
                case 'edit-card':
                    this.editCard(card);
                    break;
                case 'delete-card':
                    this.deleteCard(card);
                    break;
            }
        },
        dblclick(event) {
            if (event.target.closest('[data-milled-column-title]')) {
                this.renameColumn(this.columnOf(event.target));
            } else if (event.target.closest('[data-milled-card-title]')) {
                this.editCard(event.target.closest('[data-milled-card]'));
            }
        },
        focusout(event) {
            if (this.editor && event.target === this.editor.input) {
                this.commit(true);
            }
        },
        newCard() {
            const column = this.columns()[0];
            if (column) {
                this.editing = true;
                this.openAdd(column);
            }
        },

        // Spalten
        addColumn() {
            const column = this.fromTemplate('template[data-milled-column-template]');
            if (!column) {
                return;
            }
            this.assignId(column, this.uid('spalte'), 'milled-kanban-column-');
            this.board().insertBefore(column, this.board().querySelector('[data-milled-add-column]'));
            this.refreshCounts();
            this.status = t('kanban.column_added');
            this.$dispatch('milled-kanban-column-add', { id: column.dataset.id, title: this.titleOf(column), index: this.columns().indexOf(column) });
            column.scrollIntoView({ inline: 'nearest', block: 'nearest' });
            this.renameColumn(column);
        },
        renameColumn(column) {
            const title = column?.querySelector('[data-milled-column-title]');
            if (!title || this.editor) {
                return;
            }
            this.startEdit('column', title, column, 60);
        },
        askDeleteColumn(column) {
            if (this.columns().length < 2) {
                this.status = t('kanban.last_column');
                return;
            }
            const count = this.cards(this.listOf(column)).length;
            if (count === 0) {
                this.deleteColumn(column);
                return;
            }
            const target = this.neighbour(column);
            const box = column.querySelector('[data-milled-confirm]');
            box.querySelector('[data-milled-confirm-text]').textContent =
                t(count === 1 ? 'kanban.cards_move_one' : 'kanban.cards_move_many', { count, target: this.titleOf(target) });
            box.hidden = false;
            box.querySelector('[data-action="confirm-delete-column"]')?.focus();
        },
        neighbour(column) {
            const columns = this.columns();
            const index = columns.indexOf(column);
            return columns[index > 0 ? index - 1 : index + 1] ?? null;
        },
        deleteColumn(column) {
            if (this.columns().length < 2) {
                return;
            }
            const target = this.neighbour(column);
            const moved = this.cards(this.listOf(column));
            const id = column.dataset.id ?? null;
            const to = target.dataset.id ?? null;
            moved.forEach((card) => {
                this.from = id;
                this.listOf(target).appendChild(card);
                this.notify(card);
            });
            // Fokus vorher festlegen: der Löschknopf verschwindet mit der Spalte (Befund C5-29)
            const focusTarget = target.querySelector('[data-milled-column-grip]') ?? this.board().querySelector('[data-milled-add-column]');
            column.remove();
            focusTarget?.focus();
            this.refreshCounts();
            this.status = t('kanban.column_deleted', { count: moved.length, target: this.titleOf(target) });
            this.$dispatch('milled-kanban-column-delete', { id, to, moved: moved.length });
        },

        // Karten
        openAdd(column) {
            const form = column?.querySelector('[data-milled-add-form]');
            if (!form) {
                return;
            }
            form.hidden = false;
            column.querySelector('.milled-column__add').hidden = true;
            form.querySelector('input')?.focus();
        },
        closeAdd(column) {
            const form = column?.querySelector('[data-milled-add-form]');
            if (!form) {
                return;
            }
            form.hidden = true;
            form.reset();
            const add = column.querySelector('.milled-column__add');
            add.hidden = false;
            add.focus();
        },
        submit(event) {
            const form = event.target.closest('[data-milled-add-form]');
            if (!form) {
                return;
            }
            const column = this.columnOf(form);
            const input = form.querySelector('input');
            const title = input.value.trim();
            if (!title) {
                input.focus();
                return;
            }
            const card = this.fromTemplate('template[data-milled-card-template]');
            if (!card) {
                return;
            }
            this.assignId(card, this.uid('karte'), 'milled-kanban-card-');
            (card.querySelector('[data-milled-card-title]') ?? card.querySelector('.milled-card-item__body') ?? card).textContent = title;
            const list = this.listOf(column);
            list.appendChild(card);
            input.value = '';
            input.focus();
            this.refreshCounts();
            this.status = t('kanban.card_added', { title: title.slice(0, 40), column: this.titleOf(column) });
            this.$dispatch('milled-kanban-card-add', { id: card.dataset.id, column: column.dataset.id ?? null, title, index: this.cards(list).indexOf(card) });
        },
        editCard(card) {
            const title = card?.querySelector('[data-milled-card-title]');
            if (!title || this.editor) {
                return;
            }
            card.draggable = false;
            this.startEdit('card', title, card, 120);
        },
        deleteCard(card) {
            if (!card) {
                return;
            }
            const column = this.columnOf(card);
            const next = card.nextElementSibling?.matches('[data-milled-card]') ? card.nextElementSibling : card.previousElementSibling;
            const title = this.cardTitle(card);
            const id = card.dataset.id ?? null;
            const list = card.parentElement;
            const reference = card.nextElementSibling;
            card.remove();
            this.refreshCounts();
            this.status = t('kanban.card_deleted', { title: title.slice(0, 40) });
            // Rückgängig (Befund C5-33): detail.undo() setzt die Karte an ihre alte Stelle zurück (einmal) und meldet sie
            // mit milled-kanban-card-add { restored: true } neu an, damit Livewire oder der Server sie wieder aufnehmen
            const undo = once(() => {
                if (!list?.isConnected) {
                    return false;
                }
                reinsert(list, card, reference);
                this.refreshCounts();
                this.status = t('kanban.card_restored', { title: title.slice(0, 40) });
                this.$dispatch('milled-kanban-card-add', { id, column: column?.dataset.id ?? null, title, index: this.cards(list).indexOf(card), restored: true });
                card.focus?.();
                return true;
            });
            this.$dispatch('milled-kanban-card-delete', { id, column: column?.dataset.id ?? null, undo });
            (next ?? column?.querySelector('.milled-column__add'))?.focus?.();
        },

        // Gemeinsame Eingabe zum Umbenennen von Spalten und Karten
        startEdit(kind, element, owner, max) {
            const input = document.createElement('input');
            input.type = 'text';
            input.className = 'milled-kanban__input';
            input.value = element.textContent.trim();
            input.maxLength = max;
            input.setAttribute('aria-label', kind === 'column' ? t('kanban.column_name') : t('kanban.card_title_label'));
            element.replaceWith(input);
            this.editor = { kind, input, element, owner, old: input.value };
            input.focus();
            input.select();
        },
        commit(save) {
            const editor = this.editor;
            if (!editor) {
                return;
            }
            this.editor = null;
            const value = editor.input.value.trim();
            const text = save && value ? value : editor.old;
            editor.element.textContent = text;
            editor.input.replaceWith(editor.element);
            if (editor.kind === 'column') {
                editor.owner.setAttribute('aria-label', text);
                if (text !== editor.old) {
                    this.$dispatch('milled-kanban-column-rename', { id: editor.owner.dataset.id ?? null, title: text });
                    this.status = t('kanban.column_renamed', { title: text });
                }
                editor.owner.querySelector('[data-action="rename-column"]')?.focus();
            } else {
                editor.owner.draggable = true;
                if (text !== editor.old) {
                    this.$dispatch('milled-kanban-card-edit', { id: editor.owner.dataset.id ?? null, title: text });
                    this.status = t('kanban.card_renamed', { title: text.slice(0, 40) });
                }
                editor.owner.focus();
            }
        },
    };
}

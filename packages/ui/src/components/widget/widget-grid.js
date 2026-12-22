/**
 * Milled – Widget-Raster und Widget-Breite (Alpine-Komponenten)
 *
 * milledWidgetGrid: Raster zum Anpassen (<milled:widget-grid editable>). Widgets ziehen (auch in andere Spalten), mit
 *   Alt + Pfeiltasten am Griff verschieben, Spaltenbreite wählen, Spalten hinzufügen und entfernen, Widgets in den Katalog
 *   legen und wieder einsetzen. Das Layout merkt sich der Browser (localStorage milled-widget-grid-{name}, ohne name nur
 *   bis zum Neuladen). Nach jedem Livewire-Morph stellt der Server seine Anordnung wieder her; das gemerkte Layout wird
 *   dann erneut angewendet (Befund C5-36, über onMorphed).
 * milledWidget: Breitenauswahl eines einzelnen Widgets (resizable), mit name im Browser gemerkt.
 *
 * Früher stand beides inline im x-data der Blade-Dateien (Befunde C5-37, C5-38): Speicherzugriffe ohne try, nicht testbar.
 */
import { readStored, writeStored } from '../../lib/storage.js';
import { onMorphed } from '../../lib/livewire.js';
import { clampSpan, message, nextColumnId, parseLayout } from '../../lib/widget-grid.js';

/**
 * @param {{name?: string|null, texts?: Object<string, string>}} options
 *   name = Kennung zum Merken des Layouts; texts = Meldungen für die Live-Region (milled::milled.widget_grid)
 */
export function widgetGrid({ name = null, texts = {} } = {}) {
    return {
        editing: false,
        name,
        status: '',
        dragging: null,
        spans: {},
        openColumn: null,
        addOpen: false,
        hidden: [],
        removed: [],
        total: 0,
        // Layout ohne name: bis zum Neuladen im Speicher, damit es einen Livewire-Morph übersteht
        memory: null,
        stopMorph: null,

        init() {
            this.applyLayout();
            this.$watch('editing', () => {
                this.openColumn = null;
                this.addOpen = false;
                this.markDraggable();
            });
            // Beim Öffnen des Katalogs den ersten Eintrag fokussieren (Befund C5-42)
            this.$watch('addOpen', (open) => {
                if (open) {
                    this.$nextTick(() => this.$refs.catalogPanel?.querySelector('button')?.focus());
                }
            });
            this.stopMorph = onMorphed(this.$root, () => {
                this.applyLayout();
                this.markDraggable();
            });
        },
        destroy() {
            this.stopMorph?.();
            this.stopMorph = null;
        },

        msg(key, params = {}) {
            return message(texts, key, params);
        },
        columns() {
            return [...this.$refs.grid.querySelectorAll(':scope > [data-column]')];
        },
        widgetsIn(column) {
            return [...column.querySelectorAll(':scope > [data-widget]')];
        },
        find(id) {
            return this.$root.querySelector('[data-widget="' + CSS.escape(id) + '"]');
        },
        storageKey() {
            return this.name ? 'milled-widget-grid-' + this.name : null;
        },
        markDraggable() {
            this.$root.querySelectorAll('[data-widget]').forEach((widget) => {
                if (this.editing) {
                    widget.setAttribute('draggable', 'true');
                } else {
                    widget.removeAttribute('draggable');
                }
            });
        },

        /** Gemerktes Layout (localStorage bzw. Speicher) auf die Spalten und Widgets des Servers anwenden. */
        applyLayout() {
            this.spans = {};
            this.removed = [];
            this.columns().forEach((column) => {
                this.spans[column.dataset.column] = clampSpan(column.dataset.span, 12);
            });
            const key = this.storageKey();
            const saved = key ? parseLayout(readStored(key)) : parseLayout(this.memory);
            if (saved) {
                this.removed = [...saved.removed];
                this.removed.forEach((id) => {
                    const gone = this.columns().find((column) => column.dataset.column === id);
                    if (gone) {
                        this.widgetsIn(gone).forEach((widget) => this.$refs.catalog.appendChild(widget));
                        delete this.spans[id];
                        gone.remove();
                    }
                });
                Object.entries(saved.columns).forEach(([id, data]) => {
                    let column = this.columns().find((c) => c.dataset.column === id);
                    if (!column) {
                        column = this.newColumn(id, data.span ?? 4);
                    }
                    if (data.span !== null) {
                        this.spans[id] = data.span;
                    }
                    data.widgets.forEach((widgetId) => {
                        const widget = this.find(widgetId);
                        if (widget) {
                            column.appendChild(widget);
                        }
                    });
                });
                saved.catalog.forEach((widgetId) => {
                    const widget = this.find(widgetId);
                    if (widget) {
                        this.$refs.catalog.appendChild(widget);
                    }
                });
            }
            this.refresh();
        },
        newColumn(id, span) {
            const column = this.$refs.newColumn.content.firstElementChild.cloneNode(true);
            column.dataset.column = id;
            column.dataset.span = span;
            column.dataset.dynamic = 'true';
            if (column.hasAttribute('wire:key')) {
                column.setAttribute('wire:key', 'milled-widget-column-' + id);
            }
            column.querySelectorAll('[id]').forEach((el) => {
                el.id = el.id + '-' + id;
            });
            column.querySelectorAll('[aria-controls]').forEach((el) => {
                el.setAttribute('aria-controls', el.getAttribute('aria-controls') + '-' + id);
            });
            this.spans[id] = span;
            this.$refs.grid.appendChild(column);
            return column;
        },
        addColumn() {
            const id = nextColumnId(this.columns().map((column) => column.dataset.column), this.removed);
            this.newColumn(id, 4);
            this.save();
            this.status = this.msg('column_added');
        },
        removeColumn(column) {
            if (!column || this.columns().length < 2) {
                return;
            }
            const id = column.dataset.column;
            this.widgetsIn(column).forEach((widget) => this.$refs.catalog.appendChild(widget));
            if (!column.dataset.dynamic && !this.removed.includes(id)) {
                this.removed.push(id);
            }
            delete this.spans[id];
            column.remove();
            this.save();
            this.status = this.msg('column_removed');
        },
        refresh() {
            this.total = this.columns().length;
            this.hidden = [...this.$refs.catalog.querySelectorAll(':scope > [data-widget]')].map((widget) => ({
                id: widget.dataset.widget,
                title: widget.dataset.widgetTitle || widget.dataset.widget,
            }));
        },
        /** Layout merken; ein gesperrter oder voller Speicher bricht nichts ab (writeStored fängt den Fehler). */
        save() {
            this.refresh();
            const layout = { columns: {}, removed: [...this.removed], catalog: this.hidden.map((item) => item.id) };
            this.columns().forEach((column) => {
                layout.columns[column.dataset.column] = { span: this.spans[column.dataset.column], widgets: this.widgetsIn(column).map((widget) => widget.dataset.widget) };
            });
            this.memory = layout;
            const key = this.storageKey();
            if (key) {
                writeStored(key, JSON.stringify(layout));
            }
        },
        reset() {
            const key = this.storageKey();
            if (key) {
                try {
                    globalThis.localStorage?.removeItem(key);
                } catch {
                    // gesperrter Speicher: es gibt nichts zu löschen
                }
            }
            this.memory = null;
            globalThis.location?.reload();
        },
        setSpan(column, value) {
            this.spans[column.dataset.column] = value;
            this.save();
            this.status = this.msg('column_width', { value });
        },
        add(id) {
            const widget = this.find(id);
            const column = this.columns()[0];
            if (!widget || !column) {
                return;
            }
            column.appendChild(widget);
            if (this.editing) {
                widget.setAttribute('draggable', 'true');
            }
            this.addOpen = false;
            this.save();
            this.status = this.msg('widget_added', { title: widget.dataset.widgetTitle || this.msg('widget') });
            widget.querySelector('[data-widget-grip]')?.focus();
        },
        remove(widget) {
            if (!widget) {
                return;
            }
            this.$refs.catalog.appendChild(widget);
            this.save();
            this.status = this.msg('widget_removed', { title: widget.dataset.widgetTitle || this.msg('widget') });
        },

        // ---------- Ziehen ----------
        start(event) {
            const widget = event.target.closest?.('[data-widget]') ?? null;
            if (!this.editing || !widget || widget.parentNode === this.$refs.catalog) {
                return;
            }
            this.dragging = widget;
            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('text/plain', widget.dataset.widget);
            requestAnimationFrame(() => {
                if (this.dragging === widget) {
                    widget.setAttribute('data-dragging', 'true');
                }
            });
        },
        over(event) {
            if (!this.dragging) {
                return;
            }
            const column = event.target.closest('[data-column]');
            if (!column) {
                return;
            }
            event.preventDefault();
            const over = event.target.closest('[data-widget]');
            if (over && over !== this.dragging && over.parentNode === column) {
                const box = over.getBoundingClientRect();
                const after = event.clientY > box.top + box.height / 2;
                const target = after ? over.nextElementSibling : over;
                if (this.dragging.parentNode !== column || (target !== this.dragging && this.dragging.nextElementSibling !== target)) {
                    column.insertBefore(this.dragging, target);
                }
            } else if (!over) {
                const last = this.widgetsIn(column).filter((widget) => widget !== this.dragging).at(-1);
                if (this.dragging.parentNode !== column && (!last || event.clientY > last.getBoundingClientRect().bottom)) {
                    column.appendChild(this.dragging);
                }
            }
        },
        drop(event) {
            if (this.dragging) {
                event.preventDefault();
            }
        },
        end() {
            if (!this.dragging) {
                return;
            }
            this.dragging.removeAttribute('data-dragging');
            this.dragging = null;
            this.save();
            // Übersetzt statt fest „Anordnung gespeichert“ (Befund C5-39)
            this.status = this.msg('saved');
        },

        // ---------- Tastatur: Alt + Pfeiltasten am Griff ----------
        key(event) {
            if (event.key === 'Escape') {
                this.addOpen = false;
                this.openColumn = null;
                return;
            }
            const grip = event.target.closest?.('[data-widget-grip]') ?? null;
            if (!grip || !event.altKey || !['ArrowLeft', 'ArrowUp', 'ArrowRight', 'ArrowDown'].includes(event.key)) {
                return;
            }
            event.preventDefault();
            const widget = grip.closest('[data-widget]');
            const column = widget.parentNode;
            if (event.key === 'ArrowUp' || event.key === 'ArrowDown') {
                const other = event.key === 'ArrowUp' ? widget.previousElementSibling : widget.nextElementSibling;
                if (!other || !other.hasAttribute('data-widget')) {
                    return;
                }
                column.insertBefore(widget, event.key === 'ArrowUp' ? other : other.nextElementSibling);
            } else {
                const columns = this.columns();
                const to = columns[columns.indexOf(column) + (event.key === 'ArrowLeft' ? -1 : 1)];
                if (!to) {
                    return;
                }
                to.appendChild(widget);
            }
            grip.focus();
            this.save();
            const target = widget.parentNode;
            this.status = this.msg('widget_position', {
                title: widget.dataset.widgetTitle || this.msg('widget'),
                column: this.columns().indexOf(target) + 1,
                position: this.widgetsIn(target).indexOf(widget) + 1,
            });
        },
    };
}

/**
 * Breite eines einzelnen Widgets (resizable), mit name im Browser gemerkt (localStorage milled-widget-{name}).
 *
 * @param {{span?: number, name?: string|null}} options
 */
export function widget({ span = 12, name = null } = {}) {
    return {
        span: clampSpan(span, 12),
        name,
        open: false,
        init() {
            if (this.name) {
                const saved = clampSpan(readStored('milled-widget-' + this.name));
                if (saved !== null) {
                    this.span = saved;
                }
            }
        },
        set(value) {
            const next = clampSpan(value);
            if (next === null) {
                return;
            }
            this.span = next;
            if (this.name) {
                writeStored('milled-widget-' + this.name, String(next));
            }
        },
    };
}

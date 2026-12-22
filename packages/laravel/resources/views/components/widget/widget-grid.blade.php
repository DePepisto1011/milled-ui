{{--
    Milled – Widget Grid (12-Spalten-Raster für Widgets, auf Wunsch zum Anpassen)

    Was: Ordnet Widgets in einem Raster mit zwölf Spalten an. Zwei Arten: Widgets direkt im Raster (jedes mit span, z. B. 8 und 4
         nebeneinander) oder Spalten (<milled:widget-column>) mit mehreren Widgets übereinander. Ist das Raster schmaler als 40 rem
         (gemessen am Raster, nicht am Bildschirm), steht alles in ganzer Breite.
    Anpassen: Mit editable (Spalten und Widgets mit name) erscheint über dem Raster der Schalter "Anpassen". Ist er an, lassen sich
              Widgets per Maus ziehen (auch in andere Spalten) oder mit Alt + Pfeiltasten am Griff verschieben, die Breite der Spalten
              wählen (Stift in der Spaltenleiste), Spalten hinzufügen und entfernen, Widgets entfernen (X) und über "Widget hinzufügen" aus dem Katalog wieder einsetzen.
              Beim Entfernen einer Spalte wandern ihre Widgets in den Katalog; die letzte Spalte bleibt immer stehen.
              Alles merkt sich der Browser (localStorage) unter dem name des Rasters; "Zurücksetzen" stellt die Vorgabe wieder her.
    Warum: Ein Dashboard braucht überall denselben Abstand und dieselben Spalten; die Anordnung bleibt Sache der Nutzer.

    Props:
      editable  true = Schalter "Anpassen" mit Verschieben, Spaltenbreite, Spalten und Widgets hinzufügen und entfernen (Standard: false)
      name      Kennung zum Merken des Layouts im Browser (ohne name gilt es bis zum Neuladen)
      label     Beschriftung des Schalters (Standard: Anpassen)
    Slots:
      default  die <milled:widget-column>-Einträge (oder Widgets direkt, ohne Anpassen-Modus)
      catalog  Widgets, die anfangs nicht angezeigt werden, aber über "Widget hinzufügen" einsetzbar sind (nur mit editable; brauchen name und title)

    Livewire: Widgets und Spalten mit name tragen einen festen wire:key, so landen Inhalte nach dem Neurendern in der richtigen Karte.
              Die Anordnung aus dem Browser kennt der Server nicht: Nach jedem Livewire-Update wendet das Raster das gemerkte Layout
              (localStorage bzw. ohne name das bis zum Neuladen gemerkte) erneut an. Inhalte mit eigenem Alpine-Zustand bleiben
              trotzdem am sichersten in eigenen Livewire-Kindern; wer das Layout selbst speichert, rendert es so.
--}}
@props(['editable' => false, 'name' => null, 'label' => null])

@php
    $editable = filter_var($editable, FILTER_VALIDATE_BOOLEAN);
@endphp

@if ($editable)
    <div
        class="milled-widget-board"
        x-data="{
            editing: false,
            name: @js($name),
            texts: @js(__('milled::milled.widget_grid')),
            msg(key, params = {}) { let text = this.texts[key] ?? key; for (const [name, value] of Object.entries(params)) { text = text.replace(':' + name, value) } return text },
            status: '',
            dragging: null,
            spans: {},
            openColumn: null,
            addOpen: false,
            hidden: [],
            removed: [],
            total: 0,
            columns() { return [...this.$refs.grid.querySelectorAll(':scope > [data-column]')] },
            widgetsIn(col) { return [...col.querySelectorAll(':scope > [data-widget]')] },
            find(id) { return this.$root.querySelector('[data-widget=&quot;' + CSS.escape(id) + '&quot;]') },
            storageKey() { return this.name ? 'milled-widget-grid-' + this.name : null },
            stopMorph: null,
            memory: null,
            init() {
                this.applyLayout();
                this.$watch('editing', (on) => {
                    this.openColumn = null;
                    this.addOpen = false;
                    this.markDraggable();
                });
                {{-- Livewire stellt beim Morph die Anordnung des Servers wieder her: danach das gemerkte Layout erneut anwenden --}}
                {{-- (gleicher Vertrag wie onMorphed() aus lib/livewire.js im UI-Paket; ohne Livewire passiert nichts) --}}
                const stop = window.Livewire?.hook?.('morphed', ({ el }) => { if (el && (el === this.$root || el.contains(this.$root))) { this.applyLayout(); this.markDraggable() } });
                this.stopMorph = typeof stop === 'function' ? stop : null;
            },
            destroy() { if (this.stopMorph) { this.stopMorph(); this.stopMorph = null } },
            markDraggable() { this.$root.querySelectorAll('[data-widget]').forEach((w) => this.editing ? w.setAttribute('draggable', 'true') : w.removeAttribute('draggable')) },
            applyLayout() {
                this.spans = {};
                this.removed = [];
                this.columns().forEach((col) => { this.spans[col.dataset.column] = parseInt(col.dataset.span) || 12 });
                const key = this.storageKey();
                if (key || this.memory) {
                    try {
                        const saved = key ? JSON.parse(localStorage.getItem(key) || 'null') : this.memory;
                        if (saved) {
                            this.removed = saved.removed || [];
                            this.removed.forEach((id) => {
                                const gone = this.columns().find((c) => c.dataset.column === id);
                                if (gone) { this.widgetsIn(gone).forEach((w) => this.$refs.catalog.appendChild(w)); delete this.spans[id]; gone.remove() }
                            });
                            Object.entries(saved.columns || {}).forEach(([id, data]) => {
                                let col = this.columns().find((c) => c.dataset.column === id);
                                if (! col) { col = this.newColumn(id, data.span >= 1 && data.span <= 12 ? data.span : 4) }
                                if (data.span >= 1 && data.span <= 12) { this.spans[id] = data.span }
                                (data.widgets || []).forEach((wid) => { const el = this.find(wid); if (el) { col.appendChild(el) } });
                            });
                            (saved.catalog || []).forEach((wid) => { const el = this.find(wid); if (el) { this.$refs.catalog.appendChild(el) } });
                        }
                    } catch (e) {}
                }
                this.refresh();
            },
            newColumn(id, span) {
                const col = this.$refs.newColumn.content.firstElementChild.cloneNode(true);
                col.dataset.column = id;
                col.dataset.span = span;
                col.dataset.dynamic = 'true';
                if (col.hasAttribute('wire:key')) { col.setAttribute('wire:key', 'milled-widget-column-' + id) }
                col.querySelectorAll('[id]').forEach((el) => { el.id = el.id + '-' + id });
                col.querySelectorAll('[aria-controls]').forEach((el) => { el.setAttribute('aria-controls', el.getAttribute('aria-controls') + '-' + id) });
                this.spans[id] = span;
                this.$refs.grid.appendChild(col);
                return col;
            },
            addColumn() {
                let n = this.columns().length + 1;
                let id = 'spalte-' + n;
                while (this.columns().some((c) => c.dataset.column === id) || this.removed.includes(id)) { n++; id = 'spalte-' + n }
                this.newColumn(id, 4);
                this.save();
                this.status = this.msg('column_added');
            },
            removeColumn(col) {
                if (! col || this.columns().length < 2) { return }
                const id = col.dataset.column;
                this.widgetsIn(col).forEach((w) => this.$refs.catalog.appendChild(w));
                if (! col.dataset.dynamic && ! this.removed.includes(id)) { this.removed.push(id) }
                delete this.spans[id];
                col.remove();
                this.save();
                this.status = this.msg('column_removed');
            },
            refresh() { this.total = this.columns().length; this.hidden = [...this.$refs.catalog.querySelectorAll(':scope > [data-widget]')].map((w) => ({ id: w.dataset.widget, title: w.dataset.widgetTitle || w.dataset.widget })) },
            save() {
                this.refresh();
                const key = this.storageKey();
                const layout = { columns: {}, removed: [...this.removed], catalog: this.hidden.map((h) => h.id) };
                this.columns().forEach((col) => { layout.columns[col.dataset.column] = { span: this.spans[col.dataset.column], widgets: this.widgetsIn(col).map((w) => w.dataset.widget) } });
                {{-- Ohne name gilt das Layout bis zum Neuladen: im Speicher halten, damit es einen Livewire-Morph übersteht --}}
                this.memory = layout;
                if (key) { localStorage.setItem(key, JSON.stringify(layout)) }
            },
            reset() {
                const key = this.storageKey();
                if (key) { localStorage.removeItem(key) }
                location.reload();
            },
            setSpan(col, value) { this.spans[col.dataset.column] = value; this.save(); this.status = this.msg('column_width', { value }) },
            add(id) {
                const el = this.find(id);
                const col = this.columns()[0];
                if (! el || ! col) { return }
                col.appendChild(el);
                if (this.editing) { el.setAttribute('draggable', 'true') }
                this.addOpen = false;
                this.save();
                this.status = this.msg('widget_added', { title: el.dataset.widgetTitle || this.msg('widget') });
            },
            remove(el) {
                if (! el) { return }
                this.$refs.catalog.appendChild(el);
                this.save();
                this.status = this.msg('widget_removed', { title: el.dataset.widgetTitle || this.msg('widget') });
            },
            start(e) {
                const el = e.target.closest ? e.target.closest('[data-widget]') : null;
                if (! this.editing || ! el || el.parentNode === this.$refs.catalog) { return }
                this.dragging = el;
                e.dataTransfer.effectAllowed = 'move';
                e.dataTransfer.setData('text/plain', el.dataset.widget);
                requestAnimationFrame(() => { if (this.dragging === el) { el.setAttribute('data-dragging', 'true') } });
            },
            over(e) {
                if (! this.dragging) { return }
                const col = e.target.closest('[data-column]');
                if (! col) { return }
                e.preventDefault();
                const over = e.target.closest('[data-widget]');
                if (over && over !== this.dragging && over.parentNode === col) {
                    const a = over.getBoundingClientRect();
                    const after = e.clientY > a.top + a.height / 2;
                    const target = after ? over.nextElementSibling : over;
                    if (this.dragging.parentNode !== col || (target !== this.dragging && this.dragging.nextElementSibling !== target)) { col.insertBefore(this.dragging, target) }
                } else if (! over) {
                    const last = this.widgetsIn(col).filter((w) => w !== this.dragging).at(-1);
                    if (this.dragging.parentNode !== col && (! last || e.clientY > last.getBoundingClientRect().bottom)) { col.appendChild(this.dragging) }
                }
            },
            drop(e) { if (this.dragging) { e.preventDefault() } },
            end() {
                if (! this.dragging) { return }
                this.dragging.removeAttribute('data-dragging');
                this.dragging = null;
                this.save();
                this.status = 'Anordnung gespeichert';
            },
            key(e) {
                const grip = e.target.closest ? e.target.closest('[data-widget-grip]') : null;
                if (! grip || ! e.altKey || ! ['ArrowLeft', 'ArrowUp', 'ArrowRight', 'ArrowDown'].includes(e.key)) { return }
                e.preventDefault();
                const el = grip.closest('[data-widget]');
                const col = el.parentNode;
                if (e.key === 'ArrowUp' || e.key === 'ArrowDown') {
                    const other = e.key === 'ArrowUp' ? el.previousElementSibling : el.nextElementSibling;
                    if (! other || ! other.hasAttribute('data-widget')) { return }
                    col.insertBefore(el, e.key === 'ArrowUp' ? other : other.nextElementSibling);
                } else {
                    const cols = this.columns();
                    const to = cols[cols.indexOf(col) + (e.key === 'ArrowLeft' ? -1 : 1)];
                    if (! to) { return }
                    to.appendChild(el);
                }
                grip.focus();
                this.save();
                const column = el.parentNode;
                this.status = this.msg('widget_position', { title: el.dataset.widgetTitle || this.msg('widget'), column: this.columns().indexOf(column) + 1, position: this.widgetsIn(column).indexOf(el) + 1 });
            },
        }"
        x-on:dragstart="start($event)"
        x-on:dragover="over($event)"
        x-on:drop="drop($event)"
        x-on:dragend="end()"
        x-on:keydown="key($event)"
        x-on:keydown.escape="addOpen = false; openColumn = null"
    >
        <div class="milled-widget-board__bar">
            <div class="milled-widget-board__add" x-show="editing" x-cloak>
                <button type="button" class="milled-widget-board__reset" x-on:click="addOpen = ! addOpen" x-bind:aria-expanded="addOpen ? 'true' : 'false'" aria-expanded="false" aria-haspopup="true" x-bind:disabled="hidden.length === 0">
                    {{ __('milled::milled.widget.add') }} <span class="tabular-nums" x-text="hidden.length ? '(' + hidden.length + ')' : ''"></span>
                </button>
                <div class="milled-widget__edit-panel milled-widget-board__catalog" x-show="addOpen" x-cloak x-on:click.outside="addOpen = false" role="group" aria-label="{{ __('milled::milled.widget.available') }}">
                    <template x-for="item in hidden" x-bind:key="item.id">
                        <button type="button" x-on:click="add(item.id)" x-text="item.title"></button>
                    </template>
                </div>
            </div>
            <button type="button" class="milled-widget-board__reset" x-show="editing" x-cloak x-on:click="addColumn()">{{ __('milled::milled.kanban.add_column') }}</button>
            <button type="button" class="milled-widget-board__reset" x-show="editing" x-cloak x-on:click="reset()">{{ __('milled::milled.widget.reset') }}</button>
            <milled:switch :label="$label ?? __('milled::milled.kanban.customize')" x-bind:checked="editing" x-on:change="editing = $event.target.checked" />
        </div>
        <div x-ref="grid" data-editable x-bind:data-editing="editing ? 'true' : 'false'" data-editing="false" {{ $attributes->class('milled-widget-grid') }}>{{ $slot }}</div>
        <div x-ref="catalog" data-catalog hidden>{{ $catalog ?? '' }}</div>
        {{-- Vorlage für neue Spalten --}}
        <template x-ref="newColumn"><milled:widget-column name="neue-spalte" :span="4" /></template>
        <p class="milled-sr-only" aria-live="polite" x-text="status"></p>
    </div>
@else
    <div {{ $attributes->class('milled-widget-grid') }}>{{ $slot }}</div>
@endif

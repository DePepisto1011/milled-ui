{{--
    Milled – Widget Grid (12-Spalten-Raster für Widgets, auf Wunsch zum Anpassen)

    Was: Ordnet mehrere <milled:widget> in einem Raster mit zwölf Spalten an. Jedes Widget bestimmt mit span, wie viele
         Spalten es belegt (z. B. 8 und 4 nebeneinander, 6 und 6, 12 für die ganze Breite). Auf kleinen Bildschirmen steht
         jedes Widget in ganzer Breite.
    Anpassen: Mit editable erscheint über dem Raster der Schalter "Anpassen". Ist er an, zeigt jedes Widget oben rechts
              einen Griff (verschieben per Maus ziehen oder Alt + Pfeiltasten) und den Stift für die Breite (resizable).
              Reihenfolge und Breiten merkt sich der Browser (localStorage), wenn Raster und Widgets einen name haben.
    Warum: Ein Dashboard braucht überall denselben Abstand und dieselben Spalten; die Anordnung bleibt Sache der Nutzer.

    Props:
      editable  true = Schalter "Anpassen" mit Verschieben und Breite ändern (Standard: false)
      name      Kennung zum Merken der Reihenfolge im Browser (ohne name gilt sie bis zum Neuladen)
      label     Beschriftung des Schalters (Standard: Anpassen)
    Slots:
      default   die <milled:widget>-Einträge; für Verschieben brauchen sie einen eindeutigen name (andere Elemente belegen die ganze Breite)
--}}
@props(['editable' => false, 'name' => null, 'label' => 'Anpassen'])

@php
    $editable = filter_var($editable, FILTER_VALIDATE_BOOLEAN);
@endphp

@if ($editable)
    <div
        class="milled-widget-board"
        x-data="{
            editing: false,
            name: @js($name),
            status: '',
            dragging: null,
            get grid() { return this.$refs.grid },
            widgets() { return [...this.grid.querySelectorAll(':scope > [data-widget]')] },
            storageKey() { return this.name ? 'milled-widget-grid-' + this.name : null },
            init() {
                const key = this.storageKey();
                if (key) {
                    try {
                        const order = JSON.parse(localStorage.getItem(key) || '[]');
                        order.forEach((id) => {
                            const el = this.widgets().find((w) => w.dataset.widget === id);
                            if (el) { this.grid.appendChild(el) }
                        });
                    } catch (e) {}
                }
                this.$watch('editing', (on) => this.widgets().forEach((w) => on ? w.setAttribute('draggable', 'true') : w.removeAttribute('draggable')));
            },
            save() {
                const key = this.storageKey();
                if (key) { localStorage.setItem(key, JSON.stringify(this.widgets().map((w) => w.dataset.widget))) }
            },
            reset() {
                this.widgets().forEach((w) => { localStorage.removeItem('milled-widget-' + w.dataset.widget) });
                if (this.storageKey()) { localStorage.removeItem(this.storageKey()) }
                location.reload();
            },
            start(e) {
                const el = e.target.closest ? e.target.closest('[data-widget]') : null;
                if (! this.editing || ! el || el.parentNode !== this.grid) { return }
                this.dragging = el;
                e.dataTransfer.effectAllowed = 'move';
                e.dataTransfer.setData('text/plain', el.dataset.widget);
                requestAnimationFrame(() => el.setAttribute('data-dragging', 'true'));
            },
            over(e) {
                if (! this.dragging) { return }
                const over = e.target.closest('[data-widget]');
                if (! over || over === this.dragging || over.parentNode !== this.grid) { e.preventDefault(); return }
                e.preventDefault();
                const a = over.getBoundingClientRect();
                const b = this.dragging.getBoundingClientRect();
                const sameRow = Math.abs(a.top - b.top) < 8;
                const after = sameRow ? e.clientX > a.left + a.width / 2 : e.clientY > a.top + a.height / 2;
                const target = after ? over.nextElementSibling : over;
                if (target !== this.dragging && this.dragging.nextElementSibling !== target) { this.grid.insertBefore(this.dragging, target) }
            },
            drop(e) { if (this.dragging) { e.preventDefault() } },
            end() {
                if (! this.dragging) { return }
                this.dragging.removeAttribute('data-dragging');
                this.dragging = null;
                this.save();
                this.status = 'Reihenfolge gespeichert';
            },
            key(e) {
                const grip = e.target.closest ? e.target.closest('[data-widget-grip]') : null;
                if (! grip || ! e.altKey || ! ['ArrowLeft', 'ArrowUp', 'ArrowRight', 'ArrowDown'].includes(e.key)) { return }
                e.preventDefault();
                const el = grip.closest('[data-widget]');
                const back = e.key === 'ArrowLeft' || e.key === 'ArrowUp';
                const other = back ? el.previousElementSibling : el.nextElementSibling;
                if (! other || ! other.hasAttribute('data-widget')) { return }
                this.grid.insertBefore(el, back ? other : other.nextElementSibling);
                grip.focus();
                this.save();
                this.status = (el.querySelector('h2, h3, h4')?.textContent.trim() || 'Widget') + ' an Position ' + (this.widgets().indexOf(el) + 1) + ' von ' + this.widgets().length;
            },
        }"
        x-on:dragstart="start($event)"
        x-on:dragover="over($event)"
        x-on:drop="drop($event)"
        x-on:dragend="end()"
        x-on:keydown="key($event)"
    >
        <div class="milled-widget-board__bar">
            <button type="button" role="switch" class="milled-widget-board__switch" x-on:click="editing = ! editing" x-bind:aria-checked="editing ? 'true' : 'false'" aria-checked="false">
                <span class="milled-widget-board__track" aria-hidden="true"></span>
                <span>{{ $label }}</span>
            </button>
            <p class="milled-widget-board__hint" x-show="editing" x-cloak>Widgets ziehen zum Sortieren, mit dem Stift die Breite wählen.</p>
            <button type="button" class="milled-widget-board__reset" x-show="editing" x-cloak x-on:click="reset()">Zurücksetzen</button>
        </div>
        <div x-ref="grid" data-editable x-bind:data-editing="editing ? 'true' : 'false'" data-editing="false" {{ $attributes->class('milled-widget-grid') }}>{{ $slot }}</div>
        <p class="milled-sr-only" aria-live="polite" x-text="status"></p>
    </div>
@else
    <div {{ $attributes->class('milled-widget-grid') }}>{{ $slot }}</div>
@endif

{{--
    Milled – Widget Column (Spalte im Widget-Raster, mehrere Widgets übereinander)

    Was: Eine Spalte im 12-Spalten-Raster eines <milled:widget-grid>. Darin stapeln sich beliebig viele Widgets. Im Anpassen-Modus
         (editable am Raster) zeigt die Spalte oben eine Leiste mit dem Stift für ihre Breite; Widgets lassen sich per Ziehen
         in andere Spalten verschieben. In einem schmalen Raster (unter 40 rem) steht jede Spalte in ganzer Breite, unabhängig von der Bildschirmbreite.
    Warum: Mehrere Widgets in einer Spalte (z. B. rechts Geräte und Herkunft untereinander) und eine Breite je Spalte statt je Widget.

    Props:
      name    Eindeutige Kennung der Spalte (Pflicht im Raster zum Anpassen: darunter wird Breite und Inhalt gemerkt)
      span    Breite in Spalten von 12 (Standard: 12)
      spans   Liste der wählbaren Breiten (Standard: [3, 4, 6, 8, 9, 12])
      key     wire:key der Spalte (in @foreach z. B. :key="$column->getKey()"); ohne key gilt milled-widget-column-{name}
      label   Beschriftung der Leiste im Anpassen-Modus (Standard: Spalte)
    Slots:
      default  die <milled:widget>-Einträge

    Livewire: Mit name bekommt die Spalte einen festen wire:key (milled-widget-column-{name}), außer es ist schon ein eigener gesetzt.
--}}
@props(['name' => null, 'span' => 12, 'spans' => [3, 4, 6, 8, 9, 12], 'label' => null, 'key' => null])

@php
    $span = min(12, max(1, (int) $span));
    $spans = collect((array) $spans)->map(fn ($s) => (int) $s)->filter(fn (int $s) => $s >= 1 && $s <= 12)->unique()->sort()->values()->all() ?: [12];
    $id = \Milled\Milled::id('column', $attributes);
    // wire:key: eigener wire:key vor Prop key vor dem aus name abgeleiteten (ARCHITECTURE-CONTRACT 6.4)
    if (! $attributes->has('wire:key') && (string) $key !== '') {
        $attributes = $attributes->merge(['wire:key' => (string) $key]);
    } elseif (! $attributes->has('wire:key') && (string) $name !== '') {
        $attributes = $attributes->merge(['wire:key' => 'milled-widget-column-'.$name]);
    }
@endphp

<div
    {{ $attributes->class('milled-widget-column') }}
    data-column="{{ $name ?? $id }}"
    data-span="{{ $span }}"
    data-empty-text="{{ __('milled::milled.widget.drop_here') }}"
    style="--milled-span: {{ $span }}"
    x-bind:style="typeof spans === 'undefined' ? '--milled-span: {{ $span }}' : '--milled-span: ' + (spans[$el.dataset.column] ?? {{ $span }})"
>
    <div class="milled-widget-column__bar" x-on:click.outside="typeof openColumn !== 'undefined' && openColumn === $el.parentNode.dataset.column && (openColumn = null)">
        <span class="milled-widget-column__label">{{ $label ?? __('milled::milled.widget.column') }} <span class="milled-widget__count" x-text="typeof spans === 'undefined' ? '' : '· ' + (spans[$el.closest('[data-column]').dataset.column] ?? {{ $span }}) + @js(' '.__('milled::milled.widget.of_twelve'))"></span></span>
        <div class="milled-widget-column__tools">
        <button type="button" class="milled-widget__remove milled-widget-column__remove" x-on:click="typeof removeColumn === 'function' && removeColumn($el.closest('[data-column]'))" x-bind:disabled="typeof total !== 'undefined' && total < 2" aria-label="{{ __('milled::milled.widget.remove_column') }}" title="{{ __('milled::milled.widget.remove_column_title') }}">
            <milled:icon name="x-mark" class="milled-widget__edit-icon" />
        </button>
        <div class="milled-widget__edit">
            <button type="button" class="milled-widget__edit-btn" x-on:click="openColumn = openColumn === $el.closest('[data-column]').dataset.column ? null : $el.closest('[data-column]').dataset.column" aria-label="{{ __('milled::milled.widget.change_column_width') }}" title="{{ __('milled::milled.widget.change_column_width') }}" aria-controls="{{ $id }}-breite" aria-expanded="false" x-bind:aria-expanded="typeof openColumn !== 'undefined' && openColumn === $el.closest('[data-column]').dataset.column ? 'true' : 'false'">
                <milled:icon name="pencil-square" class="milled-widget__edit-icon" />
            </button>
            <div id="{{ $id }}-breite" class="milled-widget__edit-panel milled-panel" x-cloak x-show="typeof openColumn !== 'undefined' && openColumn === $el.closest('[data-column]').dataset.column" role="group" aria-label="{{ __('milled::milled.widget.column_width_in_columns') }}">
                <p class="milled-widget__edit-title">{{ __('milled::milled.widget.width') }} <span class="milled-widget__count" x-text="typeof spans === 'undefined' ? '' : (spans[$el.closest('[data-column]').dataset.column] ?? {{ $span }}) + @js(' '.__('milled::milled.widget.of_twelve'))"></span></p>
                <div class="milled-widget__edit-bar" aria-hidden="true">
                    @for ($i = 1; $i <= 12; $i++)<span x-bind:data-on="typeof spans !== 'undefined' && {{ $i }} <= (spans[$el.closest('[data-column]').dataset.column] ?? {{ $span }}) ? 'true' : 'false'"></span>@endfor
                </div>
                <div class="milled-widget__edit-options">
                    @foreach ($spans as $option)
                        <button type="button" x-on:click="typeof setSpan === 'function' && setSpan($el.closest('[data-column]'), {{ $option }})" x-bind:aria-pressed="typeof spans !== 'undefined' && (spans[$el.closest('[data-column]').dataset.column] ?? {{ $span }}) === {{ $option }} ? 'true' : 'false'" aria-pressed="false">{{ $option }}</button>
                    @endforeach
                </div>
            </div>
        </div>
        </div>
    </div>
    {{ $slot }}
</div>

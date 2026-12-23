{{--
    Milled - Action Bar (schwebende Leiste für Aktionen zu einer Auswahl)

    Was: Eine kleine Leiste am unteren Rand mit Zähler ("3 ausgewählt"), Aktionen und einem Knopf "Auswahl aufheben". Sie blendet ein,
         sobald etwas gewählt ist, und aus, wenn nichts mehr gewählt ist.
    Warum: Sammelaktionen gehören zur Auswahl, nicht in die Kopfzeile. Mit table hört die Leiste auf die Auswahl einer
           <milled:table selectable id="…"> (Ereignis milled-table-selection); Esc in der Leiste hebt die Auswahl auf (abschaltbar mit
           escape-clears). Verschwindet die Leiste, während der Fokus in ihr liegt, springt er zurück zur Tabelle. Ohne table steuerst
           du sie mit open oder dem Ereignis milled-action-bar { name, open }; ihren Zustand meldet sie mit milled-action-bar-state { name, open }.
           Die Leiste ist eine Werkzeugleiste (role="toolbar") mit einem Tab-Stopp: Pfeil links/rechts, Pos1 und Ende wechseln zwischen
           den Knöpfen, Tab verlässt die Leiste (Roving-Tabindex, Befund C3-53). Unter 640 px werden Beschriftungen (Klasse milled-action-bar__label)
           nur noch für Screenreader gezeigt: Knöpfe schrumpfen zu Icons. Die Anzahl wird in einer festen Live-Region angesagt.

    Props:
      table          id der Tabelle, auf deren Auswahl die Leiste hört
      name           Name der Leiste: Auslöser (<milled:action-bar-trigger name="…">) und das Ereignis milled-action-bar { name, open } finden sie damit (ohne table); die Leiste hat dann die id milled-action-bar-{name}
      open           true = anfangs sichtbar (Standard: false; mit table entscheidet die Auswahl)
      label          Zugänglicher Name der Leiste (Standard: "Aktionen")
      placement      fixed | inline: fixed hängt am unteren Fensterrand, inline steht im Fluss der Seite (Standard: fixed)
      clearable      false = ohne Knopf "Auswahl aufheben" (Standard: true, nur mit table)
      escape-clears  false = Esc in der Leiste hebt die Auswahl nicht auf (Standard: true, nur mit table)
    Slots:
      prefix   vorderer Teil statt "3 ausgewählt", z. B. ein Zähler
      default  die Aktionen (Knöpfe); Text in <span class="milled-action-bar__label"> wird auf kleinen Bildschirmen ausgeblendet
      suffix   hinterer Teil statt "Auswahl aufheben"
--}}
@props(['table' => null, 'name' => null, 'open' => false, 'label' => null, 'placement' => 'fixed', 'clearable' => true, 'escapeClears' => true])

@php
    $placement = $placement === 'inline' ? 'inline' : 'fixed';
    $open = \Milled\Props::bool($open);
    $clearable = \Milled\Props::bool($clearable);
    $escapeClears = \Milled\Props::bool($escapeClears);
    $showCount = ! isset($prefix) && $table;
    $showClear = ! isset($suffix) && $table && $clearable;
    // Feste id aus dem Namen für aria-controls am Auslöser; ein eigenes id-Attribut hat Vorrang
    $slug = \Illuminate\Support\Str::slug((string) $name);
    $barId = $attributes->get('id') ?: ($slug !== '' ? 'milled-action-bar-'.$slug : null);
@endphp

{{-- Die Wurzel bleibt immer im DOM (Live-Region für die Anzahl, C3-57); ein- und ausgeblendet wird nur die Leiste darin.
     wire:ignore.self an der Leiste: ein Livewire-Update setzt ihren Anzeigezustand nicht zurück (C3-58). --}}
<div
    {{ $attributes->except('id')->class(['milled-action-bar', "milled-action-bar--{$placement}"]) }}
    @if ($barId) id="{{ $barId }}" @endif
    x-data="milledActionBar(@js(['table' => $table, 'name' => $name, 'open' => $open]))"
    x-on:milled-table-selection.window="onSelection($event.detail)"
    x-on:milled-action-bar.window="onToggle($event.detail)"
>
    @if ($showCount)
        <p class="milled-sr-only" role="status" aria-live="polite" aria-atomic="true" x-text="count > 0 ? @js(__('milled::milled.action_bar.selected')).replace(':count', count) : ''"></p>
    @endif
    <div
        class="milled-action-bar__wrapper"
        role="toolbar"
        aria-label="{{ $label ?? __('milled::milled.action_bar.label') }}"
        wire:ignore.self
        x-show="open"
        x-cloak
        data-open="{{ $open ? 'true' : 'false' }}"
        x-bind:data-open="open ? 'true' : 'false'"
        x-transition:enter="milled-action-bar--enter"
        x-transition:enter-start="milled-action-bar--out"
        x-transition:enter-end="milled-action-bar--in"
        x-transition:leave="milled-action-bar--leave"
        x-transition:leave-start="milled-action-bar--in"
        x-transition:leave-end="milled-action-bar--out"
        @if ($table && $escapeClears) x-on:keydown.escape="clear()" @endif
        x-on:focusin="onFocus($event)"
        x-on:keydown.arrow-right.prevent="step($event, 1)"
        x-on:keydown.arrow-left.prevent="step($event, -1)"
        x-on:keydown.home.prevent="step($event, 'first')"
        x-on:keydown.end.prevent="step($event, 'last')"
    >
        @if (isset($prefix) || $showCount)
            <div class="milled-action-bar__prefix">
                @isset($prefix){{ $prefix }}@else
                    {{-- Sichtbar: Zähler und Beschriftung ohne Platzhalter (eigener Schlüssel, damit Sprachen mit :count mitten im Satz stimmen) --}}
                    <span class="milled-action-bar__selected" aria-hidden="true"><span class="milled-action-bar__count" x-text="count"></span> <span class="milled-action-bar__label">{{ __('milled::milled.action_bar.selected_label') }}</span></span>
                @endisset
            </div>
            <span class="milled-action-bar__separator" aria-hidden="true"></span>
        @endif
        <div class="milled-action-bar__content">{{ $slot }}</div>
        @if (isset($suffix) || $showClear)
            <span class="milled-action-bar__separator" aria-hidden="true"></span>
            <div class="milled-action-bar__suffix">
                @isset($suffix){{ $suffix }}@else
                    <milled:close-button size="sm" label="{{ __('milled::milled.action_bar.clear') }}" x-on:click="clear()" />
                @endisset
            </div>
        @endif
    </div>
</div>

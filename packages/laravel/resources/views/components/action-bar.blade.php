{{--
    Milled - Action Bar (schwebende Leiste für Aktionen zu einer Auswahl)

    Was: Eine kleine Leiste am unteren Rand mit Zähler ("3 ausgewählt"), Aktionen und einem Knopf "Auswahl aufheben". Sie blendet ein,
         sobald etwas gewählt ist, und aus, wenn nichts mehr gewählt ist.
    Warum: Sammelaktionen gehören zur Auswahl, nicht in die Kopfzeile. Mit table hört die Leiste auf die Auswahl einer
           <milled:table selectable id="…"> (Ereignis milled-table-selection); Esc in der Leiste hebt die Auswahl auf. Ohne table steuerst
           du sie mit open oder dem Ereignis milled-action-bar { name, open }. Unter 640 px werden Beschriftungen (Klasse milled-action-bar__label)
           nur noch für Screenreader gezeigt: Knöpfe schrumpfen zu Icons.

    Props:
      table      id der Tabelle, auf deren Auswahl die Leiste hört
      name       Name der Leiste: Auslöser (<milled:action-bar-trigger name="…">) und das Ereignis milled-action-bar { name, open } finden sie damit (ohne table)
      open       true = anfangs sichtbar (Standard: false; mit table entscheidet die Auswahl)
      label      Zugänglicher Name der Leiste (Standard: "Aktionen")
      placement  fixed | inline: fixed hängt am unteren Fensterrand, inline steht im Fluss der Seite (Standard: fixed)
      clearable  false = ohne Knopf "Auswahl aufheben" (Standard: true, nur mit table)
    Slots:
      prefix   vorderer Teil statt "3 ausgewählt", z. B. ein Zähler
      default  die Aktionen (Knöpfe); Text in <span class="milled-action-bar__label"> wird auf kleinen Bildschirmen ausgeblendet
      suffix   hinterer Teil statt "Auswahl aufheben"
--}}
@props(['table' => null, 'name' => null, 'open' => false, 'label' => null, 'placement' => 'fixed', 'clearable' => true])

@php
    $placement = $placement === 'inline' ? 'inline' : 'fixed';
    $open = filter_var($open, FILTER_VALIDATE_BOOLEAN);
    $clearable = filter_var($clearable, FILTER_VALIDATE_BOOLEAN);
    $showCount = ! isset($prefix) && $table;
    $showClear = ! isset($suffix) && $table && $clearable;
@endphp

<div
    {{ $attributes->class(['milled-action-bar', "milled-action-bar--{$placement}"]) }}
    x-data="milledActionBar(@js(['table' => $table, 'name' => $name, 'open' => $open]))"
    x-show="open"
    x-cloak
    @unless ($open) style="display: none" @endunless
    x-transition:enter="transition ease-out duration-200"
    x-transition:enter-start="opacity-0 translate-y-3"
    x-transition:enter-end="opacity-100 translate-y-0"
    x-transition:leave="transition ease-in duration-150"
    x-transition:leave-start="opacity-100 translate-y-0"
    x-transition:leave-end="opacity-0 translate-y-3"
    x-on:milled-table-selection.window="onSelection($event.detail)"
    x-on:milled-action-bar.window="onToggle($event.detail)"
>
    <div class="milled-action-bar__wrapper" role="toolbar" aria-label="{{ $label ?? __('milled::milled.action_bar.label') }}" x-on:keydown.escape="clear()">
        @if (isset($prefix) || $showCount)
            <div class="milled-action-bar__prefix">
                @isset($prefix){{ $prefix }}@else
                    <span class="milled-action-bar__selected" aria-live="polite"><span class="milled-action-bar__count" x-text="count"></span> <span class="milled-action-bar__label" x-text="@js(trim(str_replace(':count', '', __('milled::milled.action_bar.selected'))))"></span></span>
                @endisset
            </div>
            <span class="milled-action-bar__separator" aria-hidden="true"></span>
        @endif
        <div class="milled-action-bar__content">{{ $slot }}</div>
        @if (isset($suffix) || $showClear)
            <span class="milled-action-bar__separator" aria-hidden="true"></span>
            <div class="milled-action-bar__suffix">
                @isset($suffix){{ $suffix }}@else
                    <button type="button" class="milled-btn milled-btn--ghost milled-btn--sm milled-btn--icon" aria-label="{{ __('milled::milled.action_bar.clear') }}" x-on:click="clear()"><milled:icon name="x-mark" class="size-4" /></button>
                @endisset
            </div>
        @endif
    </div>
</div>

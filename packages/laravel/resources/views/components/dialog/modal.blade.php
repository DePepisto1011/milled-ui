{{--
    Milled – Modal (Dialogfenster)

    Öffnen:    <button x-data x-on:click="$dispatch('milled-modal-open', 'name')">
    Schließen: $dispatch('milled-modal-close', 'name')  oder Esc / Klick auf den Hintergrund / Schließen-Knopf

    Zustand binden: wire:model="zeigeModal" oder x-model="offen" am Modal; beim Schließen wird das Ereignis "close" ausgelöst.
    Attribute für Alpine/Livewire (wire:*, x-*, @*) landen am äußeren Element, alle anderen am Dialog.

    Props:
      name         eindeutiger Name (wird zum Öffnen gebraucht)
      title        Überschrift
      description  Untertitel
      size         sm | md | lg (Standard: md)
      closeable    false = nicht per Klick auf den Hintergrund/Esc schließbar (z. B. Pflicht-Dialog)
    Slots: Standard = Inhalt, "footer" = Aktionen unten.

    Slots:
      default  Inhalt des Dialogs
      footer  Aktionen unten
--}}
@props(['name', 'title' => null, 'description' => null, 'size' => 'md', 'closeable' => true])

@php
    $size = in_array($size, ['sm', 'md', 'lg'], true) ? $size : 'md';
    $titleId = 'milled-modal-'.$name.'-title';
@endphp

@php
    // Attribute für Alpine und Livewire (x-model, wire:model, x-on:close …) gehören an das äußere Element, alles andere an den Dialog
    $outer = $attributes->filter(fn ($value, $key) => preg_match('/^(wire:|x-|@|:)/', $key));
    $inner = $attributes->filter(fn ($value, $key) => ! preg_match('/^(wire:|x-|@|:)/', $key));
@endphp

<div
    x-data="milledOverlay({ name: @js($name) })"
    x-modelable="open"
    {{ $outer }}
    x-on:milled-modal-open.window="onOpen($event)"
    x-on:milled-modal-close.window="onClose($event)"
    @if ($closeable) x-on:keydown.escape.window="open && hide()" @endif
>
    <div x-show="open" x-cloak x-transition.opacity.duration.150ms class="milled-overlay" @if ($closeable) x-on:click.self="hide()" @endif>
        <div
            x-ref="dialog"
            role="dialog"
            aria-modal="true"
            @if ($title) aria-labelledby="{{ $titleId }}" @endif
            @if ($description) aria-describedby="{{ $titleId }}-desc" @endif
            tabindex="-1"
            x-on:keydown="trap($event)"
            {{ $inner->class(['milled-dialog', "milled-dialog--{$size}"]) }}
        >
            @if ($title || $description || $closeable)
                <div class="milled-dialog__header">
                    <div>
                        @if ($title)<h2 id="{{ $titleId }}" class="milled-dialog__title">{{ $title }}</h2>@endif
                        @if ($description)<p id="{{ $titleId }}-desc" class="milled-dialog__description">{{ $description }}</p>@endif
                    </div>
                    @if ($closeable)
                        <button type="button" class="milled-btn milled-btn--ghost milled-btn--sm milled-btn--icon" aria-label="{{ __('milled::milled.common.close') }}" x-on:click="hide()">
                            <milled:icon name="x-mark" class="size-4" />
                        </button>
                    @endif
                </div>
            @endif
            <div class="milled-dialog__body">{{ $slot }}</div>
            @isset($footer)
                <div class="milled-dialog__footer">{{ $footer }}</div>
            @endisset
        </div>
    </div>
</div>

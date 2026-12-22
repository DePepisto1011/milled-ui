{{--
    Milled – Modal (Dialogfenster)

    Öffnen:    <milled:modal-trigger name="name"><milled:button>Öffnen</milled:button></milled:modal-trigger>
    Schließen: <milled:modal-close> um einen Knopf im Fenster, Esc, Klick auf den Hintergrund oder der Schließen-Knopf; aus PHP/JavaScript mit dem Ereignis milled-close

    Zustand binden: wire:model="zeigeModal" oder x-model="offen" am Modal; beim Schließen wird das Ereignis "close" ausgelöst.
    Attribute für Alpine/Livewire (wire:*, x-*, @*) landen am äußeren Element, alle anderen am Dialog.

    Props:
      name         eindeutiger Name (wird zum Öffnen gebraucht)
      title        Überschrift
      description  Untertitel
      size         sm | md | lg (Standard: md)
      closeable    false = nicht per Klick auf den Hintergrund/Esc schließbar (z. B. Pflicht-Dialog)
      teleport     body | #id | .klasse | false: wohin der Overlay im Dokument verschoben wird (Standard: body). Am Ende des body wirken weder transform, filter,
                   overflow noch z-index der Umgebung auf ihn; false lässt ihn an Ort und Stelle (z. B. in einer Vorschau mit eigenem Preset)
    Slots: Standard = Inhalt, "footer" = Aktionen unten.

    Slots:
      default  Inhalt des Dialogs
      footer  Aktionen unten
--}}
@props(['name', 'title' => null, 'description' => null, 'size' => 'md', 'closeable' => true, 'teleport' => 'body'])

@php
    $size = in_array($size, ['sm', 'md', 'lg'], true) ? $size : 'md';
    $titleId = 'milled-modal-'.$name.'-title';
    // Wohin der Overlay verschoben wird (Alpine x-teleport): nur body, #id oder .klasse; false = an Ort und Stelle
    $teleportTarget = in_array($teleport, [false, 'false', '0', 0, null, ''], true) ? null : (preg_match('/^(body|[#.][A-Za-z][\w-]*)$/', (string) $teleport) ? (string) $teleport : 'body');
    $teleportOpen = $teleportTarget ? '<template x-teleport="'.e($teleportTarget).'">' : '';
    $teleportClose = $teleportTarget ? '</template>' : '';
@endphp

@php
    // Attribute für Alpine und Livewire (x-model, wire:model, x-on:close …) gehören an das äußere Element, alles andere an den Dialog
    $outer = $attributes->filter(fn ($value, $key) => preg_match('/^(wire:|x-|@|:)/', $key));
    $inner = $attributes->filter(fn ($value, $key) => ! preg_match('/^(wire:|x-|@|:)/', $key));
@endphp

<div
    x-data="milledOverlay({ name: @js($name), type: 'modal', closeable: @js((bool) $closeable) })"
    x-modelable="open"
    {{ $outer }}
    x-on:milled-modal-open.window="onOpen($event)"
    x-on:milled-open.window="onOpen($event)"
    x-on:milled-modal-close.window="onClose($event)"
    x-on:milled-close.window="onClose($event)"
>
    {{-- Esc schließt über den Overlay-Kern (nur das oberste Overlay), der Hintergrund ebenso --}}
    {!! $teleportOpen !!}
    <div x-ref="backdrop" x-show="open" x-cloak x-transition.opacity.duration.150ms class="milled-overlay" @if ($closeable) x-on:click.self="outside($event)" @endif>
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
                        <milled:close-button label="{{ __('milled::milled.common.close') }}" x-on:click="hide()" />
                    @endif
                </div>
            @endif
            <div class="milled-dialog__body milled-scroll-fade" x-data="milledScrollFade">{{ $slot }}</div>
            @isset($footer)
                <div class="milled-dialog__footer">{{ $footer }}</div>
            @endisset
        </div>
    </div>
    {!! $teleportClose !!}
</div>

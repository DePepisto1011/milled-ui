{{--
    Milled - Accordion-Eintrag

    Props:
      id     eindeutige Kennung innerhalb des Accordions
      title  Überschrift (der klickbare Teil)
      icon   Name eines Icons, das vor dem Titel steht (optional, z. B. "bolt")
      open   true = beim Laden geöffnet
    Das Symbol rechts (Pfeil, Plus/Minus oder keins) und die Ebene der Überschrift bestimmt das umgebende
    <milled:accordion indicator="…" level="…">.
    IDs: {accordion-id}-{id} und {accordion-id}-panel-{id}; den Platzhalter __milled-accordion-id__ ersetzt <milled:accordion>.
--}}
@aware(['indicator' => 'chevron', 'level' => 3])
@props(['id', 'title', 'icon' => null, 'open' => false])

@php
    $indicator = in_array($indicator, ['chevron', 'plus', 'none'], true) ? $indicator : 'chevron';
    $heading = min(6, max(2, (int) $level));
    $isOpen = \Milled\Props::bool($open);
@endphp

<div
    @class(['milled-accordion__item', 'milled-accordion__item--open' => $isOpen])
    x-bind:class="{ 'milled-accordion__item--open': isOpen(@js($id)) }"
    @if ($isOpen) data-milled-accordion-open="{{ $id }}" @endif
>
    <h{{ $heading }} class="milled-accordion__heading">
        <button
            type="button"
            class="milled-accordion__trigger"
            id="__milled-accordion-id__-{{ $id }}"
            aria-controls="__milled-accordion-id__-panel-{{ $id }}"
            aria-expanded="{{ $isOpen ? 'true' : 'false' }}"
            x-bind:aria-expanded="isOpen(@js($id)) ? 'true' : 'false'"
            x-on:click="toggle(@js($id))"
        >
            @if ($icon)<milled:icon :name="$icon" class="milled-accordion__lead" />@endif
            <span class="milled-accordion__title">{{ $title }}</span>
            @if ($indicator === 'chevron')
                <milled:icon name="chevron-down" class="milled-accordion__chevron" />
            @elseif ($indicator === 'plus')
                {{-- Plus und Minus liegen beide im HTML; das CSS blendet je nach Zustand (geöffnet oder nicht) eines aus --}}
                <span class="milled-accordion__plusminus">
                    <milled:icon name="plus" class="milled-accordion__plus" />
                    <milled:icon name="minus" class="milled-accordion__minus" />
                </span>
            @endif
        </button>
    </h{{ $heading }}>
    <div class="milled-accordion__panel" id="__milled-accordion-id__-panel-{{ $id }}" @unless ($isOpen) inert @endunless x-bind:inert="!isOpen(@js($id))">
        <div class="milled-accordion__inner">
            <div class="milled-accordion__content">{{ $slot }}</div>
        </div>
    </div>
</div>

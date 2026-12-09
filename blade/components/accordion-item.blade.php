{{--
    Milled – Accordion-Eintrag

    Props:
      id     eindeutige Kennung innerhalb des Accordions
      title  Überschrift (der klickbare Teil)
      icon   Name eines Icons, das vor dem Titel steht (optional, z. B. "bolt")
      open   true = beim Laden geöffnet
    Das Symbol rechts (Pfeil, Plus/Minus oder keins) bestimmt das umgebende <x-milled::accordion indicator="…">.
--}}
@aware(['indicator' => 'chevron'])
@props(['id', 'title', 'icon' => null, 'open' => false])

@php
    $indicator = in_array($indicator, ['chevron', 'plus', 'none'], true) ? $indicator : 'chevron';
@endphp

<div
    class="milled-accordion__item"
    x-bind:class="{ 'milled-accordion__item--open': isOpen(@js($id)) }"
    @if ($open) x-init="isOpen(@js($id)) || toggle(@js($id))" @endif
>
    <h3>
        <button
            type="button"
            class="milled-accordion__trigger"
            id="milled-acc-{{ $id }}"
            aria-controls="milled-acc-panel-{{ $id }}"
            x-bind:aria-expanded="isOpen(@js($id))"
            x-on:click="toggle(@js($id))"
        >
            @if ($icon)<x-milled::icon :name="$icon" class="milled-accordion__lead" />@endif
            <span class="milled-accordion__title">{{ $title }}</span>
            @if ($indicator === 'chevron')
                <x-milled::icon name="chevron-down" class="milled-accordion__chevron" />
            @elseif ($indicator === 'plus')
                {{-- Plus und Minus liegen beide im HTML; das CSS blendet je nach Zustand (geöffnet oder nicht) eines aus --}}
                <span class="milled-accordion__plusminus">
                    <x-milled::icon name="plus" class="milled-accordion__plus" />
                    <x-milled::icon name="minus" class="milled-accordion__minus" />
                </span>
            @endif
        </button>
    </h3>
    <div class="milled-accordion__panel" id="milled-acc-panel-{{ $id }}" role="region" aria-labelledby="milled-acc-{{ $id }}" x-bind:inert="!isOpen(@js($id))">
        <div class="milled-accordion__inner">
            <div class="milled-accordion__content">{{ $slot }}</div>
        </div>
    </div>
</div>

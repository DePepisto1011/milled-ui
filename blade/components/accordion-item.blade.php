{{--
    Milled – Accordion-Eintrag

    Props:
      id     eindeutige Kennung innerhalb des Accordions
      title  Überschrift (der klickbare Teil)
      open   true = beim Laden geöffnet
--}}
@props(['id', 'title', 'open' => false])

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
            <span>{{ $title }}</span>
            <x-milled::icon name="chevron-down" class="milled-accordion__chevron" />
        </button>
    </h3>
    <div class="milled-accordion__panel" id="milled-acc-panel-{{ $id }}" role="region" aria-labelledby="milled-acc-{{ $id }}" x-bind:inert="!isOpen(@js($id))">
        <div class="milled-accordion__inner">
            <div class="milled-accordion__content">{{ $slot }}</div>
        </div>
    </div>
</div>

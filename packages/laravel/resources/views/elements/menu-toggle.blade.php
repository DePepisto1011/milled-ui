{{--
    Milled – Menu Toggle (Knopf zum Öffnen und Schließen eines Menüs)

    Was: Ein runder Knopf mit animiertem Symbol, das beim Öffnen zum Kreuz wird. Drei Symbole: zwei Striche, drei Striche
         oder Punkte. Der Knopf verwaltet seinen Zustand selbst (aria-expanded, Beschriftung "Menü öffnen"/"Menü schließen");
         mit x-model lässt er sich an das Menü koppeln (sein eigener Zustand heißt milledOpen, damit er nicht mit einem Namen wie open in der Umgebung zusammenstößt).
    Warum: Der Menü-Knopf der Kopfzeile ist ein eigenes Element, damit er auch außerhalb des Site-Headers dasselbe Verhalten
           und denselben Zustand hat (Drawer, Sidebar, eigene Menüs).

    Aufbau (Disclosure-Muster: Knopf mit aria-expanded und aria-controls, das Menü ist eine beschriftete Navigation):
      <div x-data="{ offen: false }">
          <milled:menu-toggle icon="two-lines" x-model="offen" controls="mein-menue" />
          <template x-teleport="body">
              <nav id="mein-menue" aria-label="Hauptmenü" x-show="offen" x-cloak class="fixed inset-x-4 top-20 z-50">…</nav>
          </template>
      </div>
    Ein Menü, das über anderen Inhalten liegt, gehört mit x-teleport ans Ende des body: so wirken weder overflow noch z-index
    der Umgebung auf es. Der Knopf schließt mit Esc (auch wenn der Fokus im Menü liegt) und holt den Fokus zurück.

    Props:
      icon      three-lines | two-lines | dots: Symbol des Knopfs (Standard: three-lines)
      variant   ghost | primary | accent | secondary | outline: Aussehen des Knopfs wie bei <milled:button> (Standard: ghost)
      size      xs | sm | md | lg | xl: Größe des Knopfs (Standard: md); das Symbol folgt der Größe (12/16/16/20/20 px)
      open      true = anfangs geöffnet (Standard: false)
      controls  id des Menüs, das der Knopf steuert (aria-controls, optional)
      label     Zugänglicher Name im geschlossenen Zustand (Standard: Menü öffnen)
      label-open  Zugänglicher Name im geöffneten Zustand (Standard: Menü schließen)
--}}
@props(['icon' => 'three-lines', 'variant' => 'ghost', 'size' => 'md', 'open' => false, 'controls' => null, 'label' => null, 'labelOpen' => null])

@php
    $icon = in_array($icon, ['three-lines', 'two-lines', 'dots'], true) ? $icon : 'three-lines';
    $variant = in_array($variant, ['ghost', 'primary', 'accent', 'secondary', 'outline'], true) ? $variant : 'ghost';
    $size = in_array($size, ['xs', 'sm', 'md', 'lg', 'xl'], true) ? $size : 'md';
    $label ??= __('milled::milled.common.open_menu');
    $labelOpen ??= __('milled::milled.common.close_menu');
    $open = \Milled\Props::bool($open);
@endphp

{{-- Esc schließt nur, wenn der Fokus im Knopf oder im gesteuerten Menü liegt (Befund C1-31): ein Esc für einen Dialog woanders
     holt den Fokus nicht zum Menü-Knopf --}}
<button
    type="button"
    x-data="{ milledOpen: @js($open) }"
    x-modelable="milledOpen"
    x-on:click="milledOpen = !milledOpen"
    x-on:keydown.escape.window="if (milledOpen && ! $event.defaultPrevented && ($el.contains(document.activeElement) || document.getElementById(@js((string) $controls))?.contains(document.activeElement))) { $event.preventDefault(); $event.stopPropagation(); milledOpen = false; $el.focus() }"
    x-bind:aria-expanded="milledOpen ? 'true' : 'false'"
    x-bind:aria-label="milledOpen ? @js($labelOpen) : @js($label)"
    x-bind:data-open="milledOpen ? 'true' : 'false'"
    aria-expanded="{{ $open ? 'true' : 'false' }}"
    aria-label="{{ $open ? $labelOpen : $label }}"
    data-open="{{ $open ? 'true' : 'false' }}"
    @if ($controls) aria-controls="{{ $controls }}" @endif
    {{ $attributes->class(['milled-btn', "milled-btn--{$variant}", 'milled-btn--icon', "milled-btn--{$size}", 'milled-menu-toggle', "milled-menu-toggle--{$icon}"]) }}
>
    <span class="milled-menu-toggle__icon" aria-hidden="true">
        @if ($icon === 'dots')
            <span class="milled-menu-toggle__dot"></span>
            <span class="milled-menu-toggle__dot"></span>
            <span class="milled-menu-toggle__dot"></span>
            <span class="milled-menu-toggle__bar"></span>
            <span class="milled-menu-toggle__bar"></span>
        @elseif ($icon === 'two-lines')
            <span class="milled-menu-toggle__bar"></span>
            <span class="milled-menu-toggle__bar"></span>
        @else
            <span class="milled-menu-toggle__bar"></span>
            <span class="milled-menu-toggle__bar"></span>
            <span class="milled-menu-toggle__bar"></span>
        @endif
    </span>
</button>

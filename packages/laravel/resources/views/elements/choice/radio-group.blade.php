{{--
    Milled – Radio-Gruppe

    Fasst Radios mit gleichem name als fieldset mit Legende zusammen und bestimmt ihr Aussehen.
    Die Pfeiltasten wechseln wie gewohnt zwischen den Radios einer Gruppe. Steht wire:model bzw. x-model an der Gruppe,
    gibt sie es an jedes Radio ohne eigenes weiter (dort liest Livewire den Wert).

    Props:
      label        Legende der Gruppe
      description  Hilfetext unter der Legende
      variant      default | cards | pills | buttons | tiles (Standard: default)
                   cards = umrandete Karten, pills = kompakte Schlagworte, buttons = verbundene Knöpfe (Segmente),
                   tiles = große Kacheln mit Bild oben (z. B. "Was möchten Sie tun?")
      horizontal   true = Einträge nebeneinander (nur bei default)
      size         xs | sm | md | lg | xl - Höhe der pills/buttons wie Buttons derselben Größe (ohne Angabe: pills sm, buttons md),
                   Kästchen ab lg 20 px
      columns      feste Spaltenzahl für cards und tiles (Standard: so viele, wie hineinpassen); 1 = untereinander
    Slots:
      default  die <milled:radio>-Einträge
--}}
@props(['label' => null, 'description' => null, 'variant' => 'default', 'horizontal' => false, 'columns' => null, 'size' => null])

@php
    $variant = in_array($variant, ['default', 'cards', 'pills', 'buttons', 'tiles'], true) ? $variant : 'default';
    $size = in_array($size, ['xs', 'sm', 'md', 'lg', 'xl'], true) ? $size : null;
    $descriptionId = $description ? \Milled\Milled::id('choices', $attributes).'-description' : null;
    // wire:model / x-model gehören an die Eingabeelemente: Livewire liest den Wert dort, nicht am fieldset
    $items = \Milled\FieldMarkup::bindGroup($slot->toHtml(), 'radio', $attributes);
@endphp

<fieldset
    @if ($descriptionId) aria-describedby="{{ $descriptionId }}" @endif
    @if ($columns) style="--milled-choices-columns: {{ (int) $columns }}" @endif
    {{ $attributes->filter(fn ($value, $key) => ! \Milled\FieldMarkup::isModel((string) $key))->class(['milled-choices', "milled-choices--{$variant}", 'milled-choices--horizontal' => $horizontal, 'milled-choices--columns' => $columns, "milled-choices--{$size}" => $size !== null]) }}
>
    @if ($label)<legend class="milled-choices__legend">{{ $label }}</legend>@endif
    @if ($description)<p id="{{ $descriptionId }}" class="milled-description milled-choices__description">{{ $description }}</p>@endif
    <div class="milled-choices__items">{!! $items !!}</div>
</fieldset>

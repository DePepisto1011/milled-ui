{{--
    Milled – Checkbox-Gruppe

    Fasst zusammengehörige Checkboxen als fieldset mit Legende zusammen und bestimmt ihr Aussehen.
    wire:model/x-model gehören an die einzelnen Checkboxen (gleicher name, z. B. name="themen[]").

    Props:
      label        Legende der Gruppe
      description  Hilfetext unter der Legende
      variant      default | cards | pills | buttons | tiles (Standard: default)
                   cards = umrandete Karten, pills = kompakte Schlagworte, buttons = verbundene Knöpfe wie eine Werkzeugleiste,
                   tiles = große Kacheln mit Bild oben (z. B. für einen Produktberater)
      horizontal   true = Einträge nebeneinander (nur bei default)
      columns      feste Spaltenzahl für cards und tiles (Standard: so viele, wie hineinpassen); 1 = untereinander
    Slots:
      default  die <x-milled::checkbox>-Einträge, optional zuerst <x-milled::checkbox-all>
--}}
@props(['label' => null, 'description' => null, 'variant' => 'default', 'horizontal' => false, 'columns' => null])

@php
    $variant = in_array($variant, ['default', 'cards', 'pills', 'buttons', 'tiles'], true) ? $variant : 'default';
    $descriptionId = $description ? 'milled-choices-'.substr(md5(uniqid('', true)), 0, 8) : null;
@endphp

<fieldset
    data-milled-check-group
    @if ($descriptionId) aria-describedby="{{ $descriptionId }}" @endif
    @if ($columns) style="--milled-choices-columns: {{ (int) $columns }}" @endif
    {{ $attributes->class(['milled-choices', "milled-choices--{$variant}", 'milled-choices--horizontal' => $horizontal, 'milled-choices--columns' => $columns]) }}
>
    @if ($label)<legend class="milled-choices__legend">{{ $label }}</legend>@endif
    @if ($description)<p id="{{ $descriptionId }}" class="milled-description milled-choices__description">{{ $description }}</p>@endif
    <div class="milled-choices__items">{{ $slot }}</div>
</fieldset>

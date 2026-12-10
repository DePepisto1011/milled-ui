{{--
    Milled – Radio-Gruppe

    Fasst Radios mit gleichem name als fieldset mit Legende zusammen und bestimmt ihr Aussehen.
    Die Pfeiltasten wechseln wie gewohnt zwischen den Radios einer Gruppe.

    Props:
      label        Legende der Gruppe
      description  Hilfetext unter der Legende
      variant      default | cards | pills | buttons | tiles (Standard: default)
                   cards = umrandete Karten, pills = kompakte Schlagworte, buttons = verbundene Knöpfe (Segmente),
                   tiles = große Kacheln mit Bild oben (z. B. "Was möchten Sie tun?")
      horizontal   true = Einträge nebeneinander (nur bei default)
      columns      feste Spaltenzahl für cards und tiles (Standard: so viele, wie hineinpassen); 1 = untereinander
    Slots:
      default  die <x-milled::radio>-Einträge
--}}
@props(['label' => null, 'description' => null, 'variant' => 'default', 'horizontal' => false, 'columns' => null])

@php
    $variant = in_array($variant, ['default', 'cards', 'pills', 'buttons', 'tiles'], true) ? $variant : 'default';
    $descriptionId = $description ? 'milled-choices-'.substr(md5(uniqid('', true)), 0, 8) : null;
@endphp

<fieldset
    @if ($descriptionId) aria-describedby="{{ $descriptionId }}" @endif
    @if ($columns) style="--milled-choices-columns: {{ (int) $columns }}" @endif
    {{ $attributes->class(['milled-choices', "milled-choices--{$variant}", 'milled-choices--horizontal' => $horizontal, 'milled-choices--columns' => $columns]) }}
>
    @if ($label)<legend class="milled-choices__legend">{{ $label }}</legend>@endif
    @if ($description)<p id="{{ $descriptionId }}" class="milled-description milled-choices__description">{{ $description }}</p>@endif
    <div class="milled-choices__items">{{ $slot }}</div>
</fieldset>

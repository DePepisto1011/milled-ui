{{--
    Milled - Menü-Gruppe (Einträge unter einer gemeinsamen Überschrift)

    Was: Eine Gruppe mit sichtbarer Überschrift im Dropdown oder Context-Menu, z. B. „Konto“ und „Gefahrenzone“.
    Warum: Screenreader lesen eine lose Überschrift im Menü nicht vor (C3-32); role="group" mit aria-labelledby auf die
           Überschrift erhält die Gruppierung.

    Beispiel:
      <milled:menu-group label="Konto"><milled:menu-item>Profil</milled:menu-item></milled:menu-group>

    Props:
      label  Überschrift der Gruppe

    Slots:
      default  Menüeinträge der Gruppe
--}}
@props(['label'])

@php
    $labelId = ($attributes->get('id') ?: \Milled\Milled::id('menu-group', $attributes)).'-label';
@endphp

<div role="group" aria-labelledby="{{ $labelId }}" {{ $attributes->class('milled-menu-group') }}>
    <milled:menu-label :id="$labelId">{{ $label }}</milled:menu-label>
    {{ $slot }}
</div>
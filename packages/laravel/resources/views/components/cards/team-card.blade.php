{{--
    Milled - Team-Karte

    Props:
      name     Name der Person
      role     Rolle oder Position
      avatar   Bild-Adresse (sonst Initialen)
      heading  h2 | h3 | h4: Ebene des Namens (Standard: h3; unter einer h3-Überschrift h4)
    Slots:
      default  Links oder Icon-Buttons unter dem Namen
--}}
@props(['name', 'role' => null, 'avatar' => null, 'heading' => 'h3'])

@php
    $heading = in_array($heading, ['h2', 'h3', 'h4', 'h5', 'h6'], true) ? $heading : 'h3';
@endphp

<div {{ $attributes->class('milled-team') }}>
    <milled:avatar :name="$name" :src="$avatar" size="xl" />
    <{{ $heading }} class="milled-team__name">{{ $name }}</{{ $heading }}>
    @if ($role)<p class="milled-team__role">{{ $role }}</p>@endif
    @if ($slot->isNotEmpty())<div class="milled-team__links">{{ $slot }}</div>@endif
</div>

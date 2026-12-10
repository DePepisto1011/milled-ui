{{--
    Milled – Spalte im Mega-Menü

    Fasst Links unter einer kleinen Überschrift zusammen. Screenreader nennen die Überschrift als Namen der Gruppe.

    Props:
      title  Überschrift der Spalte (optional)
    Slots:
      default  Links (nav-link)
--}}
@props(['title' => null])

@php
    $titleId = $title ? 'milled-nav-column-'.substr(md5(uniqid('', true)), 0, 8) : null;
@endphp

<div role="group" @if ($titleId) aria-labelledby="{{ $titleId }}" @endif {{ $attributes->class('milled-nav-menu__column') }}>
    @if ($title)<p id="{{ $titleId }}" class="milled-nav-menu__title">{{ $title }}</p>@endif
    {{ $slot }}
</div>

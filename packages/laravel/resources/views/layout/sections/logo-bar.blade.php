{{--
    Milled - Logo-Leiste ("Vertrauen uns")

    Inhalt sind Firmennamen oder img/svg-Logos; sie werden gedämpft dargestellt (Namen in muted, Bilder in Graustufen).
    Mit items entsteht eine echte Liste (Screenreader nennen die Anzahl); der Slot bleibt für freie Inhalte und wird als Gruppe
    mit dem Titel als Namen vorgelesen. Logos als Bild brauchen einen alt-Text mit dem Firmennamen.

    Props:
      title  Kleine Überschrift über den Logos
      level  Ebene der Überschrift 2-6 (Standard: 2)
      items  Liste der Logos: Firmennamen als Text oder ['src' => Bildadresse, 'alt' => Firmenname] (optional, statt des Slots)
    Slots:
      default  Die Logos oder Namen
--}}
@props(['title' => null, 'level' => 2, 'items' => []])

@php
    $level = max(2, min(6, (int) $level));
    $titleId = filled($title) ? ($attributes->get('id') ?: \Milled\Milled::id('logos', $attributes)).'-title' : null;
    $logos = [];
    foreach ((array) $items as $item) {
        if (is_array($item) && filled($item['src'] ?? null)) {
            $logos[] = ['src' => (string) $item['src'], 'alt' => (string) ($item['alt'] ?? $item['name'] ?? '')];
        } elseif (is_string($item) && filled($item)) {
            $logos[] = ['name' => $item];
        }
    }
@endphp

<div {{ $attributes->class('milled-logos') }}>
    @if ($titleId)<h{{ $level }} id="{{ $titleId }}" class="milled-logos__title">{{ $title }}</h{{ $level }}>@endif
    @if (count($logos))
        <ul class="milled-logos__row milled-logos__list" role="list" @if ($titleId) aria-labelledby="{{ $titleId }}" @endif>
            @foreach ($logos as $logo)
                <li class="milled-logos__item">@if (isset($logo['src']))<img src="{{ $logo['src'] }}" alt="{{ $logo['alt'] }}" loading="lazy">@else{{ $logo['name'] }}@endif</li>
            @endforeach
        </ul>
    @else
        <div class="milled-logos__row" @if ($titleId) role="group" aria-labelledby="{{ $titleId }}" @endif>{{ $slot }}</div>
    @endif
</div>

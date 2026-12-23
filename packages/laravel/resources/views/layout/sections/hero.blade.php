{{--
    Milled - Hero (großer Seitenanfang)

    Außenabstand und Seitenrand kommen aus der gemeinsamen Sektionsklasse milled-section (oben/unten 64 mobil, 96 ab 48rem, 144 ab 64rem).

    Props:
      eyebrow      kleine Zeile über dem Titel (z. B. "Neu in Version 2")
      eyebrow-tone  Farbe des Eyebrow-Badges: neutral | primary | accent | info | success | warning | danger (Standard: primary)
      eyebrow-variant  veraltet, Alias für eyebrow-tone (Hinweis im Debug-Modus)
      title        Überschrift
      description  Text darunter
      align        center | left (Standard: center)
      level        Ebene der Überschrift 1-6 (Standard: 1); ein zweites Hero auf derselben Seite bekommt 2

    Slots:
      actions  Buttons unter dem Text
      media  Bild oder Vorschau; macht das Hero zweispaltig
--}}
@props(['eyebrow' => null, 'eyebrowTone' => null, 'eyebrowVariant' => null, 'title', 'description' => null, 'align' => 'center', 'level' => 1])

@php
    $split = isset($media);
    $eyebrowTone = \Milled\Props::toneOr($eyebrowTone, $eyebrowVariant, 'eyebrow-variant', 'primary');
    $level = max(1, min(6, (int) $level));
    $titleId = ($attributes->get('id') ?: \Milled\Milled::id('hero', $attributes)).'-title';
@endphp

<section {{ $attributes->class(['milled-section', 'milled-section--hero', 'milled-hero', 'milled-hero--left' => $align === 'left' && ! $split, 'milled-hero--split' => $split]) }} aria-labelledby="{{ $titleId }}">
    @if ($split)<div class="milled-hero__body">@endif
        @if ($eyebrow)<milled:badge :tone="$eyebrowTone">{{ $eyebrow }}</milled:badge>@endif
        <h{{ $level }} id="{{ $titleId }}" class="milled-hero__title">{{ $title }}</h{{ $level }}>
        @if ($description)<p class="milled-hero__description">{{ $description }}</p>@endif
        @isset($actions)<div class="milled-hero__actions">{{ $actions }}</div>@endisset
    @if ($split)</div>@endif
    @if ($split)<div class="milled-hero__media">{{ $media }}</div>@endif
</section>

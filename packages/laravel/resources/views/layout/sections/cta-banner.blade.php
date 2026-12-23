{{--
    Milled - CTA-Banner (Handlungsaufforderung)

    Auf dem Primär- oder Akzent-Hintergrund passt die Button-Variante secondary gut. Das Banner ist eine benannte Sektion
    (aria-labelledby zeigt auf den Titel).

    Props:
      title  Überschrift
      description  Text darunter
      tone  primary | accent: Farbe des Verlaufs (Standard: primary)
      level  Ebene der Überschrift 2-6 (Standard: 2), passend zur Gliederung der Seite
    Slots:
      actions  Buttons rechts
--}}
@props(['title', 'description' => null, 'tone' => 'primary', 'level' => 2])

@php
    $tone = \Milled\Props::tone($tone, 'primary', ['primary', 'accent']);
    $level = max(2, min(6, (int) $level));
    $titleId = ($attributes->get('id') ?: \Milled\Milled::id('cta', $attributes)).'-title';
@endphp

<section {{ $attributes->class(['milled-cta', "milled-cta--tone-{$tone}"]) }} aria-labelledby="{{ $titleId }}">
    <div class="milled-cta__body">
        <h{{ $level }} id="{{ $titleId }}" class="milled-cta__title">{{ $title }}</h{{ $level }}>
        @if ($description)<p class="milled-cta__description">{{ $description }}</p>@endif
    </div>
    @isset($actions)<div class="milled-cta__actions">{{ $actions }}</div>@endisset
</section>

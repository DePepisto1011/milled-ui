{{--
    Milled – CTA-Banner (Handlungsaufforderung)

    Auf dem Primär- oder Akzent-Hintergrund passt die Button-Variante secondary gut.

    Props:
      title  Überschrift
      description  Text darunter
      tone  primary | accent: Farbe des Verlaufs (Standard: primary)
    Slots:
      actions  Buttons rechts
--}}
@props(['title', 'description' => null, 'tone' => 'primary'])

<section {{ $attributes->class(['milled-cta', 'milled-cta--accent' => $tone === 'accent']) }}>
    <div>
        <h2 class="milled-cta__title">{{ $title }}</h2>
        @if ($description)<p class="milled-cta__description">{{ $description }}</p>@endif
    </div>
    @isset($actions)<div class="milled-cta__actions">{{ $actions }}</div>@endisset
</section>

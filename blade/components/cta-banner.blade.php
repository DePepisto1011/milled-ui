{{--
    Milled – CTA-Banner (Handlungsaufforderung)

    Auf dem Akzent-Hintergrund passt die Button-Variante secondary gut.

    Props:
      title  Überschrift
      description  Text darunter
    Slots:
      actions  Buttons rechts
--}}
@props(['title', 'description' => null])

<section {{ $attributes->class('milled-cta') }}>
    <div>
        <h2 class="milled-cta__title">{{ $title }}</h2>
        @if ($description)<p class="milled-cta__description">{{ $description }}</p>@endif
    </div>
    @isset($actions)<div class="milled-cta__actions">{{ $actions }}</div>@endisset
</section>

{{--
    Milled – CTA-Banner (Handlungsaufforderung)
    Props: title, description. Slot "actions" = Buttons (auf dem Akzent-Hintergrund passt Variante "secondary" gut).
--}}
@props(['title', 'description' => null])

<section {{ $attributes->class('milled-cta') }}>
    <div>
        <h2 class="milled-cta__title">{{ $title }}</h2>
        @if ($description)<p class="milled-cta__description">{{ $description }}</p>@endif
    </div>
    @isset($actions)<div class="milled-cta__actions">{{ $actions }}</div>@endisset
</section>

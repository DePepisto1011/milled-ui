{{--
    Milled – Logo-Leiste ("Vertrauen uns")
    Props: title. Inhalt: Firmennamen oder <img>/<svg>-Logos (werden gedämpft dargestellt).
--}}
@props(['title' => null])

<div {{ $attributes->class('milled-logos') }}>
    @if ($title)<p class="milled-logos__title">{{ $title }}</p>@endif
    <div class="milled-logos__row">{{ $slot }}</div>
</div>

{{--
    Milled – Logo-Leiste ("Vertrauen uns")

    Inhalt sind Firmennamen oder img/svg-Logos; sie werden gedämpft dargestellt.

    Props:
      title  Kleine Überschrift über den Logos
    Slots:
      default  Die Logos oder Namen
--}}
@props(['title' => null])

<div {{ $attributes->class('milled-logos') }}>
    @if ($title)<p class="milled-logos__title">{{ $title }}</p>@endif
    <div class="milled-logos__row">{{ $slot }}</div>
</div>

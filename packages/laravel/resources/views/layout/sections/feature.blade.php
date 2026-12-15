{{--
    Milled – Einzelnes Feature im Feature-Grid

    Props:
      icon  Name eines Icons (optional)
      tone  primary | accent: Farbe der Icon-Kachel; ohne Angabe gilt die des Feature-Grids
      title  Überschrift
    Slots:
      default  Der Beschreibungstext
--}}
@props(['icon' => null, 'title', 'tone' => null])

<div {{ $attributes->class(['milled-feature', 'milled-feature--accent' => $tone === 'accent', 'milled-feature--primary' => $tone === 'primary']) }}>
    @if ($icon)<span class="milled-feature__icon"><milled:icon :name="$icon" class="size-5" /></span>@endif
    <div>
        <h3 class="milled-feature__title">{{ $title }}</h3>
        <p class="milled-feature__text">{{ $slot }}</p>
    </div>
</div>

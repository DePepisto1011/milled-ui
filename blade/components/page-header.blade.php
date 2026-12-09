{{--
    Milled – Seitenkopf (Titel, Beschreibung und Aktionen)

    Props:
      title  Überschrift der Seite
      description  Text darunter
      eyebrow  Kleine Zeile darüber, z. B. ein Pfad
    Slots:
      actions  Buttons rechts
--}}
@props(['title', 'description' => null, 'eyebrow' => null])

<header {{ $attributes->class('milled-page-header') }}>
    <div>
        @if ($eyebrow)<p class="milled-page-header__eyebrow">{{ $eyebrow }}</p>@endif
        <h1 class="milled-page-header__title">{{ $title }}</h1>
        @if ($description)<p class="milled-page-header__description">{{ $description }}</p>@endif
    </div>
    @isset($actions)<div class="milled-page-header__actions">{{ $actions }}</div>@endisset
</header>

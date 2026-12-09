{{--
    Milled – Seitenkopf (Titel, Beschreibung und Aktionen einer Seite)
    Props: title, description, eyebrow (kleine Zeile darüber, z. B. Breadcrumb-Text). Slot "actions" = Buttons rechts.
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

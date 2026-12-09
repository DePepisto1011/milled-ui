{{--
    Milled – Eintrag im Aktivitäts-Feed
    Props: icon (Icon-Name, Standard: bell), time (z. B. "vor 5 Min."). Der Text ist der Inhalt.
--}}
@props(['icon' => 'bell', 'time' => null])

<li {{ $attributes->class('milled-feed__item') }}>
    <span class="milled-feed__icon"><x-milled::icon :name="$icon" class="size-4" /></span>
    <div>
        <div class="milled-feed__title">{{ $slot }}</div>
        @if ($time)<div class="milled-feed__time">{{ $time }}</div>@endif
    </div>
</li>

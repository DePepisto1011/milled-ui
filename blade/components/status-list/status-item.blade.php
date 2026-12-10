{{--
    Milled – Eintrag in der Status-Liste
    Props:
      status  success | warning | danger | neutral (Farbe des Punkts und der Markierung)
      label   Text der Markierung rechts (z. B. "Gesund")
      meta    kleine Zusatzinfo (z. B. "vor 2 Min.")
    Der Name ist der Inhalt.
--}}
@props(['status' => 'neutral', 'label' => null, 'meta' => null])

<li {{ $attributes->class('milled-status-list__item') }}>
    <x-milled::badge :variant="$status" :dot="true" :size="'sm'">{{ $label ?? ucfirst($status) }}</x-milled::badge>
    <span class="milled-status-list__name">{{ $slot }}</span>
    @if ($meta)<span class="milled-status-list__meta">{{ $meta }}</span>@endif
</li>

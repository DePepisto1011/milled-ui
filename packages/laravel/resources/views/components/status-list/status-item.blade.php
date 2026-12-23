{{--
    Milled - Eintrag in der Status-Liste
    Props:
      tone    success | warning | danger | info | neutral (Farbe des Punkts und der Markierung, Standard: neutral)
      status  veraltet, alter Name für tone (gilt noch eine Minor-Version)
      label   Text der Markierung (Standard: übersetzter Name des Tons, z. B. „OK“, „Warnung“, „Störung“)
      meta    kleine Zusatzinfo (z. B. "vor 2 Min.")
    Der Name ist der Inhalt. Er steht im DOM vor der Markierung (Screenreader lesen „Server A, OK“), optisch bleibt die Markierung vorn.
--}}
@props(['tone' => null, 'status' => null, 'label' => null, 'meta' => null])

@php
    // tone ist die Farbe; status ist der alte Name dafür (Vertrag 4.3: status heißt nur ein Prozess-Zustand)
    $tone = \Milled\Props::toneOr($tone, $status, 'status', 'neutral', ['success', 'warning', 'danger', 'info', 'neutral']);
@endphp

<li {{ $attributes->class('milled-status-list__item') }}>
    <span class="milled-status-list__name">{{ $slot }}</span>
    <milled:badge :tone="$tone" :dot="true" size="sm" class="milled-status-list__badge">{{ $label ?? __('milled::milled.status.'.$tone) }}</milled:badge>
    @if ($meta)<span class="milled-status-list__meta">{{ $meta }}</span>@endif
</li>

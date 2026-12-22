{{--
    Milled - Eintrag in der Status-Liste
    Props:
      status  success | warning | danger | info | neutral (Farbe des Punkts und der Markierung)
      label   Text der Markierung (Standard: übersetzter Name des Status, z. B. „OK“, „Warnung“, „Störung“)
      meta    kleine Zusatzinfo (z. B. "vor 2 Min.")
    Der Name ist der Inhalt. Er steht im DOM vor der Markierung (Screenreader lesen „Server A, OK“), optisch bleibt die Markierung vorn.
--}}
@props(['status' => 'neutral', 'label' => null, 'meta' => null])

@php
    $status = in_array($status, ['success', 'warning', 'danger', 'info', 'neutral'], true) ? $status : 'neutral';
@endphp

<li {{ $attributes->class('milled-status-list__item') }}>
    <span class="milled-status-list__name">{{ $slot }}</span>
    <milled:badge :variant="$status" :dot="true" :size="'sm'" class="milled-status-list__badge">{{ $label ?? __('milled::milled.status.'.$status) }}</milled:badge>
    @if ($meta)<span class="milled-status-list__meta">{{ $meta }}</span>@endif
</li>

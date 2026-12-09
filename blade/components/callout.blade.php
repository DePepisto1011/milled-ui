{{--
    Milled – Callout (Hinweisbox in Texten und Dokumentation)

    Props:
      variant  note | tip | warning | danger (Standard: note)
      title  Überschrift (optional)
    Slots:
      default  Der Text
--}}
@props(['variant' => 'note', 'title' => null])

@php
    $variant = in_array($variant, ['note', 'tip', 'warning', 'danger'], true) ? $variant : 'note';
    $icon = ['note' => 'information-circle', 'tip' => 'sparkles', 'warning' => 'exclamation-triangle', 'danger' => 'exclamation-circle'][$variant];
@endphp

<aside {{ $attributes->class(['milled-callout', "milled-callout--{$variant}"]) }}>
    <x-milled::icon :name="$icon" class="milled-callout__icon" />
    <div>
        @if ($title)<p class="milled-callout__title">{{ $title }}</p>@endif
        <div>{{ $slot }}</div>
    </div>
</aside>

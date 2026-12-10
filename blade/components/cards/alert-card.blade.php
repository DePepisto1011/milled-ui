{{--
    Milled – Alert-Card (Hinweis als Karte mit Aktion)

    Props:
      variant  danger | warning | info | success (Standard: danger)
      title  Überschrift
    Slots:
      default  Beschreibungstext
      actions  Knöpfe unter dem Text
--}}
@props(['variant' => 'danger', 'title'])

@php
    $variant = in_array($variant, ['danger', 'warning', 'info', 'success'], true) ? $variant : 'danger';
    $icon = ['danger' => 'x-mark', 'warning' => 'exclamation-triangle', 'info' => 'information-circle', 'success' => 'check'][$variant];
@endphp

<div role="{{ in_array($variant, ['danger', 'warning'], true) ? 'alert' : 'status' }}" {{ $attributes->class(['milled-alert-card', "milled-alert-card--{$variant}"]) }}>
    <div class="milled-alert-card__head">
        <span class="milled-alert-card__icon"><x-milled::icon :name="$icon" class="size-5" /></span>
        <div>
            <p class="milled-alert-card__title">{{ $title }}</p>
            <p class="milled-alert-card__text">{{ $slot }}</p>
        </div>
    </div>
    @isset($actions)<div class="flex gap-2">{{ $actions }}</div>@endisset
</div>

{{--
    Milled – Alert (Hinweisbox)

    Props:
      variant      info | accent | success | warning | danger (Standard: info; accent = Akzentfarbe, z. B. für "Neu" oder eine Aktion)
      title        Überschrift
      dismissible  true = mit Schließen-Knopf
    Der Inhalt (Slot) ist der Text. Optional: Slot "actions" für Knöpfe unter dem Text.

    Slots:
      default  Der Text
      actions  Knöpfe unter dem Text
--}}
@props(['variant' => 'info', 'title' => null, 'dismissible' => false])

@php
    $variant = in_array($variant, ['info', 'accent', 'success', 'warning', 'danger'], true) ? $variant : 'info';
    $icon = ['info' => 'information-circle', 'accent' => 'sparkles', 'success' => 'check-circle', 'warning' => 'exclamation-triangle', 'danger' => 'x-circle'][$variant];
@endphp

<div
    x-data="{ shown: true }"
    x-show="shown"
    role="{{ in_array($variant, ['warning', 'danger'], true) ? 'alert' : 'status' }}"
    {{ $attributes->class(['milled-alert', "milled-alert--{$variant}"]) }}
>
    <milled:icon :name="$icon" class="milled-alert__icon" />
    <div class="milled-alert__body">
        @if ($title)<p class="milled-alert__title">{{ $title }}</p>@endif
        @if ($slot->isNotEmpty())<div class="milled-alert__text">{{ $slot }}</div>@endif
        @isset($actions)<div class="mt-3 flex gap-2">{{ $actions }}</div>@endisset
    </div>
    @if ($dismissible)
        <button type="button" class="milled-btn milled-btn--ghost milled-btn--sm milled-btn--icon" aria-label="{{ __('milled::milled.common.dismiss_alert') }}" x-on:click="shown = false">
            <milled:icon name="x-mark" class="size-4" />
        </button>
    @endif
</div>

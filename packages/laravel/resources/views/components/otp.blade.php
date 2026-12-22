{{--
    Milled - OTP-/PIN-Eingabe

    Was: Mehrere Einzelzellen für Codes. Springt automatisch weiter und nimmt eingefügte Codes entgegen.
    Props:
      length   Anzahl der Zellen (Standard: 6)
      numeric  true = nur Ziffern (Standard)
      value    Startwert
      label    Zugänglicher Name der Zellengruppe (Standard: Code)
      size     xs | sm | md | lg | xl (Standard: md) - Zellen quadratisch 24/32/40/48/56 px, gleich hoch wie Buttons derselben Größe
      invalid  true = roter Rand und aria-invalid an allen Zellen
      id       ID der ersten Zelle (damit ein Label per for darauf zeigt und <milled:field> Hilfe und Fehler verknüpft)
    Der Gesamtwert steht in einem versteckten Feld (Attribute wie name oder wire:model gehören dorthin).
    Bei vollständiger Eingabe wird das Ereignis "milled-otp-complete" ausgelöst.
--}}
@props(['length' => 6, 'numeric' => true, 'value' => '', 'label' => __('milled::milled.otp.label'), 'size' => 'md', 'invalid' => false, 'id' => null])

@php
    $length = max(1, (int) $length);
    $size = in_array($size, ['xs', 'sm', 'md', 'lg', 'xl'], true) ? $size : 'md';
    $invalid = \Milled\Props::bool($invalid);
@endphp

<div
    @class(['milled-otp', "milled-otp--{$size}" => $size !== 'md'])
    role="group"
    aria-label="{{ $label }}"
    x-data="milledOtp({ length: {{ $length }}, numeric: @js((bool) $numeric), value: @js((string) $value) })"
>
    @for ($i = 0; $i < $length; $i++)
        <input
            type="text"
            @if ($i === 0 && $id) id="{{ $id }}" @endif
            inputmode="{{ $numeric ? 'numeric' : 'text' }}"
            {{-- Den Code-Vorschlag der Tastatur nur einmal anbieten (Audit C2-42) --}}
            autocomplete="{{ $i === 0 ? 'one-time-code' : 'off' }}"
            maxlength="2"
            class="milled-otp__cell"
            aria-label="{{ __('milled::milled.otp.cell', ['label' => $label, 'index' => $i + 1, 'total' => $length]) }}"
            @if ($invalid) aria-invalid="true" @endif
            x-bind:value="digits[{{ $i }}]"
            x-on:input="onInput($event, {{ $i }})"
            x-on:keydown="onKeydown($event, {{ $i }})"
            x-on:paste="onPaste($event, {{ $i }})"
            x-on:focus="$event.target.select()"
        />
    @endfor
    <input type="hidden" x-ref="hidden" {{ $attributes->except(['id']) }} value="{{ $value }}" />
</div>

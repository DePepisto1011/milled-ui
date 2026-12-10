{{--
    Milled – OTP-/PIN-Eingabe

    Was: Mehrere Einzelzellen für Codes. Springt automatisch weiter und nimmt eingefügte Codes entgegen.
    Props:
      length   Anzahl der Zellen (Standard: 6)
      numeric  true = nur Ziffern (Standard)
      value    Startwert
      label    Zugänglicher Name der Zellengruppe (Standard: Code)
    Der Gesamtwert steht in einem versteckten Feld (Attribute wie name oder wire:model gehören dorthin).
    Bei vollständiger Eingabe wird das Ereignis "milled-otp-complete" ausgelöst.
--}}
@props(['length' => 6, 'numeric' => true, 'value' => '', 'label' => __('milled::milled.otp.label')])

<div
    class="milled-otp"
    role="group"
    aria-label="{{ $label }}"
    x-data="milledOtp({ length: {{ (int) $length }}, numeric: @js((bool) $numeric), value: @js((string) $value) })"
>
    @for ($i = 0; $i < (int) $length; $i++)
        <input
            type="text"
            inputmode="{{ $numeric ? 'numeric' : 'text' }}"
            autocomplete="one-time-code"
            maxlength="2"
            class="milled-otp__cell"
            aria-label="{{ $label }}, Zeichen {{ $i + 1 }} von {{ (int) $length }}"
            x-bind:value="digits[{{ $i }}]"
            x-on:input="onInput($event, {{ $i }})"
            x-on:keydown="onKeydown($event, {{ $i }})"
            x-on:paste="onPaste($event, {{ $i }})"
            x-on:focus="$event.target.select()"
        />
    @endfor
    <input type="hidden" x-ref="hidden" {{ $attributes }} value="{{ $value }}" />
</div>

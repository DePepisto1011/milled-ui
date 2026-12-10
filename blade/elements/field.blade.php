{{--
    Milled – Feld-Hülle (Label + Eingabe + Beschreibung + Fehler)

    Gruppiert ein Eingabeelement mit seiner Beschriftung, einem Hilfetext und einer Fehlermeldung.
    Das Label zeigt per "for" auf die ID der Eingabe. Beschreibung und Fehler werden dem Eingabeelement per
    aria-describedby zugeordnet, bei einem Fehler wird es zusätzlich als ungültig (aria-invalid) markiert.

    Props:
      label        Beschriftung
      for          ID des Eingabeelements (für Label, aria-describedby und aria-invalid)
      description  Hilfetext unter dem Label
      error        Fehlermeldung (zeigt rote Meldung)
      required     true = Sternchen am Label und aria-required am Eingabeelement
--}}
@props(['label' => null, 'for' => null, 'description' => null, 'error' => null, 'required' => false])

@php
    $ids = collect([$description ? $for.'-description' : null, $error ? $for.'-error' : null])->filter()->implode(' ');
@endphp

<div
    @if ($for)
        x-data
        x-init="(() => {
            const el = document.getElementById(@js($for));
            if (!el) { return; }
            @if ($ids !== '') el.setAttribute('aria-describedby', @js($ids)); @endif
            @if ($error) el.setAttribute('aria-invalid', 'true'); @endif
            @if ($required) el.setAttribute('aria-required', 'true'); @endif
        })()"
    @endif
    {{ $attributes->class('milled-field') }}
>
    @if ($label)
        <label @if ($for) for="{{ $for }}" @endif class="milled-label">{{ $label }}@if ($required)<span class="milled-label__required" aria-hidden="true">*</span>@endif</label>
    @endif
    @if ($description)
        <p class="milled-description" @if ($for) id="{{ $for }}-description" @endif>{{ $description }}</p>
    @endif
    {{ $slot }}
    @if ($error)
        <p class="milled-error" role="alert" @if ($for) id="{{ $for }}-error" @endif>{{ $error }}</p>
    @endif
</div>

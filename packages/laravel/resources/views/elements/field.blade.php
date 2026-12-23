{{--
    Milled – Feld-Hülle (Label + Eingabe + Beschreibung + Fehler)

    Gruppiert ein Eingabeelement mit seiner Beschriftung, einem Hilfetext und einer Fehlermeldung.
    Das Label zeigt per "for" auf die ID der Eingabe. Beschreibung und Fehler werden dem Eingabeelement per
    aria-describedby zugeordnet, bei einem Fehler wird es zusätzlich als ungültig (aria-invalid, aria-errormessage) markiert.
    Diese Attribute stehen im Server-HTML des Eingabeelements (Milled\FieldMarkup): Sie überleben jedes Livewire-Update
    und wirken auch ohne JavaScript. Vorhandene Werte (z. B. ein eigenes aria-describedby) werden ergänzt, nicht ersetzt.

    Props:
      label        Beschriftung
      for          ID des Eingabeelements (für Label, aria-describedby und aria-invalid)
      description  Hilfetext unter dem Label
      error        Fehlermeldung (zeigt rote Meldung)
      required     true = Sternchen am Label und aria-required am Eingabeelement
--}}
@props(['label' => null, 'for' => null, 'description' => null, 'error' => null, 'required' => false])

@php
    $descriptionId = $description && $for ? $for.'-description' : null;
    $errorId = $error && $for ? $for.'-error' : null;
    $content = $slot->toHtml();

    if ($for) {
        $content = \Milled\FieldMarkup::describe($content, (string) $for, array_values(array_filter([$descriptionId, $errorId])), $errorId, \Milled\Props::bool($required));
    }
@endphp

<div {{ $attributes->class('milled-field') }}>
    @if ($label)
        <label @if ($for) for="{{ $for }}" @endif class="milled-label">{{ $label }}@if ($required)<span class="milled-label__required" aria-hidden="true">*</span>@endif</label>
    @endif
    @if ($description)
        <p class="milled-description" @if ($descriptionId) id="{{ $descriptionId }}" @endif>{{ $description }}</p>
    @endif
    {!! $content !!}
    @if ($error)
        <p class="milled-error" role="alert" @if ($errorId) id="{{ $errorId }}" @endif>{{ $error }}</p>
    @endif
</div>

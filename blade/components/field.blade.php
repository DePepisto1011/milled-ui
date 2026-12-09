{{--
    Milled – Feld-Hülle (Label + Eingabe + Beschreibung + Fehler)

    Was: Gruppiert ein Eingabeelement mit seiner Beschriftung, einem Hilfetext und einer Fehlermeldung.
    Warum: Einheitlicher Abstand und Barrierefreiheit. Das Label zeigt per "for" auf die ID der Eingabe.

    Props:
      label        Beschriftung
      for          ID des Eingabeelements (für das Label)
      description  Hilfetext unter dem Label
      error        Fehlermeldung (zeigt rote Meldung)
      required     true = zeigt ein Sternchen am Label
--}}
@props(['label' => null, 'for' => null, 'description' => null, 'error' => null, 'required' => false])

<div {{ $attributes->class('milled-field') }}>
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

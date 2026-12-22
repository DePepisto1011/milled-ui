{{--
    Milled - Newsletter-Formular

    E-Mail-Feld mit Knopf in einer Zeile, enthält das CSRF-Token. Hinweis und Fehler sind mit dem Feld verknüpft
    (aria-describedby, aria-errormessage), das Feld trägt autocomplete="email".

    Props:
      action  Ziel des Formulars
      method  POST (Standard)
      placeholder  Platzhalter im Feld
      button  Beschriftung des Knopfes (Standard: Anmelden / Subscribe)
      hint  Kleiner Hinweistext darunter
      error  Fehlermeldung; ersetzt den Hinweis und markiert das Feld
      id    ID des E-Mail-Feldes; Hinweis und Fehler bekommen daraus ihre IDs (Standard: automatisch, stabil)
--}}
@props(['action' => '#', 'method' => 'POST', 'placeholder' => __('milled::milled.newsletter.placeholder'), 'button' => __('milled::milled.newsletter.submit'), 'hint' => __('milled::milled.newsletter.hint'), 'error' => null, 'id' => null])

@php
    // Verknüpfung von Hinweis und Fehler mit dem Feld (Audit C2-80)
    $inputId = \Milled\Milled::id('newsletter', $attributes, $id);
    $messageId = $error ? $inputId.'-error' : ($hint ? $inputId.'-hint' : null);
@endphp

<form action="{{ $action }}" method="{{ strtoupper($method) === 'GET' ? 'GET' : 'POST' }}" {{ $attributes->except(['id'])->class('milled-newsletter') }}>
    @csrf
    <div class="milled-newsletter__row">
        <milled:input
            type="email"
            name="email"
            :id="$inputId"
            autocomplete="email"
            :invalid="(bool) $error"
            placeholder="{{ $placeholder }}"
            :aria-label="__('milled::milled.newsletter.email')"
            :aria-describedby="$messageId"
            :aria-errormessage="$error ? $inputId.'-error' : null"
            required
        />
        <milled:button type="submit">{{ $button }}</milled:button>
    </div>
    @if ($error)<p class="milled-error" id="{{ $inputId }}-error" role="alert">{{ $error }}</p>@elseif ($hint)<p class="milled-description" id="{{ $inputId }}-hint">{{ $hint }}</p>@endif
</form>

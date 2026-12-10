{{--
    Milled – Newsletter-Formular

    E-Mail-Feld mit Knopf in einer Zeile, enthält das CSRF-Token.

    Props:
      action  Ziel des Formulars
      method  POST (Standard)
      placeholder  Platzhalter im Feld
      button  Beschriftung des Knopfes
      hint  Kleiner Hinweistext darunter
      error  Fehlermeldung; ersetzt den Hinweis und markiert das Feld
--}}
@props(['action' => '#', 'method' => 'POST', 'placeholder' => __('milled::milled.newsletter.placeholder'), 'button' => __('milled::milled.login.submit'), 'hint' => __('milled::milled.newsletter.hint'), 'error' => null])

<form action="{{ $action }}" method="{{ strtoupper($method) === 'GET' ? 'GET' : 'POST' }}" {{ $attributes->class('milled-newsletter') }}>
    @csrf
    <div class="milled-newsletter__row">
        <milled:input type="email" name="email" :invalid="(bool) $error" placeholder="{{ $placeholder }}" :aria-label="__('milled::milled.newsletter.email')" required />
        <milled:button type="submit">{{ $button }}</milled:button>
    </div>
    @if ($error)<p class="milled-error" role="alert">{{ $error }}</p>@elseif ($hint)<p class="milled-description">{{ $hint }}</p>@endif
</form>

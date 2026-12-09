{{--
    Milled – Newsletter-Formular (E-Mail-Feld mit Knopf in einer Zeile)
    Props: action, method (POST), placeholder, button, hint (kleiner Text darunter), error (Fehlermeldung).
--}}
@props(['action' => '#', 'method' => 'POST', 'placeholder' => 'deine@mail.de', 'button' => 'Anmelden', 'hint' => 'Kein Spam. Abmeldung jederzeit möglich.', 'error' => null])

<form action="{{ $action }}" method="{{ strtoupper($method) === 'GET' ? 'GET' : 'POST' }}" {{ $attributes->class('milled-newsletter') }}>
    @csrf
    <div class="milled-newsletter__row">
        <x-milled::input type="email" name="email" :invalid="(bool) $error" placeholder="{{ $placeholder }}" aria-label="E-Mail-Adresse" required />
        <x-milled::button type="submit">{{ $button }}</x-milled::button>
    </div>
    @if ($error)<p class="milled-error" role="alert">{{ $error }}</p>@elseif ($hint)<p class="milled-description">{{ $hint }}</p>@endif
</form>

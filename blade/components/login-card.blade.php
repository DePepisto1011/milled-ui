{{--
    Milled – Login-Karte (Anmeldeformular)

    Props:
      action    Ziel des Formulars (z. B. route('login'))
      method    POST (Standard)
      title     Überschrift
      description  Text darunter
      submit    Beschriftung des Knopfes (Standard: "Anmelden")
      messages  Liste von Fehlermeldungen, die oben angezeigt werden (z. B. $errors->all())
      email     vorausgefüllte E-Mail (z. B. old('email'))
      remember  true = Checkbox "Angemeldet bleiben" (Standard)
    Slot "footer" = Links darunter (z. B. "Passwort vergessen?").
    Das Formular enthält automatisch das CSRF-Token.

    Slots:
      footer  Links unter dem Formular
--}}
@props(['action' => '#', 'method' => 'POST', 'title' => 'Willkommen zurück', 'description' => 'Melde dich mit deinem Konto an.', 'submit' => 'Anmelden', 'messages' => [], 'email' => '', 'remember' => true])

<div {{ $attributes->class('milled-auth') }}>
    <div class="milled-auth__head">
        <h1 class="milled-auth__title">{{ $title }}</h1>
        @if ($description)<p class="milled-auth__description">{{ $description }}</p>@endif
    </div>
    <form action="{{ $action }}" method="{{ strtoupper($method) === 'GET' ? 'GET' : 'POST' }}" class="milled-auth__form">
        @csrf
        @if (count($messages) > 0)
            <x-milled::alert variant="danger">
                @foreach ($messages as $message)<div>{{ $message }}</div>@endforeach
            </x-milled::alert>
        @endif
        <x-milled::field label="E-Mail" for="milled-login-email">
            <x-milled::input id="milled-login-email" type="email" name="email" :value="$email" autocomplete="email" required />
        </x-milled::field>
        <x-milled::field label="Passwort" for="milled-login-password">
            <x-milled::input id="milled-login-password" type="password" name="password" autocomplete="current-password" required />
        </x-milled::field>
        @if ($remember)<x-milled::checkbox name="remember" label="Angemeldet bleiben" />@endif
        <x-milled::button type="submit" class="w-full">{{ $submit }}</x-milled::button>
    </form>
    @isset($footer)<div class="milled-auth__foot">{{ $footer }}</div>@endisset
</div>

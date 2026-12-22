{{--
    Milled - Login-Karte (Anmeldeformular)

    Props:
      action    Ziel des Formulars (z. B. route('login'))
      method    POST (Standard)
      title     Überschrift
      heading   h1 | h2 | h3: Ebene der Überschrift (Standard: h1; in einem Layout mit eigener h1 oder in einem Dialog h2)
      description  Text darunter
      submit    Beschriftung des Knopfes (Standard: "Anmelden")
      messages  Liste von Fehlermeldungen, die oben angezeigt werden (z. B. $errors->all()); die Meldung wird nach dem Absenden fokussiert
      field-errors  Fehler je Feld: ['email' => '…', 'password' => '…'] (z. B. ['email' => $errors->first('email')]); das Feld bekommt
                aria-invalid und die Meldung als Beschreibung (der Name errors ist in Blade belegt)
      email     vorausgefüllte E-Mail (z. B. old('email'))
      remember  true = Checkbox "Angemeldet bleiben" (Standard)
      id        Präfix der Feld-IDs (Standard: automatisch, eindeutig je Formular)
    Das Formular enthält automatisch das CSRF-Token.

    Slots:
      footer  Links unter dem Formular (z. B. "Passwort vergessen?")
--}}
@props(['action' => '#', 'method' => 'POST', 'title' => __('milled::milled.login.title'), 'heading' => 'h1', 'description' => __('milled::milled.login.description'), 'submit' => __('milled::milled.login.submit'), 'messages' => [], 'fieldErrors' => [], 'email' => '', 'remember' => true, 'id' => null])

@php
    $heading = in_array($heading, ['h1', 'h2', 'h3'], true) ? $heading : 'h1';
    // Eindeutige Feld-IDs je Formular (zwei Login-Karten auf einer Seite; Befund C5-74)
    $prefix = \Milled\Milled::id('login', $attributes, $id);
    $fieldErrors = collect((array) $fieldErrors)->filter(fn ($message) => filled($message))->map(fn ($message) => (string) $message)->all();
    $remember = \Milled\Props::bool($remember);
@endphp

<div @if (filled($id)) id="{{ $id }}" @endif {{ $attributes->class('milled-auth') }}>
    <div class="milled-auth__head">
        <{{ $heading }} class="milled-auth__title">{{ $title }}</{{ $heading }}>
        @if ($description)<p class="milled-auth__description">{{ $description }}</p>@endif
    </div>
    <form action="{{ $action }}" method="{{ strtoupper($method) === 'GET' ? 'GET' : 'POST' }}" class="milled-auth__form">
        @csrf
        @if (count($messages) > 0)
            {{-- Nach dem Absenden landet der Fokus auf der Meldung (Befund C5-73) --}}
            <milled:alert variant="danger" live="auto" tabindex="-1" x-data x-init="$el.focus()">
                @foreach ($messages as $message)<div>{{ $message }}</div>@endforeach
            </milled:alert>
        @endif
        <milled:field :label="__('milled::milled.common.email')" :for="$prefix.'-email'" :error="$fieldErrors['email'] ?? null">
            <milled:input :id="$prefix.'-email'" type="email" name="email" :value="$email" autocomplete="email" required />
        </milled:field>
        <milled:field :label="__('milled::milled.login.password')" :for="$prefix.'-password'" :error="$fieldErrors['password'] ?? null">
            <milled:input :id="$prefix.'-password'" type="password" name="password" autocomplete="current-password" required />
        </milled:field>
        @if ($remember)<milled:checkbox name="remember" :label="__('milled::milled.login.remember')" />@endif
        <milled:button type="submit" class="milled-auth__submit">{{ $submit }}</milled:button>
    </form>
    @isset($footer)<div class="milled-auth__foot">{{ $footer }}</div>@endisset
</div>

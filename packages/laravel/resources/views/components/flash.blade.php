{{--
    Milled - Flash (Hinweise aus PHP an fester Stelle)

    Was: Zeigt die Hinweise, die der Server mit Milled::alert() vorgemerkt hat, und fasst Validierungsfehler des Formulars in einem
         Hinweis zusammen. Gedacht für eine feste Stelle über dem Inhalt (z. B. über dem Formular oder im Layout).
    Warum: Nach dem Speichern oder bei Fehlern gehört ein Hinweis zur Seite, nicht in eine flüchtige Meldung. Die Hinweise sind
           schon im HTML (ohne JavaScript lesbar), erscheinen genau einmal und lassen sich schließen. In einer Livewire-Komponente
           gehört <milled:flash /> in deren Ansicht: Dann erscheint ein in der Aktion vorgemerkter Hinweis beim nächsten Rendern.

        Milled::alert('Das Passwort wurde geändert.', title: 'Gespeichert', tone: 'success');   (variant: gilt als alter Name weiter)

    Props:
      errors        true = Validierungsfehler der Seite als Hinweis zusammenfassen (Standard: true)
      errors-title  Überschrift dieses Hinweises (Standard: "Bitte prüfe deine Eingaben")
      bag           Name der Fehlergruppe (Standard: default)
      messages      eigene Fehlertexte (Liste) statt der Fehler der Seite, z. B. aus einer eigenen Prüfung
--}}
@props(['errors' => true, 'errorsTitle' => null, 'bag' => 'default', 'messages' => null])

@php
    $alerts = \Milled\Milled::pullAlerts();
    $showErrors = \Milled\Props::bool($errors);
    // Der Fehlerbehälter der Seite steckt in $errors; in diesem Bauteil heißt die Prop gleich, deshalb über die Sitzung lesen
    $errorBag = $showErrors ? (session('errors') ?? view()->shared('errors')) : null;
    $messages = is_array($messages) ? array_values($messages) : ($errorBag && method_exists($errorBag, 'getBag') ? $errorBag->getBag($bag)->all() : []);
@endphp

@if ($alerts !== [] || $messages !== [])
    <div {{ $attributes->class('milled-flash') }}>
        @if ($messages !== [])
            <milled:alert tone="danger" live="auto" :title="$errorsTitle ?? __('milled::milled.flash.errors')">
                <ul class="milled-alert__list">
                    @foreach ($messages as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </milled:alert>
        @endif
        @foreach ($alerts as $alert)
            {{-- tone; alte Session-Einträge mit variant (frühere Version) gelten weiter --}}
            <milled:alert live="auto" :tone="\Milled\Milled::messageTone(payload: $alert)" :title="$alert['title'] ?? null" :dismissible="$alert['dismissible'] ?? true">{{ $alert['message'] ?? '' }}</milled:alert>
        @endforeach
    </div>
@endif

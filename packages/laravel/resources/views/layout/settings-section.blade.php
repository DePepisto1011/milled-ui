{{--
    Milled - Einstellungs-Sektion

    Links Titel und Erklärung, rechts die Felder in einer Karte. Die Sektion ist über ihren Titel benannt (Bereich für Screenreader).

    Props:
      title  Titel der Sektion
      description  Erklärung unter dem Titel
      level  Ebene der Überschrift 2-6 (Standard: 2)
    Slots:
      default  Die Felder
      actions  Knöpfe unten rechts, z. B. Speichern
--}}
@props(['title', 'description' => null, 'level' => 2])

@php
    $heading = min(6, max(2, (int) $level));
    $titleId = $attributes->get('id') ? $attributes->get('id').'-title' : \Milled\Milled::id('settings', $attributes);
@endphp

<section {{ $attributes->class('milled-settings') }} aria-labelledby="{{ $titleId }}">
    <div>
        <h{{ $heading }} id="{{ $titleId }}" class="milled-settings__title">{{ $title }}</h{{ $heading }}>
        @if ($description)<p class="milled-settings__description">{{ $description }}</p>@endif
    </div>
    <div class="milled-settings__body">
        {{ $slot }}
        @isset($actions)<div class="milled-settings__actions">{{ $actions }}</div>@endisset
    </div>
</section>

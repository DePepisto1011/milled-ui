{{--
    Milled – Einstellungs-Sektion

    Links Titel und Erklärung, rechts die Felder in einer Karte.

    Props:
      title  Titel der Sektion
      description  Erklärung unter dem Titel
    Slots:
      default  Die Felder
      actions  Knöpfe unten rechts, z. B. Speichern
--}}
@props(['title', 'description' => null])

<section {{ $attributes->class('milled-settings') }}>
    <div>
        <h2 class="milled-settings__title">{{ $title }}</h2>
        @if ($description)<p class="milled-settings__description">{{ $description }}</p>@endif
    </div>
    <div class="milled-settings__body">
        {{ $slot }}
        @isset($actions)<div class="milled-settings__actions">{{ $actions }}</div>@endisset
    </div>
</section>

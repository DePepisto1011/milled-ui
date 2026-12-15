{{--
    Milled – Chat Source (Quellenangabe als Chip)

    Was: Ein kleiner Chip für eine Quelle neben einer Antwort: Kürzel oder Icon, Titel, optional ein Link.
    Warum: Beim Darüberfahren oder per Tastaturfokus erscheint eine Vorschau mit Titel, Beschreibung und Adresse.
           Es werden keine Favicons von fremden Servern geladen (Datenschutz); stattdessen steht der Anfangsbuchstabe oder ein Icon.

    Props:
      title        Titel der Quelle (Pflicht)
      href         Adresse; mit Adresse ist der Chip ein Link (öffnet in einem neuen Tab)
      description  Kurztext für die Vorschau
      icon         Icon-Name statt des Anfangsbuchstabens, z. B. document-text für eine Datei
--}}
@props(['title', 'href' => null, 'description' => null, 'icon' => null])

@php
    $host = $href ? preg_replace('/^www\./', '', (string) parse_url($href, PHP_URL_HOST)) : null;
    $showPreview = $description || $host;
@endphp

<{{ $href ? 'a' : 'span' }} {{ $attributes->class('milled-chat-source') }} @if ($href) href="{{ $href }}" target="_blank" rel="noopener noreferrer" @endif @if ($showPreview && ! $href) tabindex="0" @endif>
    <span class="milled-chat-source__icon" aria-hidden="true">
        @if ($icon)<milled:icon :name="$icon" class="size-3" />@else{{ mb_strtoupper(mb_substr($title, 0, 1)) }}@endif
    </span>
    <span class="milled-chat-source__title">{{ $title }}</span>
    @if ($showPreview)
        <span class="milled-chat-source__preview" aria-hidden="true">
            <strong>{{ $title }}</strong>
            @if ($description)<span>{{ $description }}</span>@endif
            @if ($host)<small>{{ $host }}</small>@endif
        </span>
    @endif
</{{ $href ? 'a' : 'span' }}>

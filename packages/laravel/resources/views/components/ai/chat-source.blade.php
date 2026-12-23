{{--
    Milled – Chat Source (Quellenangabe als Chip)

    Was: Ein kleiner Chip für eine Quelle neben einer Antwort: Kürzel oder Icon, Titel, optional ein Link.
    Warum: Beim Darüberfahren oder per Tastaturfokus erscheint eine Vorschau mit Titel, Beschreibung und Adresse; sie ist mit dem Chip
           verknüpft (aria-describedby), lässt sich mit dem Zeiger überfahren und mit Esc ausblenden (WCAG 1.4.13). Ein Link öffnet in
           einem neuen Tab und sagt das an.
           Es werden keine Favicons von fremden Servern geladen (Datenschutz); stattdessen steht der Anfangsbuchstabe oder ein Icon.
           Wer ein Logo zeigen will, gibt mit image die Adresse eines eigenen oder bewusst gewählten Bildes an.

    Props:
      title        Titel der Quelle (Pflicht)
      href         Adresse; mit Adresse ist der Chip ein Link (öffnet in einem neuen Tab)
      description  Kurztext für die Vorschau
      icon         Icon-Name statt des Anfangsbuchstabens, z. B. document-text für eine Datei
      image        Adresse eines Logos (16 px) statt Anfangsbuchstabe oder Icon; es wird nur geladen, wenn du es angibst
--}}
@props(['title', 'href' => null, 'description' => null, 'icon' => null, 'image' => null])

@php
    $host = $href ? preg_replace('/^www\./', '', (string) parse_url($href, PHP_URL_HOST)) : null;
    $showPreview = $description || $host;
    $previewId = $showPreview ? \Milled\Milled::id('source', $attributes).'-preview' : null;
@endphp

<{{ $href ? 'a' : 'span' }} {{ $attributes->class('milled-chat-source') }} @if ($href) href="{{ $href }}" target="_blank" rel="noopener noreferrer" @endif @if ($showPreview && ! $href) tabindex="0" @endif @if ($previewId) aria-describedby="{{ $previewId }}" x-data="{ dismissed: false }" x-bind:data-dismissed="dismissed ? 'true' : null" x-on:keydown.escape="dismissed = true" x-on:mouseenter="dismissed = false" x-on:focus="dismissed = false" @endif>
    <span class="milled-chat-source__icon" aria-hidden="true">
        @if ($image)<img src="{{ $image }}" alt="" width="16" height="16" loading="lazy" decoding="async" referrerpolicy="no-referrer">@elseif ($icon)<milled:icon :name="$icon" />@else{{ mb_strtoupper(mb_substr($title, 0, 1)) }}@endif
    </span>
    <span class="milled-chat-source__title">{{ $title }}</span>
    @if ($href)<span class="milled-sr-only">({{ __('milled::milled.common.new_tab') }})</span>@endif
    @if ($showPreview)
        <span class="milled-chat-source__preview" id="{{ $previewId }}" role="tooltip">
            <strong>{{ $title }}</strong>
            @if ($description)<span>{{ $description }}</span>@endif
            @if ($host)<small>{{ $host }}</small>@endif
        </span>
    @endif
</{{ $href ? 'a' : 'span' }}>

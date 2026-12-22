{{--
    Milled – Nav Feature (wechselndes Widget im Mega-Menü)

    Was: Hervorgehobene Karte rechts im Mega-Menü, z. B. das Neueste, eine Aktion oder ein Tipp. Mit mehreren Einträgen
         zeigt sie bei jedem Aufklappen des Menüs den nächsten; der erste ist beim ersten Öffnen sichtbar.
    Wo: Gehört in den Slot "featured" eines <milled:nav-menu :mega="true">; das Menü sagt ihr, wann es aufgeht.

    Props:
      items  Liste der Karten: [['kicker' => 'Neu', 'title' => 'Menu Toggle', 'text' => 'Kurzbeschreibung', 'href' => '/docs/menu-toggle', 'icon' => 'sparkles', 'tone' => 'accent'], …]
             kicker, text, icon und tone sind optional; tone = primary | accent (Standard: primary).
             Die Karte sieht aus wie die Kennzahlen-Kacheln der Startseite: getönter Rahmen, helle Fläche und ein zarter
             Farbschimmer oben rechts in der Haupt- bzw. Akzentfarbe des Presets (gemeinsame Optik: glow-card.css).
             Mit color (z. B. '#7a5235') hat der Schimmer eine eigene Farbe; icon (Heroicons-Name) zeigt ein Symbol-Kästchen oben links
      label  Beschriftung des Links "Ansehen →" (Standard: Ansehen)
--}}
@props(['items' => [], 'label' => null])

@php
    $items = array_values((array) $items);
    $count = count($items);
    $label ??= __('milled::milled.common.view');
@endphp

@if ($count > 0)
    {{-- Außerhalb eines Nav-Menüs gibt es kein "open" (window.open ist eine Funktion, daher der Typ-Vergleich): dann bleibt die erste Karte stehen (Befund C4-38) --}}
    <div
        class="milled-nav-feature"
        x-data="{ i: {{ $count - 1 }} }"
        x-init="typeof open !== 'boolean' ? (i = 0) : $watch('open', (offen) => offen && (i = (i + 1) % {{ $count }}))"
    >
        @foreach ($items as $nummer => $item)
            @php
                // Eigene Schimmerfarbe nur als Hex-Wert in die CSS-Variable (kein beliebiger Text im style-Attribut)
                $glowColor = is_string($item['color'] ?? null) && preg_match('/^#[0-9a-f]{3,8}$/i', $item['color']) ? $item['color'] : null;
            @endphp
            <a
                href="{{ $item['href'] ?? '#' }}"
                class="milled-glow-card milled-nav-feature__item"
                data-tone="{{ ($item['tone'] ?? 'primary') === 'accent' ? 'accent' : 'primary' }}"
                @if ($glowColor) style="--milled-glow-tone: {{ $glowColor }}; --milled-glow-text: {{ $glowColor }}" @endif
                x-show="i === {{ $nummer }}"
                x-cloak
            >
                <span class="milled-glow-card__inner milled-nav-feature__inner">
                    @if (! empty($item['icon']))<span class="milled-nav-feature__icon" aria-hidden="true"><milled:icon :name="$item['icon']" /></span>@endif
                    @if (! empty($item['kicker']))<span class="milled-nav-feature__kicker">{{ $item['kicker'] }}</span>@endif
                    <span class="milled-nav-feature__title">{{ $item['title'] }}</span>
                    @if (! empty($item['text']))<span class="milled-nav-feature__text">{{ $item['text'] }}</span>@endif
                    <span class="milled-nav-feature__link">{{ $label }} →</span>
                </span>
            </a>
        @endforeach
    </div>
@endif
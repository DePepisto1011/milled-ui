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
@props(['items' => [], 'label' => 'Ansehen'])

@php
    $items = array_values((array) $items);
    $count = count($items);
@endphp

@if ($count > 0)
    <div
        class="milled-nav-feature"
        x-data="{ i: {{ $count - 1 }} }"
        x-init="$watch('open', (offen) => offen && (i = (i + 1) % {{ $count }}))"
    >
        @foreach ($items as $nummer => $item)
            <a
                href="{{ $item['href'] ?? '#' }}"
                class="milled-glow-card milled-nav-feature__item"
                data-tone="{{ ($item['tone'] ?? 'primary') === 'accent' ? 'accent' : 'primary' }}"
                @if (! empty($item['color'])) style="--milled-glow-tone: {{ $item['color'] }}; --milled-glow-text: {{ $item['color'] }}" @endif
                x-show="i === {{ $nummer }}"
                x-cloak
            >
                <span class="milled-glow-card__inner milled-nav-feature__inner">
                    @if (! empty($item['icon']))<span class="milled-nav-feature__icon" aria-hidden="true"><milled:icon :name="$item['icon']" class="size-5" /></span>@endif
                    @if (! empty($item['kicker']))<span class="milled-nav-feature__kicker">{{ $item['kicker'] }}</span>@endif
                    <span class="milled-nav-feature__title">{{ $item['title'] }}</span>
                    @if (! empty($item['text']))<span class="milled-nav-feature__text">{{ $item['text'] }}</span>@endif
                    <span class="milled-nav-feature__link">{{ $label }} →</span>
                </span>
            </a>
        @endforeach
    </div>
@endif
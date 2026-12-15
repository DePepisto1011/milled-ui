{{--
    Milled – Nav Feature (wechselndes Widget im Mega-Menü)

    Was: Hervorgehobene Karte rechts im Mega-Menü, z. B. das Neueste, eine Aktion oder ein Tipp. Mit mehreren Einträgen
         zeigt sie bei jedem Aufklappen des Menüs den nächsten; der erste ist beim ersten Öffnen sichtbar.
    Wo: Gehört in den Slot "featured" eines <milled:nav-menu :mega="true">; das Menü sagt ihr, wann es aufgeht.

    Props:
      items  Liste der Karten: [['kicker' => 'Neu', 'title' => 'Menu Toggle', 'text' => 'Kurzbeschreibung', 'href' => '/docs/menu-toggle', 'color' => '#2f7f73'], …]
             kicker, text und color sind optional (color = Startfarbe des Verlaufs, Standard: Primärfarbe)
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
                class="milled-nav-feature__item"
                style="--milled-nav-feature-color: {{ $item['color'] ?? 'var(--color-milled-primary)' }}"
                x-show="i === {{ $nummer }}"
                x-cloak
            >
                @if (! empty($item['kicker']))<span class="milled-nav-feature__kicker">{{ $item['kicker'] }}</span>@endif
                <span class="milled-nav-feature__title">{{ $item['title'] }}</span>
                @if (! empty($item['text']))<span class="milled-nav-feature__text">{{ $item['text'] }}</span>@endif
                <span class="milled-nav-feature__link">{{ $label }} →</span>
            </a>
        @endforeach
    </div>
@endif

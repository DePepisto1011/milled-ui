{{--
    Milled - Footer (Fußbereich einer Webseite)

    Props:
      columns    Link-Spalten: [['title' => 'Produkt', 'links' => [['label' => 'Preise', 'href' => '/preise']]]]
      copyright  Text ganz unten (z. B. "© 2026 Firma")
      label      Zugänglicher Name der Fuß-Navigation (Standard: Fußnavigation); alle Spalten bilden eine Navigation
      level      Ebene der Spaltentitel 2-6 (Standard: 2)

    Slots:
      default  Marke und Kurzbeschreibung links
      bottom   Inhalt in der untersten Zeile, gegenüber vom Copyright (z. B. Statusangabe)
--}}
@props(['columns' => [], 'copyright' => null, 'label' => null, 'level' => 2])

@php
    $label ??= __('milled::milled.common.footer_navigation');
    $heading = min(6, max(2, (int) $level));
    $baseId = $attributes->get('id') ? $attributes->get('id').'-column' : \Milled\Milled::id('footer-column', $attributes);
@endphp

<footer {{ $attributes->class('milled-footer') }}>
    <div class="milled-footer__grid">
        @if ($slot->isNotEmpty())<div class="milled-footer__brand">{{ $slot }}</div>@endif
        @if (count($columns) > 0)
            {{-- Eine Navigation für alle Spalten (statt einer je Spalte, Befund C4-60); jede Spalte ist eine benannte Gruppe --}}
            <nav class="milled-footer__nav" aria-label="{{ $label }}">
                @foreach ($columns as $column)
                    <div role="group" aria-labelledby="{{ $baseId }}-{{ $loop->index }}">
                        <h{{ $heading }} id="{{ $baseId }}-{{ $loop->index }}" class="milled-footer__title">{{ $column['title'] }}</h{{ $heading }}>
                        <ul class="milled-footer__links">
                            @foreach ($column['links'] as $link)
                                <li><a href="{{ $link['href'] }}">{{ $link['label'] }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </nav>
        @endif
    </div>
    @if ($copyright || (isset($bottom) && $bottom->isNotEmpty()))
        <div class="milled-footer__bottom">
            <span>{{ $copyright }}</span>
            @isset($bottom){{ $bottom }}@endisset
        </div>
    @endif
</footer>

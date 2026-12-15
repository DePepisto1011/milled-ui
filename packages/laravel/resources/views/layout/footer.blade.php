{{--
    Milled – Footer (Fußbereich einer Webseite)

    Props:
      columns    Link-Spalten: [['title' => 'Produkt', 'links' => [['label' => 'Preise', 'href' => '/preise']]]]
      copyright  Text ganz unten (z. B. "© 2026 Firma")
    Slot: Standard = Marke/Beschreibung links.

    Slots:
      default  Marke und Kurzbeschreibung links
      bottom   Inhalt in der untersten Zeile, gegenüber vom Copyright (z. B. Statusangabe)
--}}
@props(['columns' => [], 'copyright' => null])

<footer {{ $attributes->class('milled-footer') }}>
    <div class="milled-footer__grid">
        @if ($slot->isNotEmpty())<div class="milled-footer__brand">{{ $slot }}</div>@endif
        @foreach ($columns as $column)
            <nav aria-label="{{ $column['title'] }}">
                <h2 class="milled-footer__title">{{ $column['title'] }}</h2>
                <ul class="milled-footer__links">
                    @foreach ($column['links'] as $link)
                        <li><a href="{{ $link['href'] }}">{{ $link['label'] }}</a></li>
                    @endforeach
                </ul>
            </nav>
        @endforeach
    </div>
    @if ($copyright || (isset($bottom) && $bottom->isNotEmpty()))
        <div class="milled-footer__bottom">
            <span>{{ $copyright }}</span>
            @isset($bottom){{ $bottom }}@endisset
        </div>
    @endif
</footer>

{{--
    Milled – Artikel-Karte (Blog)

    Mit href wird die ganze Karte zum Link, sonst ein article-Element.

    Props:
      title  Überschrift
      excerpt  Kurzer Auszug
      image  Bild-Adresse (optional)
      category  Kategorie, wird als Badge gezeigt
      category-variant  Farbe des Badges: neutral | primary | accent | success | warning | danger (Standard: primary)
      date  Datum als Text
      author  Name des Autors (zeigt einen kleinen Avatar)
      href  Ziel; macht die Karte klickbar
--}}
@props(['title', 'excerpt' => null, 'image' => null, 'category' => null, 'categoryVariant' => 'primary', 'date' => null, 'author' => null, 'href' => null])

@php $tag = $href ? 'a' : 'article'; @endphp

<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->class('milled-article') }}>
    @if ($image)<img class="milled-article__image" src="{{ $image }}" alt="" loading="lazy" />@endif
    <div class="milled-article__body">
        @if ($category || $date)
            <div class="milled-article__meta">
                @if ($category)<milled:badge :variant="$categoryVariant" size="sm">{{ $category }}</milled:badge>@endif
                @if ($date)<span>{{ $date }}</span>@endif
            </div>
        @endif
        <h3 class="milled-article__title">{{ $title }}</h3>
        @if ($excerpt)<p class="milled-article__excerpt">{{ $excerpt }}</p>@endif
        @if ($author)
            <div class="milled-article__author"><milled:avatar :name="$author" size="xs" />{{ $author }}</div>
        @endif
    </div>
</{{ $tag }}>

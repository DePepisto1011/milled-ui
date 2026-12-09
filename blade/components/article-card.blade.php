{{--
    Milled – Artikel-Karte (Blog)
    Props: title, excerpt, image (Bild-Adresse), category, date, author, href (macht die ganze Karte klickbar).
--}}
@props(['title', 'excerpt' => null, 'image' => null, 'category' => null, 'date' => null, 'author' => null, 'href' => null])

@php $tag = $href ? 'a' : 'article'; @endphp

<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->class('milled-article') }}>
    @if ($image)<img class="milled-article__image" src="{{ $image }}" alt="" loading="lazy" />@endif
    <div class="milled-article__body">
        @if ($category || $date)
            <div class="milled-article__meta">
                @if ($category)<x-milled::badge variant="accent" size="sm">{{ $category }}</x-milled::badge>@endif
                @if ($date)<span>{{ $date }}</span>@endif
            </div>
        @endif
        <h3 class="milled-article__title">{{ $title }}</h3>
        @if ($excerpt)<p class="milled-article__excerpt">{{ $excerpt }}</p>@endif
        @if ($author)
            <div class="milled-article__author"><x-milled::avatar :name="$author" size="xs" />{{ $author }}</div>
        @endif
    </div>
</{{ $tag }}>

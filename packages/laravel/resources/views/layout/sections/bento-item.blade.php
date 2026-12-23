{{--
    Milled - Kachel im Bento-Grid

    Props:
      cols         1-4: wie viele Spalten die Kachel belegt (Standard: 1)
      rows         1-3: wie viele Zeilen die Kachel belegt (Standard: 1)
      title        Überschrift
      description  Kurzer Text unter der Überschrift
      icon         Name eines Icons über der Überschrift (optional)
      level        Ebene der Überschrift 2-6 (Standard: 3), passend zur Gliederung der Seite
      href         macht die Kachel klickbar: Der Titel wird der Link, seine Klickfläche spannt sich über die ganze Kachel; Knöpfe
                   und Links im Inhalt bleiben bedienbar. Ohne title wird die ganze Kachel ein Link (dann ohne Knöpfe im Inhalt).
      tone         neutral | primary | accent: Farbe der Fläche (Standard: neutral); primary und accent = Farbfläche mit Kontrastschrift
      variant      default | sunken | plain: Form der Fläche (Standard: default); sunken = eingelassen, plain = ohne Fläche, Rand und
                   Innenabstand, damit eine Komponente mit eigener Fläche (z. B. ein Alert als Karte) im Raster liegt.
                   Veraltet: tone="default" (jetzt neutral) sowie tone="sunken" und tone="plain" (jetzt variant), Hinweis im Debug-Modus
    Slots:
      default  zusätzlicher Inhalt unter dem Text (z. B. Knöpfe, Zahlen)
      media    Bild, Diagramm oder Illustration; füllt den freien Platz über dem Text
--}}
@props(['cols' => 1, 'rows' => 1, 'title' => null, 'description' => null, 'icon' => null, 'level' => 3, 'href' => null, 'tone' => null, 'variant' => null])

@php
    $cols = max(1, min(4, (int) $cols));
    $rows = max(1, min(3, (int) $rows));
    $legacyTone = is_string($tone) ? strtolower(trim($tone)) : null;

    // Alte Werte von tone (vor der Prop-Taxonomie): default = neutral, sunken und plain sind eine Form und gehören zu variant
    if (in_array($legacyTone, ['sunken', 'plain'], true)) {
        \Milled\Props::deprecated('tone="'.$legacyTone.'"', 'variant="'.$legacyTone.'"');
        $variant ??= $legacyTone;
        $tone = null;
    } elseif ($legacyTone === 'default') {
        \Milled\Props::deprecated('tone="default"', 'tone="neutral"');
        $tone = null;
    }

    $tone = \Milled\Props::tone($tone, 'neutral', ['neutral', 'primary', 'accent']);
    $variant = in_array($variant, ['default', 'sunken', 'plain'], true) ? $variant : 'default';
    $level = max(2, min(6, (int) $level));
    $wholeLink = filled($href) && ! filled($title);
    $tag = $wholeLink ? 'a' : 'div';
@endphp

<{{ $tag }} {{ $attributes->class([
    'milled-bento__item', "milled-bento__item--c{$cols}", "milled-bento__item--r{$rows}",
    "milled-bento__item--tone-{$tone}" => $tone !== 'neutral',
    "milled-bento__item--{$variant}" => $variant !== 'default',
    'milled-bento__item--link' => filled($href),
]) }} @if ($wholeLink) href="{{ $href }}" @endif>
    @if (isset($media) && ! $media->isEmpty())
        <div class="milled-bento__media">{{ $media }}</div>
    @endif
    <div class="milled-bento__body">
        @if ($icon)<span class="milled-bento__icon" aria-hidden="true"><milled:icon :name="$icon" /></span>@endif
        @if (filled($title))
            <h{{ $level }} class="milled-bento__title">@if (filled($href))<a class="milled-bento__link" href="{{ $href }}">{{ $title }}</a>@else{{ $title }}@endif</h{{ $level }}>
        @endif
        @if ($description)<p class="milled-bento__text">{{ $description }}</p>@endif
        @if (! $slot->isEmpty())<div class="milled-bento__extra">{{ $slot }}</div>@endif
    </div>
</{{ $tag }}>

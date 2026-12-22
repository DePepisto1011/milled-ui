{{--
    Milled – Kachel im Bento-Grid

    Props:
      cols         1–4: wie viele Spalten die Kachel belegt (Standard: 1)
      rows         1–3: wie viele Zeilen die Kachel belegt (Standard: 1)
      title        Überschrift
      description  Kurzer Text unter der Überschrift
      icon         Name eines Icons über der Überschrift (optional)
      level        Ebene der Überschrift 2–6 (Standard: 3), passend zur Gliederung der Seite
      href         macht die ganze Kachel zu einem Link
      tone         default | primary | accent | sunken | plain: Farbe der Fläche (Standard: default); plain = ohne Fläche, Rand und Innenabstand, damit eine
                   Komponente mit eigener Fläche (z. B. ein Alert als Karte) im Raster liegt
    Slots:
      default  zusätzlicher Inhalt unter dem Text (z. B. Knöpfe, Zahlen)
      media    Bild, Diagramm oder Illustration; füllt den freien Platz über dem Text
--}}
@props(['cols' => 1, 'rows' => 1, 'title' => null, 'description' => null, 'icon' => null, 'level' => 3, 'href' => null, 'tone' => 'default'])

@php
    $cols = max(1, min(4, (int) $cols));
    $rows = max(1, min(3, (int) $rows));
    $tone = in_array($tone, ['default', 'primary', 'accent', 'sunken', 'plain'], true) ? $tone : 'default';
    $level = max(2, min(6, (int) $level));
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }} {{ $attributes->class(['milled-bento__item', "milled-bento__item--c{$cols}", "milled-bento__item--r{$rows}", "milled-bento__item--{$tone}" => $tone !== 'default', 'milled-bento__item--link' => $href]) }} @if ($href) href="{{ $href }}" @endif>
    @if (isset($media) && ! $media->isEmpty())
        <div class="milled-bento__media">{{ $media }}</div>
    @endif
    <div class="milled-bento__body">
        @if ($icon)<span class="milled-bento__icon"><milled:icon :name="$icon" class="size-5" /></span>@endif
        @if ($title)<h{{ $level }} class="milled-bento__title">{{ $title }}</h{{ $level }}>@endif
        @if ($description)<p class="milled-bento__text">{{ $description }}</p>@endif
        @if (! $slot->isEmpty())<div class="milled-bento__extra">{{ $slot }}</div>@endif
    </div>
</{{ $tag }}>

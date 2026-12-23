{{--
    Milled – Card (eine Karte für alles: Inhalt, Medien, Artikel, Kennzahlen, Widgets)

    Was: Eine Karte mit Kopf (Titel, Beschreibung, Kategorie, Datum, Autor, Legende, Aktionen), Inhalt, Fußzeile und optional einem
         Bild oder anderem Medium. Die Karte ist ein einziges Element mit Optionen statt mehrerer Varianten: ein Bild (image) macht
         sie zur Medien- oder Artikel-Karte, href macht sie klickbar, inset gibt ihr den ruhigen Rahmen eines Dashboard-Widgets.
    Warum: Der Inhalt bestimmt die Darstellung, nicht die Bildschirmbreite: Die Karte misst ihre eigene Breite (Container-Abfrage).
           Ein Bild links oder rechts steht nur nebeneinander, wenn die Karte breit genug ist, sonst rutscht es nach oben; Abstände
           werden in schmalen Karten kleiner; Legende und Aktionen brechen unter den Titel um, wenn der Platz fehlt. Dieselbe Karte
           verhält sich so in einer Spalte, im Raster, in einer Seitenleiste oder im Dialog gleich richtig.

    Props:
      title           Überschrift
      description     Untertitel oder Auszug
      level           Ebene der Überschrift 2–6 (Standard: 3); passend zur Gliederung der Seite wählen
      flush           true = kein Innenabstand im Inhalt (z. B. für Tabellen, Diagramme, Bilder)
      tone            neutral | primary | accent: getönte Karte in der Primär- oder Akzentfarbe, Text passend dazu (Standard: neutral).
                      Veraltet: default ist der alte Name für neutral (gilt noch eine Minor-Version)
                      Buttons darauf am besten als secondary oder ghost, weil ein primary-Button dieselbe Farbe hätte
      frame           true = getönter Rahmen um eine helle Fläche, wie die Kacheln der Startseite (Standard: false)
      glow            false | primary | accent: zusätzlich ein zarter Farbschimmer oben rechts; gilt mit Rahmen (true = primary).
                      Verträgt sich nicht mit tone (Standard: false)
      inset           true = Widget-Look: ruhiger Rahmen in Sunken-Farbe, Kopf auf dem Rahmen, Inhalt auf einer helleren Fläche (Standard: false)
      href            Ziel; macht die ganze Karte klickbar (der Titel wird zum Link, Buttons und Links darin bleiben bedienbar).
                      Ohne title bitte label setzen
      label           Zugänglicher Name des Links, wenn die Karte keinen Titel hat
      image           Bild-Adresse
      image-alt       Alternativtext des Bildes (Standard: leer = dekorativ)
      image-position  top | bottom | start | end | cover (Standard: top). start und end stehen neben dem Text, solange die Karte breit
                      genug ist, sonst oben; cover legt den Text über das Bild
      image-ratio     Seitenverhältnis des Bildes bei oben und unten, z. B. 16/9, 4/3, 1 oder auto (Standard: 16/9)
      category        Kategorie, wird als Badge über dem Titel gezeigt
      category-tone   Farbe des Badges: neutral | primary | accent | info | success | warning | danger (Standard: primary)
      category-variant  veraltet, alter Name für category-tone (gilt noch eine Minor-Version)
      date            Datum als Text, neben der Kategorie
      author          Name des Autors (zeigt einen kleinen Avatar unter dem Text)
      tag             div | section | article | li: Element der Karte (Standard: div)
    Slots:
      default   Inhalt
      header    eigener Kopf statt title/description und Co.
      meta      eigene Angaben über dem Titel (zusätzlich zu Kategorie und Datum)
      media     eigenes Medium statt image, z. B. ein Video oder eine Karte
      legend    Legende rechts oben im Kopf, z. B. <milled:widget-legend-item>
      actions   Aktionen rechts oben im Kopf, z. B. ein Menü oder ein Auswahlfeld
      controls  Bedienelemente fest in der Ecke oben rechts (z. B. Schließen, Verschieben), unabhängig vom Kopf
      footer    Fußzeile, z. B. mit Aktionen
--}}
@props(['title' => null, 'description' => null, 'level' => 3, 'flush' => false, 'tone' => null, 'frame' => false, 'glow' => false, 'inset' => false, 'href' => null, 'label' => null, 'image' => null, 'imageAlt' => '', 'imagePosition' => 'top', 'imageRatio' => '16/9', 'category' => null, 'categoryTone' => null, 'categoryVariant' => null, 'date' => null, 'author' => null, 'tag' => 'div'])

@php
    // Überschrift h2–h6; ungültige Werte werden auf diesen Bereich begrenzt
    $heading = min(6, max(2, (int) $level));
    // tone: neutral | primary | accent; default ist der alte Name für neutral (Vertrag 4.4)
    if ($tone === 'default') {
        \Milled\Props::deprecated('tone="default"', 'tone="neutral"');
        $tone = 'neutral';
    }
    $tone = \Milled\Props::tone($tone, 'neutral', ['neutral', 'primary', 'accent']);
    $inset = \Milled\Props::bool($inset);
    $flush = \Milled\Props::bool($flush);
    $frame = \Milled\Props::bool($frame);
    // category-tone ist die Farbe des Kategorie-Badges; category-variant ist der alte Name dafür (Vertrag 4.4)
    $categoryTone = \Milled\Props::toneOr($categoryTone, $categoryVariant, 'category-variant', 'primary');
    // Rahmen mit Schimmer: glow="accent" nimmt die Akzentfarbe, true oder primary die Hauptfarbe
    $glowTone = $glow === 'accent' ? 'accent' : ($glow && $glow !== 'false' ? 'primary' : null);
    $framed = ! $inset && ($frame || $glowTone) && $tone === 'neutral';
    $tag = in_array($tag, ['div', 'section', 'article', 'li'], true) ? $tag : 'div';
    $position = in_array($imagePosition, ['top', 'bottom', 'start', 'end', 'cover'], true) ? $imagePosition : 'top';
    $ratio = $imageRatio === 'auto' ? 'auto' : (preg_match('/^\s*(\d+(?:\.\d+)?)\s*[\/:]\s*(\d+(?:\.\d+)?)\s*$/', (string) $imageRatio, $m) ? $m[1].' / '.$m[2] : (is_numeric($imageRatio) ? (string) $imageRatio : '16 / 9'));
    $hasMedia = $image || isset($media);
    $hasMeta = $category || $date || isset($meta);
    $hasBody = $slot->isNotEmpty();
    $hasHeader = isset($header) || $title || $description || $hasMeta || $author || isset($legend) || isset($actions);
    $id = $attributes->get('id') ? $attributes->get('id').'-title' : \Milled\Milled::id('card', $attributes);
    $labelled = $title && in_array($tag, ['section', 'article'], true);
    $classes = [
        'milled-card',
        'milled-card--inset' => $inset,
        'milled-card--flush' => $flush,
        "milled-card--{$tone}" => $tone !== 'neutral',
        'milled-card--framed milled-glow-card' => $framed,
        'milled-glow-card--plain' => $framed && ! $glowTone,
        "milled-card--glow-{$glowTone}" => $inset && $glowTone,
        'milled-card--linked' => (bool) $href,
        "milled-card--media-{$position}" => $hasMedia,
        'milled-card--bodyless' => ! $hasBody && ! isset($footer),
        'milled-card--controls' => isset($controls),
    ];
@endphp

<{{ $tag }} {{ $attributes->class($classes) }} @if ($framed && $glowTone === 'accent') data-tone="accent" @endif @if ($labelled) aria-labelledby="{{ $id }}" @endif>
    <div @class(['milled-card__layout', 'milled-glow-card__inner' => $framed])>
        @if ($href && ! $title)
            {{-- Ohne Titel braucht der Link einen Namen: label, sonst der Alternativtext des Bildes (Befund C4-50) --}}
            @php
                $linkName = $label ?: ($imageAlt ?: null);
                // Hinweis im Log (lokal und in Tests), ohne die Seite abzubrechen
                if ($linkName === null && app()->environment('local', 'testing')) {
                    logger()->warning('milled:card: href without title needs a label, otherwise the link has no accessible name.', ['href' => $href]);
                }
            @endphp
            <a class="milled-card__link" href="{{ $href }}" @if ($linkName) aria-label="{{ $linkName }}" @endif></a>
        @endif
        @if ($hasMedia)
            <div class="milled-card__media" style="--milled-card-ratio: {{ $ratio }}">
                @if ($image)<img class="milled-card__image" src="{{ $image }}" alt="{{ $imageAlt }}" loading="lazy" />@endif
                @isset($media){{ $media }}@endisset
            </div>
        @endif
        <div class="milled-card__main">
            @isset($header)
                <div class="milled-card__header">{{ $header }}</div>
            @elseif ($hasHeader)
                <div class="milled-card__header">
                    <div class="milled-card__heading">
                        @if ($hasMeta)
                            <div class="milled-card__meta">
                                @if ($category)<milled:badge :tone="$categoryTone" size="sm">{{ $category }}</milled:badge>@endif
                                @if ($date)<span>{{ $date }}</span>@endif
                                @isset($meta){{ $meta }}@endisset
                            </div>
                        @endif
                        @if ($title)
                            <h{{ $heading }} {!! $labelled ? 'id="'.e($id).'" ' : '' !!}class="milled-card__title">@if ($href)<a class="milled-card__link" href="{{ $href }}">{{ $title }}</a>@else{{ $title }}@endif</h{{ $heading }}>
                        @endif
                        @if ($description)<p class="milled-card__description">{{ $description }}</p>@endif
                        @if ($author)<div class="milled-card__author"><milled:avatar :name="$author" size="xs" />{{ $author }}</div>@endif
                    </div>
                    @isset($legend)<div class="milled-card__legend">{{ $legend }}</div>@endisset
                    @isset($actions)<div class="milled-card__actions">{{ $actions }}</div>@endisset
                </div>
            @endisset
            @if ($hasBody)<div class="milled-card__body">{{ $slot }}</div>@endif
            @isset($footer)<div class="milled-card__footer">{{ $footer }}</div>@endisset
        </div>
    </div>
    @isset($controls)<div class="milled-card__controls">{{ $controls }}</div>@endisset
</{{ $tag }}>

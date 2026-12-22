{{--
    Milled – Image (Bild mit allem, was dazugehört)

    Was: Ein Bild mit Alternativtext, festem Seitenverhältnis (kein Springen beim Laden), srcset/sizes, optional <picture> mit
         AVIF/WebP, Lazy Loading, Platzhalter, Ersatzfläche bei Ladefehler, Beschriftung sowie Zuschnitt (cover, contain …) und
         Mischmodus (multiply …) mit Hintergrundfarbe.
    Warum: Der Alternativtext ist Pflicht: ohne alt (und ohne decorative) erscheint im Debug-Modus ein roter Rahmen am Bild.
           width und height verhindern Layout-Sprünge, loading="lazy" spart Daten, priority setzt das Bild über dem Falz zuerst.

    Props:
      src          Bild-Adresse (Pflicht): eine Datei aus resources/ (z. B. resources/images/foto.jpg) geht automatisch durch Vite::asset(), sonst gilt die Adresse so wie sie ist (z. B. /bilder/foto.jpg, https://…)
      alt          Alternativtext (Pflicht, außer decorative); beschreibt, was das Bild zeigt
      decorative   true = reine Dekoration: leerer Alternativtext, für Screenreader unsichtbar (Standard: false)
      width        Breite des Originals in Pixeln (verhindert Layout-Sprünge; zusammen mit height)
      height       Höhe des Originals in Pixeln
      ratio        Seitenverhältnis des Rahmens, z. B. 16/9, 4/3, 1/1; das Bild wird passend zugeschnitten (fit)
      fit          cover | contain | fill | none | scale-down: wie das Bild den Rahmen füllt (Standard: cover); wirkt mit ratio
      position     Ausschnitt im Rahmen, z. B. top, center, "50% 20%" (Standard: center)
      blend        normal | multiply | screen | overlay | darken | lighten | color-dodge | color-burn | hard-light | soft-light | difference | exclusion | hue | saturation | color | luminosity: Mischmodus des Bildes mit der Farbe dahinter (Standard: normal)
      tint         Farbe hinter dem Bild (CSS-Farbe oder Token wie var(--color-milled-primary)); mit blend="multiply" färbt sie das Bild ein
      rounded      none | sm | md | lg | full: Eckenradius (Standard: none)
      srcset       fertiger srcset-Wert, z. B. "/a-480.jpg 480w, /a-960.jpg 960w"
      widths       Liste von Breiten, z. B. [480, 960, 1440]; erzeugt srcset aus pattern
      pattern      Adress-Muster mit {w}, z. B. "/img/{w}/foto.jpg" oder "resources/images/foto-{w}.jpg"; gilt zusammen mit widths
      sizes        Anzeigebreiten für den Browser, z. B. "(min-width: 64rem) 50vw, 100vw" (Standard: 100vw, sobald ein srcset gesetzt ist)
      sources      Liste für <picture>, z. B. [['type' => 'image/avif', 'pattern' => '/img/{w}/foto.avif']]; jeder Eintrag kennt type, media, srcset, sizes oder pattern (mit widths dieser Komponente)
      priority     true = Bild über dem Falz: sofort laden, hohe Priorität (statt lazy)
      loading      lazy | eager (Standard: lazy, mit priority: eager)
      placeholder  Farbe oder Vorschaubild (Adresse, data:-URI), das hinter dem Bild bis zum Laden steht
      caption      Bildunterschrift; macht aus dem Bild eine figure mit figcaption
    Slots:
      default  Inhalt, der gezeigt wird, wenn das Bild nicht geladen werden kann (Standard: Text mit Symbol)
--}}
@props(['src', 'alt' => null, 'decorative' => false, 'width' => null, 'height' => null, 'ratio' => null, 'fit' => 'cover', 'position' => null, 'blend' => 'normal', 'tint' => null, 'rounded' => 'none', 'srcset' => null, 'widths' => [], 'pattern' => null, 'sizes' => null, 'sources' => [], 'priority' => false, 'loading' => null, 'placeholder' => null, 'caption' => null])

@php
    // Dateien aus resources/ laufen durch Vite (gehashter Dateiname, richtiger Pfad im Build); alles andere bleibt unverändert
    $resolve = function (?string $url): ?string {
        if ($url === null || ! str_starts_with($url, 'resources/')) {
            return $url;
        }

        try {
            return \Illuminate\Support\Facades\Vite::asset($url);
        } catch (\Exception $exception) {
            // Fehlt die Datei im Build (oder der Build ganz), soll ein Bild nicht die ganze Seite mit einem 500 beenden: Der Fehler wird gemeldet,
            // das Bild zeigt seine Ersatzfläche.
            report($exception);

            return asset($url);
        }
    };
    $fit = in_array($fit, ['cover', 'contain', 'fill', 'none', 'scale-down'], true) ? $fit : 'cover';
    $rounded = in_array($rounded, ['none', 'sm', 'md', 'lg', 'full'], true) ? $rounded : 'none';
    $blendModes = ['normal', 'multiply', 'screen', 'overlay', 'darken', 'lighten', 'color-dodge', 'color-burn', 'hard-light', 'soft-light', 'difference', 'exclusion', 'hue', 'saturation', 'color', 'luminosity'];
    $blend = in_array($blend, $blendModes, true) ? $blend : 'normal';
    $priority = \Milled\Props::bool($priority);
    $loading = $priority ? 'eager' : (in_array($loading, ['lazy', 'eager'], true) ? $loading : 'lazy');

    $ratio = $ratio !== null ? str_replace(':', '/', trim((string) $ratio)) : null;
    $ratio = $ratio !== null && preg_match('/^\d+(\.\d+)?(\s*\/\s*\d+(\.\d+)?)?$/', $ratio) ? $ratio : null;

    $isDecorative = \Milled\Props::bool($decorative);
    $missingAlt = $alt === null && ! $isDecorative && config('app.debug');
    $altText = $isDecorative ? '' : (string) ($alt ?? '');

    $buildSet = function (?string $set, ?string $template) use ($widths, $resolve): ?string {
        if ($set) {
            return collect(explode(',', $set))->map(fn ($part) => preg_replace_callback('/^\s*(\S+)/', fn ($m) => ' '.$resolve($m[1]), $part))->map(fn ($part) => trim($part))->implode(', ');
        }

        if ($template && count($widths) > 0) {
            return collect($widths)->map(fn ($w) => $resolve(str_replace('{w}', (string) (int) $w, $template)).' '.(int) $w.'w')->implode(', ');
        }

        return null;
    };

    $mainSet = $buildSet($srcset, $pattern);
    $mainSizes = $mainSet ? ($sizes ?? '100vw') : null;

    $pictureSources = collect($sources)->map(function ($source) use ($buildSet, $sizes) {
        $set = $buildSet($source['srcset'] ?? null, $source['pattern'] ?? null);

        return $set ? ['type' => $source['type'] ?? null, 'media' => $source['media'] ?? null, 'srcset' => $set, 'sizes' => $source['sizes'] ?? $sizes ?? '100vw'] : null;
    })->filter()->values();

    // Datengetriebene Werte nur als --milled-image-*-Variablen (Vertrag 3.2); ein Wert darf keine weitere Deklaration öffnen
    $cssValue = fn ($value) => is_string($value) && trim($value) !== '' && ! preg_match('/[;{}<>]/', $value) ? trim($value) : null;
    $cssUrl = fn (string $url) => 'url("'.strtr($url, ['"' => '%22', "'" => '%27', '(' => '%28', ')' => '%29', '\\' => '%5C', "\n" => '', "\r" => '']).'")';

    $vars = [];
    if ($ratio) {
        $vars['--milled-image-ratio'] = $ratio;
    }
    if ($cssValue($tint)) {
        $vars['--milled-image-bg'] = $cssValue($tint);
    }
    if ($placeholder) {
        $placeholder = (string) $placeholder;
        $isPicture = str_starts_with($placeholder, 'data:') || str_contains($placeholder, '/') || str_starts_with($placeholder, 'url(');
        if ($isPicture) {
            $vars['--milled-image-placeholder'] = $cssUrl(str_starts_with($placeholder, 'url(') ? trim(substr($placeholder, 4), ')"\' ') : $placeholder);
        } elseif ($cssValue($placeholder)) {
            $vars['--milled-image-bg'] = $cssValue($placeholder);
        }
    }
    if ($blend !== 'normal') {
        $vars['--milled-image-blend'] = $blend;
    }
    if ($cssValue($position)) {
        $vars['--milled-image-position'] = $cssValue($position);
    }
    $style = collect($vars)->map(fn ($value, $name) => "{$name}: {$value}")->implode('; ');

    $frameClasses = ['milled-image', "milled-image--fit-{$fit}", "milled-image--rounded-{$rounded}", 'milled-image--ratio' => (bool) $ratio, 'milled-image--blend' => $blend !== 'normal'];
@endphp

@if ($caption)<figure {{ $attributes->class(['milled-figure']) }}>@endif
<div
    {{ ($caption ? new \Illuminate\View\ComponentAttributeBag() : $attributes)->class($frameClasses) }}
    @if ($style !== '') style="{{ $style }}" @endif
    x-data="{ failed: false }"
    x-init="const image = $el.querySelector('img'); if (image && image.complete && ! image.naturalWidth) { failed = true }"
    x-on:error.capture="failed = true"
>
    @if ($pictureSources->isNotEmpty())
        <picture>
            @foreach ($pictureSources as $source)
                <source @if ($source['type']) type="{{ $source['type'] }}" @endif @if ($source['media']) media="{{ $source['media'] }}" @endif srcset="{{ $source['srcset'] }}" sizes="{{ $source['sizes'] }}">
            @endforeach
            <img src="{{ $resolve($src) }}" alt="{{ $altText }}" @if ($mainSet) srcset="{{ $mainSet }}" sizes="{{ $mainSizes }}" @endif @if ($width) width="{{ (int) $width }}" @endif @if ($height) height="{{ (int) $height }}" @endif loading="{{ $loading }}" decoding="async" @if ($priority) fetchpriority="high" @endif @if ($missingAlt) data-missing-alt @endif @if ($isDecorative) aria-hidden="true" @endif x-bind:hidden="failed" class="milled-image__img">
        </picture>
    @else
        <img src="{{ $resolve($src) }}" alt="{{ $altText }}" @if ($mainSet) srcset="{{ $mainSet }}" sizes="{{ $mainSizes }}" @endif @if ($width) width="{{ (int) $width }}" @endif @if ($height) height="{{ (int) $height }}" @endif loading="{{ $loading }}" decoding="async" @if ($priority) fetchpriority="high" @endif @if ($missingAlt) data-missing-alt @endif @if ($isDecorative) aria-hidden="true" @endif x-bind:hidden="failed" class="milled-image__img">
    @endif
    {{-- Dekorativ: auch die Ersatzfläche bleibt stumm; sonst trägt sie den Namen, das kaputte Bild ist per hidden ausgeblendet (Befund C1-51) --}}
    <div class="milled-image__fallback" x-show="failed" x-cloak @if ($isDecorative) aria-hidden="true" @else role="img" aria-label="{{ $altText !== '' ? $altText : __('milled::milled.image.failed') }}" @endif>
        @if (! $slot->isEmpty())
            {{ $slot }}
        @else
            <milled:icon name="photo" class="milled-image__fallback-icon" />
            <span>{{ __('milled::milled.image.failed') }}</span>
        @endif
    </div>
</div>
@if ($caption)
    <figcaption class="milled-figure__caption">{{ $caption }}</figcaption>
</figure>
@endif

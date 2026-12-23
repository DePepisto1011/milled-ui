{{--
    Milled – Chart (Diagramm als SVG, ohne JavaScript)

    Was: Zeichnet Linien-, Flächen-, Balken-, Sparkline-, Halftone-(Punkte-), Donut-, Kreis-, Radial-, Radar- und Kombi-Diagramme direkt auf dem Server.
    Warum: Kein Chart-Framework nötig, die Diagramme laden sofort und sind per Screenreader lesbar
           (verstecktes Daten-Tabellen-Pendant + Beschriftung). Beim Darüberfahren zeigt eine Karte die Werte.

    Props:
      type    line | area | bar | composed | sparkline | halftone | donut | pie | radial | gauge | radar (Standard: line).
              donut, pie, radial und gauge zeichnet die Unterkomponente chart-round (Props: center, caption, max, thickness),
              radar die Unterkomponente chart-radar (Props: max, levels, fill)
      types   nur bei type="composed": Art je Reihe, z. B. ['Umsatz' => 'bar', 'Ziel' => 'line', 'Prognose' => 'area'] (bar | line | area; Standard: bar).
              Alle Reihen teilen sich die Achse; Balken stehen nebeneinander, Flächen dahinter, Linien davor
      data    eine Liste von Zahlen [3, 5, 2] ODER mehrere Reihen ['Umsatz' => [..], 'Kosten' => [..]]
      labels  Beschriftungen der x-Achse (gleiche Anzahl wie Werte; bei mehr als 10 wird nur jede n-te gezeichnet)
      height  Höhe in Pixeln des Zeichenbereichs (Standard: 220)
      label   Kurzbeschreibung für Screenreader
      legend  false = Legende bei mehreren Reihen ausblenden
      unit    Einheit, die an Werte im Tooltip gehängt wird (z. B. "€")
      tooltip  true = beim Darüberfahren/Berühren erscheint eine Karte mit Titel und den Werten aller Reihen samt Hilfslinie (Linie, Fläche, Balken; Standard: true)
      dots     true = Punkte an allen Werten zeigen, sonst nur am Wert unter dem Zeiger (nur Linie und Fläche; Standard: false)
      colors   Farben der Reihen 1 bis 5 in dieser Reihenfolge: "primary", "accent", "info", "success", "warning", "danger", "neutral" oder ein CSS-Farbwert, z. B. ['primary', 'accent'] oder
               ['#2563eb', '#f5c400']; Lücken (null oder leer) behalten die Farbe der Palette. Ohne Angabe folgt die Palette der Primärfarbe
      stroke   Linienstärke in Pixeln (Standard: 2)
      stacked  true = Reihen übereinander stapeln statt nebeneinander (Balken) bzw. aufeinander (Fläche); Tooltip zeigt zusätzlich die Summe
      horizontal  true = Balken waagerecht (Beschriftungen links, Werte nach rechts); nur bei type="bar"
      animate  true = das Diagramm baut sich auf, sobald es ins Bild kommt (Linie zeichnet sich, Balken wachsen);
               false = sofort fertig. Bei "Bewegung reduzieren" im System immer ohne Animation (Standard: true)
      Sparkline-Breite: Standard 7rem (passt in eine Textzeile); über eine Karte mit style="--milled-sparkline-width: 100%"
--}}
@props(['type' => 'line', 'data' => [], 'labels' => [], 'height' => 220, 'label' => __('milled::milled.chart.label'), 'legend' => true, 'unit' => '', 'animate' => true, 'tooltip' => true, 'dots' => false, 'stroke' => 2, 'stacked' => false, 'horizontal' => false, 'types' => [], 'colors' => []])

@php
    $palette = \Milled\ChartPalette::style($colors);
    $animate = \Milled\Props::bool($animate);
    $tooltip = \Milled\Props::bool($tooltip);
    $legend = \Milled\Props::bool($legend);
    $dots = \Milled\Props::bool($dots);
    $stacked = \Milled\Props::bool($stacked);
    $horizontal = \Milled\Props::bool($horizontal);
@endphp

@if ($type === 'radar')
    {{-- Radar zeichnet chart-radar; max, levels und fill kommen über $attributes mit --}}
    <x-milled::chart-radar :data="$data" :labels="$labels" :height="$height" :label="$label" :legend="$legend" :unit="$unit" :animate="$animate" :tooltip="$tooltip" :dots="$dots" :stroke="$stroke" :palette="$palette" {{ $attributes }} />
@elseif (in_array($type, ['donut', 'pie', 'radial', 'gauge'], true))
    {{-- Runde Diagramme (Donut, Kreis, Radial, Tacho) zeichnet chart-round; center, caption, max und thickness kommen über $attributes mit --}}
    <x-milled::chart-round :type="$type" :data="$data" :labels="$labels" :height="$height" :label="$label" :legend="$legend" :unit="$unit" :animate="$animate" :tooltip="$tooltip" :palette="$palette" {{ $attributes }} />
@else
@php
    $type = in_array($type, ['line', 'area', 'bar', 'composed', 'sparkline', 'halftone'], true) ? $type : 'line';
    $stacked = $stacked && in_array($type, ['bar', 'area'], true);
    $horizontal = $horizontal && $type === 'bar';

    // Eine einfache Liste wird zu einer Reihe namens "Werte" (übersetzt; Spaltenkopf der Datentabelle).
    $isFlat = is_array($data) && count($data) > 0 && ! is_array(reset($data));
    $series = $isFlat ? [__('milled::milled.chart.values') => array_values($data)] : collect($data)->map(fn ($values) => array_values((array) $values))->all();
    $count = collect($series)->map(fn ($values) => count($values))->max() ?? 0;

    $format = fn ($number) => number_format((float) $number, floor((float) $number) == (float) $number ? 0 : 1, ',', '.');
    $uid = \Milled\Milled::id('chart', $attributes);
@endphp

@if ($count === 0)
    <p class="milled-chart__empty">{{ __('milled::milled.chart.empty') }}</p>
@else
    @php
        // Höchstwert auf eine "schöne" Zahl aufrunden (1, 2, 5 × 10^n), damit die Achse sauber beschriftet ist.
        $names = array_keys($series);
        $seriesCount = count($series);

        // Gestapelt: je Position die laufende Summe (cumTop = Oberkante, cumBase = Unterkante der Reihe s)
        $cumTop = [];
        $cumBase = [];
        $running = array_fill(0, $count, 0.0);
        foreach ($names as $s => $name) {
            for ($i = 0; $i < $count; $i++) {
                $cumBase[$s][$i] = $running[$i];
                $running[$i] += (float) ($series[$name][$i] ?? 0);
                $cumTop[$s][$i] = $running[$i];
            }
        }
        $rawMax = max(1e-9, $stacked ? (float) max($running) : (float) collect($series)->flatten()->max());
        $exponent = floor(log10($rawMax));
        $fraction = $rawMax / (10 ** $exponent);
        $niceFraction = $fraction <= 1 ? 1 : ($fraction <= 2 ? 2 : ($fraction <= 5 ? 5 : 10));
        $max = $niceFraction * (10 ** $exponent);

        $compact = in_array($type, ['sparkline'], true);
        // Sparklines sind klein: eine schmale Zeichenfläche verhindert, dass sie platt gedrückt aussehen.
        $width = $compact ? 120 : 600;
        $height = max(40, (int) $height);
        $left = $compact ? 0 : 44;
        $right = $compact ? 0 : 12;
        $top = $compact ? 4 : 12;
        $bottom = $compact ? 4 : (count($labels) > 0 ? 28 : 8);
        if ($horizontal) {
            // Waagerecht: links Platz für die Beschriftungen (nach der längsten geschätzt), unten die Werteachse
            $longest = max(array_map(fn ($text) => mb_strlen((string) $text), $labels ?: ['']));
            $left = count($labels) > 0 ? min(150, max(36, 14 + $longest * 6.5)) : 8;
            $right = 16;
            $top = 8;
            $bottom = 28;
        }
        $plotWidth = $width - $left - $right;
        $plotHeight = $height - $top - $bottom;
        $band = ($horizontal ? $plotHeight : $plotWidth) / $count;

        $y = fn ($value) => $top + (1 - min(1, max(0, $value / $max))) * $plotHeight;
        // Waagerechte Balken: Wert => x, Position => Mitte des Bandes in y
        $vx = fn ($value) => $left + min(1, max(0, $value / $max)) * $plotWidth;
        $cy = fn ($index) => $top + ($index + 0.5) * $band;
        $x = fn ($index) => in_array($type, ['bar', 'halftone', 'composed'], true)
            ? $left + ($index + 0.5) * $band
            : $left + ($count > 1 ? $index / ($count - 1) : 0.5) * $plotWidth;

        // Bei vielen Werten (z. B. 30 Tage) nur jede n-te Beschriftung zeichnen, damit sie sich nicht überlappen;
        // Tooltip und Datentabelle nennen weiterhin jede Beschriftung.
        $labelStep = max(1, (int) ceil($count / 10));

        // Tooltip: Positionen der Werte (in Einheiten der Zeichenfläche) und fertig formatierte Werte je Reihe
        $tipOn = $tooltip && in_array($type, ['line', 'area', 'bar', 'composed'], true);
        $tip = $tipOn ? [
            'width' => $width,
            'top' => $top,
            'plotHeight' => $plotHeight,
            'band' => round($band, 2),
            'bar' => in_array($type, ['bar', 'composed'], true),
            'horizontal' => $horizontal,
            'xs' => array_map(fn ($i) => round($horizontal ? $cy($i) : $x($i), 2), range(0, $count - 1)),
            'titles' => array_map(fn ($i) => (string) ($labels[$i] ?? $i + 1), range(0, $count - 1)),
            'series' => collect($series)->map(fn ($values, $name) => [
                'name' => $isFlat ? $label : (string) $name,
                'color' => 'var(--milled-chart-'.((array_search($name, $names, true) % 5) + 1).')',
                'values' => array_map(fn ($i) => isset($values[$i]) ? $format($values[$i]).$unit : '–', range(0, $count - 1)),
            ])->values()->when($stacked && $seriesCount > 1, fn ($rows) => $rows->push([
                'name' => __('milled::milled.chart.total'),
                'color' => 'var(--color-milled-muted)',
                'values' => array_map(fn ($i) => $format($running[$i]).$unit, range(0, $count - 1)),
            ]))->all(),
        ] : null;
    @endphp

    @php
        // Sparkline: statt einer ganzen Datentabelle eine Kurzbeschreibung (erster und letzter Wert) am SVG (Befund C5-19)
        $firstValues = reset($series);
        $sparkSummary = $compact && count($firstValues) > 0
            ? $label.': '.$format(reset($firstValues)).$unit.' → '.$format(end($firstValues)).$unit
            : $label;
    @endphp
    {{-- Mit Tooltip ist das Diagramm fokussierbar: Pfeile, Home und End wählen den Wert, Esc schließt die Karte. Den Namen liefert die
         Beschriftung der Datentabelle; das SVG selbst ist dann für Screenreader ausgeblendet (sonst doppelt gelesen). --}}
    <figure @if ($animate || $tipOn) x-data="milledChart(@js(['animate' => $animate]))" @endif @if ($tipOn) data-milled-chart-tip="{{ json_encode($tip) }}" x-bind:data-hover="active !== null" tabindex="0" x-on:keydown="key($event)" x-on:blur="leave()" @endif @unless ($compact) aria-labelledby="{{ $uid }}-caption" @endunless style="--milled-chart-stroke: {{ (float) $stroke }}; @if ($compact) --milled-chart-height: {{ $height }}px; @endif {{ $palette }}" {{ $attributes->class(['milled-chart', "milled-chart--{$type}", 'milled-chart--dots' => $dots, 'milled-chart--horizontal' => $horizontal, 'milled-chart--stacked' => $stacked]) }}>
        <svg @if ($tipOn) x-ref="svg" x-on:pointermove="move($event)" x-on:pointerdown="move($event)" x-on:pointerleave="leave()" @endif viewBox="0 0 {{ $width }} {{ $height }}" @if ($compact) role="img" aria-label="{{ $sparkSummary }}" @else aria-hidden="true" @endif preserveAspectRatio="{{ $compact ? 'none' : 'xMidYMid meet' }}">
            @if ($type === 'area' || $type === 'composed')
                <defs>
                    @foreach ($names as $s => $name)
                        <linearGradient id="{{ $uid }}-g{{ $s }}" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" class="milled-chart__stop milled-chart__stop--{{ ($s % 5) + 1 }}" />
                            <stop offset="100%" class="milled-chart__stop milled-chart__stop--end milled-chart__stop--{{ ($s % 5) + 1 }}" />
                        </linearGradient>
                    @endforeach
                </defs>
            @endif

            @if ($horizontal)
                {{-- Waagerechte Balken: senkrechte Hilfslinien mit Werten unten, Beschriftungen links --}}
                @for ($t = 0; $t <= 4; $t++)
                    @php $tickX = round($vx($max * $t / 4), 2) @endphp
                    <line class="milled-chart__grid" x1="{{ $tickX }}" x2="{{ $tickX }}" y1="{{ $top }}" y2="{{ $top + $plotHeight }}" />
                    <text class="milled-chart__tick" x="{{ $tickX }}" y="{{ $height - 8 }}" text-anchor="middle">{{ $format($max * $t / 4) }}</text>
                @endfor
                @foreach ($labels as $i => $text)
                    @if ($i < $count)
                        <text class="milled-chart__tick" x="{{ $left - 8 }}" y="{{ round($cy($i), 2) + 4 }}" text-anchor="end">{{ $text }}</text>
                    @endif
                @endforeach
            @endif

            {{-- Hilfslinien und Werte der y-Achse --}}
            @unless ($compact || $type === 'halftone' || $horizontal)
                @for ($t = 0; $t <= 4; $t++)
                    @php $tickValue = $max * $t / 4 @endphp
                    <line class="milled-chart__grid" x1="{{ $left }}" x2="{{ $width - $right }}" y1="{{ round($y($tickValue), 2) }}" y2="{{ round($y($tickValue), 2) }}" />
                    <text class="milled-chart__tick" x="{{ $left - 8 }}" y="{{ round($y($tickValue), 2) + 4 }}" text-anchor="end">{{ $format($tickValue) }}</text>
                @endfor
            @endunless

            {{-- Beschriftung der x-Achse --}}
            @unless ($compact || $horizontal)
                @foreach ($labels as $i => $text)
                    @if ($i < $count && $i % $labelStep === 0)
                        <text class="milled-chart__tick" x="{{ round($x($i), 2) }}" y="{{ $height - 8 }}" text-anchor="middle">{{ $text }}</text>
                    @endif
                @endforeach
            @endunless

            @if ($tipOn)
                {{-- Hilfslinie (Linie/Fläche) bzw. Hintergrundbalken (Balken) am Wert unter dem Zeiger --}}
                @if ($horizontal)
                    <rect class="milled-chart__cursor" x-cloak x-show="active !== null" x="{{ $left }}" x-bind:y="cursorX - {{ round($band, 2) }} / 2" width="{{ round($plotWidth, 2) }}" height="{{ round($band, 2) }}" rx="6" />
                @elseif ($type === 'bar' || $type === 'composed')
                    <rect class="milled-chart__cursor" x-cloak x-show="active !== null" x-bind:x="cursorX - {{ round($band, 2) }} / 2" y="{{ $top }}" width="{{ round($band, 2) }}" height="{{ round($plotHeight, 2) }}" rx="6" />
                @else
                    <line class="milled-chart__cursor" x-cloak x-show="active !== null" x-bind:x1="cursorX" x-bind:x2="cursorX" y1="{{ $top }}" y2="{{ $top + $plotHeight }}" />
                @endif
            @endif

            {{-- Die gezeichneten Werte in einer Gruppe: daran hängt die Einblend-Animation (chart.css); --milled-i staffelt sie --}}
            <g class="milled-chart__plot">
            @if ($type === 'bar' && $stacked)
                {{-- Gestapelt: pro Position ein Balken aus Abschnitten (je Reihe einer), 1 px Abstand dazwischen --}}
                @php $stackThickness = $horizontal ? min(30, $band * 0.55) : min(64, $band * 0.55) @endphp
                @foreach ($names as $s => $name)
                    @for ($i = 0; $i < $count; $i++)
                        @if ($horizontal)
                            @php
                                $segX = $vx($cumBase[$s][$i]) + 1;
                                $segW = max(0, $vx($cumTop[$s][$i]) - $vx($cumBase[$s][$i]) - 2);
                            @endphp
                            <rect class="milled-chart__bar milled-chart__s{{ ($s % 5) + 1 }}" x="{{ round($segX, 2) }}" y="{{ round($cy($i) - $stackThickness / 2, 2) }}" width="{{ round($segW, 2) }}" height="{{ round($stackThickness, 2) }}" rx="{{ min(4, $stackThickness / 2) }}" style="--milled-i: {{ $i }}" @if ($tipOn) x-bind:data-active="active === {{ $i }}" @endif>
                                @unless ($tipOn)<title>{{ ($labels[$i] ?? $i + 1) }} · {{ $name }}: {{ $format($series[$name][$i] ?? 0) }}{{ $unit }}</title>@endunless
                            </rect>
                        @else
                            @php
                                $segY = $y($cumTop[$s][$i]) + 1;
                                $segH = max(0, $y($cumBase[$s][$i]) - $y($cumTop[$s][$i]) - 2);
                            @endphp
                            <rect class="milled-chart__bar milled-chart__s{{ ($s % 5) + 1 }}" x="{{ round($x($i) - $stackThickness / 2, 2) }}" y="{{ round($segY, 2) }}" width="{{ round($stackThickness, 2) }}" height="{{ round($segH, 2) }}" rx="{{ min(4, $stackThickness / 2) }}" style="--milled-i: {{ $i }}" @if ($tipOn) x-bind:data-active="active === {{ $i }}" @endif>
                                @unless ($tipOn)<title>{{ ($labels[$i] ?? $i + 1) }} · {{ $name }}: {{ $format($series[$name][$i] ?? 0) }}{{ $unit }}</title>@endunless
                            </rect>
                        @endif
                    @endfor
                @endforeach
            @elseif ($type === 'bar')
                @php
                    $groupWidth = $band * 0.68;
                    $gap = 3;
                    $barWidth = max(2, ($groupWidth - $gap * ($seriesCount - 1)) / $seriesCount);
                @endphp
                @foreach ($series as $name => $values)
                    @php $s = array_search($name, $names, true) @endphp
                    @foreach ($values as $i => $value)
                        @if ($horizontal)
                            <rect class="milled-chart__bar milled-chart__s{{ ($s % 5) + 1 }}" x="{{ $left }}" y="{{ round($cy($i) - $groupWidth / 2 + $s * ($barWidth + $gap), 2) }}" width="{{ round(max(0, $vx($value) - $left), 2) }}" height="{{ round($barWidth, 2) }}" rx="{{ min(6, $barWidth / 2) }}" style="--milled-i: {{ $i }}" @if ($tipOn) x-bind:data-active="active === {{ $i }}" @endif>
                                @unless ($tipOn)<title>{{ ($labels[$i] ?? $i + 1) }} · {{ $name }}: {{ $format($value) }}{{ $unit }}</title>@endunless
                            </rect>
                        @else
                            @php $barX = $x($i) - $groupWidth / 2 + $s * ($barWidth + $gap) @endphp
                            <rect class="milled-chart__bar milled-chart__s{{ ($s % 5) + 1 }}" x="{{ round($barX, 2) }}" y="{{ round($y($value), 2) }}" width="{{ round($barWidth, 2) }}" height="{{ round(max(0, $top + $plotHeight - $y($value)), 2) }}" rx="{{ min(6, $barWidth / 2) }}" style="--milled-i: {{ $i }}" @if ($tipOn) x-bind:data-active="active === {{ $i }}" @endif>
                                @unless ($tipOn)<title>{{ ($labels[$i] ?? $i + 1) }} · {{ $name }}: {{ $format($value) }}{{ $unit }}</title>@endunless
                            </rect>
                        @endif
                    @endforeach
                @endforeach
            @elseif ($type === 'composed')
                @php
                    // Art je Reihe; Balken teilen sich die Breite des Bandes, Flächen liegen dahinter, Linien davor
                    $sTypes = [];
                    foreach ($names as $s => $name) {
                        $sTypes[$s] = in_array($types[$name] ?? 'bar', ['bar', 'line', 'area'], true) ? ($types[$name] ?? 'bar') : 'bar';
                    }
                    $barIndex = array_flip(array_keys(array_filter($sTypes, fn ($kind) => $kind === 'bar')));
                    $barCount = max(1, count($barIndex));
                    $groupWidth = $band * 0.68;
                    $gap = 3;
                    $barWidth = max(2, ($groupWidth - $gap * ($barCount - 1)) / $barCount);
                    $pathOf = fn (array $values) => 'M'.collect($values)->map(fn ($value, $i) => round($x($i), 2).','.round($y($value), 2))->implode(' L');
                @endphp
                @foreach ($names as $s => $name)
                    @if ($sTypes[$s] === 'area')
                        @php $values = array_values($series[$name]); @endphp
                        <path d="{{ $pathOf($values) }} L{{ round($x(count($values) - 1), 2) }},{{ round($top + $plotHeight, 2) }} L{{ round($x(0), 2) }},{{ round($top + $plotHeight, 2) }} Z" fill="url(#{{ $uid }}-g{{ $s }})" stroke="none" />
                    @endif
                @endforeach
                @foreach ($names as $s => $name)
                    @if ($sTypes[$s] === 'bar')
                        @foreach (array_values($series[$name]) as $i => $value)
                            @php $barX = $x($i) - $groupWidth / 2 + $barIndex[$s] * ($barWidth + $gap) @endphp
                            <rect class="milled-chart__bar milled-chart__s{{ ($s % 5) + 1 }}" x="{{ round($barX, 2) }}" y="{{ round($y($value), 2) }}" width="{{ round($barWidth, 2) }}" height="{{ round(max(0, $top + $plotHeight - $y($value)), 2) }}" rx="{{ min(6, $barWidth / 2) }}" style="--milled-i: {{ $i }}" @if ($tipOn) x-bind:data-active="active === {{ $i }}" @endif>
                                @unless ($tipOn)<title>{{ ($labels[$i] ?? $i + 1) }} · {{ $name }}: {{ $format($value) }}{{ $unit }}</title>@endunless
                            </rect>
                        @endforeach
                    @endif
                @endforeach
                @foreach ($names as $s => $name)
                    @if ($sTypes[$s] !== 'bar')
                        @php $values = array_values($series[$name]); @endphp
                        <path class="milled-chart__line milled-chart__s{{ ($s % 5) + 1 }}" d="{{ $pathOf($values) }}" fill="none" />
                        @foreach ($values as $i => $value)
                            <circle class="milled-chart__point milled-chart__s{{ ($s % 5) + 1 }}" cx="{{ round($x($i), 2) }}" cy="{{ round($y($value), 2) }}" r="4" style="--milled-i: {{ $i }}; --milled-n: {{ $count }}" @if ($tipOn) x-bind:data-active="active === {{ $i }}" @endif>
                                @unless ($tipOn)<title>{{ ($labels[$i] ?? $i + 1) }} · {{ $name }}: {{ $format($value) }}{{ $unit }}</title>@endunless
                            </circle>
                        @endforeach
                    @endif
                @endforeach
            @elseif ($type === 'halftone')
                @php
                    $rows = 10;
                    $cell = $plotHeight / $rows;
                    $radius = min($band, $cell) * 0.34;
                    $values = array_values(reset($series));
                @endphp
                @foreach ($values as $i => $value)
                    @php $level = (int) round(min(1, max(0, $value / $max)) * $rows) @endphp
                    <g>
                        <title>{{ ($labels[$i] ?? $i + 1) }}: {{ $format($value) }}{{ $unit }}</title>
                        @for ($r = 0; $r < $rows; $r++)
                            <circle class="milled-chart__dot {{ $r < $level ? 'milled-chart__dot--on' : '' }}" cx="{{ round($x($i), 2) }}" cy="{{ round($top + $plotHeight - ($r + 0.5) * $cell, 2) }}" r="{{ round($radius, 2) }}" style="--milled-i: {{ $i }}; --milled-r: {{ $r }}" />
                        @endfor
                    </g>
                @endforeach
            @else
                @foreach ($series as $name => $values)
                    @php
                        $s = array_search($name, $names, true);
                        // Gestapelt liegt die Linie auf der Oberkante der Reihe (laufende Summe), die Fläche reicht bis zur Unterkante der Reihe darunter
                        $plotted = $stacked ? $cumTop[$s] : array_values($values);
                        $points = collect($plotted)->map(fn ($value, $i) => round($x($i), 2).','.round($y($value), 2));
                        $line = 'M'.$points->implode(' L');
                        $lowerEdge = $stacked
                            ? collect($cumBase[$s])->map(fn ($value, $i) => round($x($i), 2).','.round($y($value), 2))->reverse()->implode(' L')
                            : round($x(count($values) - 1), 2).','.round($top + $plotHeight, 2).' L'.round($x(0), 2).','.round($top + $plotHeight, 2);
                        $area = $line.' L'.$lowerEdge.' Z';
                    @endphp
                    @if ($type === 'area')
                        <path d="{{ $area }}" fill="url(#{{ $uid }}-g{{ $s }})" stroke="none" />
                    @endif
                    <path class="milled-chart__line milled-chart__s{{ ($s % 5) + 1 }}" d="{{ $line }}" fill="none" />
                    @if ($compact)
                        @php $lastIndex = count($values) - 1 @endphp
                        {{-- Der letzte Punkt ist ein Strich der Länge null mit runden Enden, damit er bei jeder Breite ein Kreis bleibt (die Zeichenfläche wird gestreckt) --}}
                <path class="milled-chart__tip milled-chart__s{{ ($s % 5) + 1 }}" d="M{{ round($x($lastIndex), 2) }},{{ round($y($plotted[$lastIndex]), 2) }}h0" />
                    @else
                        @foreach ($values as $i => $value)
                            <circle class="milled-chart__point milled-chart__s{{ ($s % 5) + 1 }}" cx="{{ round($x($i), 2) }}" cy="{{ round($y($plotted[$i]), 2) }}" r="4" style="--milled-i: {{ $i }}; --milled-n: {{ $count }}" @if ($tipOn) x-bind:data-active="active === {{ $i }}" @endif>
                                @unless ($tipOn)<title>{{ ($labels[$i] ?? $i + 1) }} · {{ $name }}: {{ $format($value) }}{{ $unit }}</title>@endunless
                            </circle>
                        @endforeach
                    @endif
                @endforeach
            @endif
            </g>
        </svg>

        @if ($tipOn)
            {{-- Tooltip-Karte: nur für Mauszeiger/Touch, Screenreader nutzen die Datentabelle unten --}}
            <div class="milled-chart__tooltip" x-cloak x-show="active !== null" x-bind:style="tipStyle" aria-hidden="true">
                <div class="milled-chart__tooltip-title" x-show="title" x-text="title"></div>
                <template x-for="row in rows" x-bind:key="row.name">
                    <div class="milled-chart__tooltip-row">
                        <i class="milled-chart__tooltip-dot" x-bind:style="'background:' + row.color"></i>
                        <span x-text="row.name"></span>
                        <b x-text="row.value"></b>
                    </div>
                </template>
            </div>
        @endif

        @if ($legend && $seriesCount > 1)
            <figcaption class="milled-chart__legend">
                @foreach ($names as $s => $name)
                    <span><i class="milled-chart__swatch milled-chart__s{{ ($s % 5) + 1 }}"></i>{{ $name }}</span>
                @endforeach
            </figcaption>
        @endif

        {{-- Daten als Tabelle für Screenreader. In einem versteckten div: Tabellen ignorieren eine Breite von 1 px
             und würden sonst unsichtbar über den Rand ragen (waagerechter Scrollbalken auf der Seite).
             Sparklines (oft in Tabellenzellen) bekommen keine verschachtelte Tabelle, sondern die Kurzbeschreibung am SVG. --}}
        @unless ($compact)
        <div class="milled-sr-only">
            <table>
                <caption id="{{ $uid }}-caption">{{ $label }}</caption>
                <thead><tr><th>{{ __('milled::milled.chart.position') }}</th>@foreach ($names as $name)<th>{{ $name }}</th>@endforeach</tr></thead>
                <tbody>
                    @for ($i = 0; $i < $count; $i++)
                        <tr><th>{{ $labels[$i] ?? $i + 1 }}</th>@foreach ($series as $values)<td>{{ isset($values[$i]) ? $format($values[$i]).$unit : '' }}</td>@endforeach</tr>
                    @endfor
                </tbody>
            </table>
        </div>
        @endunless
    </figure>
@endif
@endif

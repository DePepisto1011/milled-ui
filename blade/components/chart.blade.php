{{--
    Milled – Chart (Diagramm als SVG, ohne JavaScript)

    Was: Zeichnet Linien-, Flächen-, Balken-, Sparkline- und Halftone-(Punkte-)Diagramme direkt auf dem Server.
    Warum: Kein Chart-Framework nötig, die Diagramme laden sofort und sind per Screenreader lesbar
           (verstecktes Daten-Tabellen-Pendant + Beschriftung). Beim Hover zeigt der Browser den Wert als Tooltip.

    Props:
      type    line | area | bar | sparkline | halftone (Standard: line)
      data    eine Liste von Zahlen [3, 5, 2] ODER mehrere Reihen ['Umsatz' => [..], 'Kosten' => [..]]
      labels  Beschriftungen der x-Achse (gleiche Anzahl wie Werte; bei mehr als 10 wird nur jede n-te gezeichnet)
      height  Höhe in Pixeln des Zeichenbereichs (Standard: 220)
      label   Kurzbeschreibung für Screenreader
      legend  false = Legende bei mehreren Reihen ausblenden
      unit    Einheit, die an Werte im Tooltip gehängt wird (z. B. "€")
      tooltip  true = beim Darüberfahren/Berühren erscheint eine Karte mit Titel und den Werten aller Reihen samt Hilfslinie (Linie, Fläche, Balken; Standard: true)
      dots     true = Punkte an allen Werten zeigen, sonst nur am Wert unter dem Zeiger (nur Linie und Fläche; Standard: false)
      stroke   Linienstärke in Pixeln (Standard: 2)
      animate  true = das Diagramm baut sich auf, sobald es ins Bild kommt (Linie zeichnet sich, Balken wachsen);
               false = sofort fertig. Bei "Bewegung reduzieren" im System immer ohne Animation (Standard: true)
      Sparkline-Breite: Standard 7rem (passt in eine Textzeile); über eine Karte mit style="--milled-sparkline-width: 100%"
--}}
@props(['type' => 'line', 'data' => [], 'labels' => [], 'height' => 220, 'label' => __('milled::milled.chart.label'), 'legend' => true, 'unit' => '', 'animate' => true, 'tooltip' => true, 'dots' => false, 'stroke' => 2])

@php
    $type = in_array($type, ['line', 'area', 'bar', 'sparkline', 'halftone'], true) ? $type : 'line';

    // Eine einfache Liste wird zu einer Reihe namens "Werte".
    $isFlat = is_array($data) && count($data) > 0 && ! is_array(reset($data));
    $series = $isFlat ? ['Werte' => array_values($data)] : collect($data)->map(fn ($values) => array_values((array) $values))->all();
    $count = collect($series)->map(fn ($values) => count($values))->max() ?? 0;

    $format = fn ($number) => number_format((float) $number, floor((float) $number) == (float) $number ? 0 : 1, ',', '.');
    $uid = 'milled-chart-'.substr(md5(json_encode($series).random_int(0, PHP_INT_MAX)), 0, 8);
@endphp

@if ($count === 0)
    <p class="milled-chart__empty">{{ __('milled::milled.chart.empty') }}</p>
@else
    @php
        // Höchstwert auf eine "schöne" Zahl aufrunden (1, 2, 5 × 10^n), damit die Achse sauber beschriftet ist.
        $rawMax = max(1e-9, (float) collect($series)->flatten()->max());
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
        $plotWidth = $width - $left - $right;
        $plotHeight = $height - $top - $bottom;
        $band = $plotWidth / $count;

        $y = fn ($value) => $top + (1 - min(1, max(0, $value / $max))) * $plotHeight;
        $x = fn ($index) => in_array($type, ['bar', 'halftone'], true)
            ? $left + ($index + 0.5) * $band
            : $left + ($count > 1 ? $index / ($count - 1) : 0.5) * $plotWidth;

        $names = array_keys($series);
        $seriesCount = count($series);

        // Bei vielen Werten (z. B. 30 Tage) nur jede n-te Beschriftung zeichnen, damit sie sich nicht überlappen;
        // Tooltip und Datentabelle nennen weiterhin jede Beschriftung.
        $labelStep = max(1, (int) ceil($count / 10));

        // Tooltip: Positionen der Werte (in Einheiten der Zeichenfläche) und fertig formatierte Werte je Reihe
        $tipOn = $tooltip && in_array($type, ['line', 'area', 'bar'], true);
        $tip = $tipOn ? [
            'width' => $width,
            'top' => $top,
            'plotHeight' => $plotHeight,
            'band' => round($band, 2),
            'bar' => $type === 'bar',
            'xs' => array_map(fn ($i) => round($x($i), 2), range(0, $count - 1)),
            'titles' => array_map(fn ($i) => (string) ($labels[$i] ?? $i + 1), range(0, $count - 1)),
            'series' => collect($series)->map(fn ($values, $name) => [
                'name' => $isFlat ? $label : (string) $name,
                'color' => 'var(--milled-chart-'.((array_search($name, $names, true) % 5) + 1).')',
                'values' => array_map(fn ($i) => isset($values[$i]) ? $format($values[$i]).$unit : '–', range(0, $count - 1)),
            ])->values()->all(),
        ] : null;
    @endphp

    <figure @if ($animate || $tipOn) x-data="milledChart(@js(['animate' => (bool) $animate, 'tip' => $tip]))" @endif @if ($tipOn) x-bind:data-hover="active !== null" @endif style="--milled-chart-stroke: {{ (float) $stroke }}" {{ $attributes->class(['milled-chart', "milled-chart--{$type}", 'milled-chart--dots' => $dots]) }}>
        <svg @if ($tipOn) x-ref="svg" x-on:pointermove="move($event)" x-on:pointerdown="move($event)" x-on:pointerleave="leave()" @endif viewBox="0 0 {{ $width }} {{ $height }}" role="img" aria-label="{{ $label }}" preserveAspectRatio="{{ $compact ? 'none' : 'xMidYMid meet' }}" @if ($compact) style="height: {{ $height }}px" @endif>
            @if ($type === 'area')
                <defs>
                    @foreach ($names as $s => $name)
                        <linearGradient id="{{ $uid }}-g{{ $s }}" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" style="stop-color: var(--milled-chart-{{ ($s % 5) + 1 }}); stop-opacity: 0.28" />
                            <stop offset="100%" style="stop-color: var(--milled-chart-{{ ($s % 5) + 1 }}); stop-opacity: 0" />
                        </linearGradient>
                    @endforeach
                </defs>
            @endif

            {{-- Hilfslinien und Werte der y-Achse --}}
            @unless ($compact || $type === 'halftone')
                @for ($t = 0; $t <= 4; $t++)
                    @php $tickValue = $max * $t / 4 @endphp
                    <line class="milled-chart__grid" x1="{{ $left }}" x2="{{ $width - $right }}" y1="{{ round($y($tickValue), 2) }}" y2="{{ round($y($tickValue), 2) }}" />
                    <text class="milled-chart__tick" x="{{ $left - 8 }}" y="{{ round($y($tickValue), 2) + 4 }}" text-anchor="end">{{ $format($tickValue) }}</text>
                @endfor
            @endunless

            {{-- Beschriftung der x-Achse --}}
            @unless ($compact)
                @foreach ($labels as $i => $text)
                    @if ($i < $count && $i % $labelStep === 0)
                        <text class="milled-chart__tick" x="{{ round($x($i), 2) }}" y="{{ $height - 8 }}" text-anchor="middle">{{ $text }}</text>
                    @endif
                @endforeach
            @endunless

            @if ($tipOn)
                {{-- Hilfslinie (Linie/Fläche) bzw. Hintergrundbalken (Balken) am Wert unter dem Zeiger --}}
                @if ($type === 'bar')
                    <rect class="milled-chart__cursor" style="display: none" x-show="active !== null" x-bind:x="cursorX - {{ round($band, 2) }} / 2" y="{{ $top }}" width="{{ round($band, 2) }}" height="{{ round($plotHeight, 2) }}" rx="6" />
                @else
                    <line class="milled-chart__cursor" style="display: none" x-show="active !== null" x-bind:x1="cursorX" x-bind:x2="cursorX" y1="{{ $top }}" y2="{{ $top + $plotHeight }}" />
                @endif
            @endif

            {{-- Die gezeichneten Werte in einer Gruppe: daran hängt die Einblend-Animation (chart.css); --milled-i staffelt sie --}}
            <g class="milled-chart__plot">
            @if ($type === 'bar')
                @php
                    $groupWidth = $band * 0.68;
                    $gap = 3;
                    $barWidth = max(2, ($groupWidth - $gap * ($seriesCount - 1)) / $seriesCount);
                @endphp
                @foreach ($series as $name => $values)
                    @php $s = array_search($name, $names, true) @endphp
                    @foreach ($values as $i => $value)
                        @php $barX = $x($i) - $groupWidth / 2 + $s * ($barWidth + $gap) @endphp
                        <rect class="milled-chart__bar milled-chart__s{{ ($s % 5) + 1 }}" x="{{ round($barX, 2) }}" y="{{ round($y($value), 2) }}" width="{{ round($barWidth, 2) }}" height="{{ round(max(0, $top + $plotHeight - $y($value)), 2) }}" rx="{{ min(6, $barWidth / 2) }}" style="--milled-i: {{ $i }}" @if ($tipOn) x-bind:data-active="active === {{ $i }}" @endif>
                            @unless ($tipOn)<title>{{ ($labels[$i] ?? $i + 1) }} · {{ $name }}: {{ $format($value) }}{{ $unit }}</title>@endunless
                        </rect>
                    @endforeach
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
                        $points = collect($values)->map(fn ($value, $i) => round($x($i), 2).','.round($y($value), 2));
                        $line = 'M'.$points->implode(' L');
                        $area = $line.' L'.round($x(count($values) - 1), 2).','.round($top + $plotHeight, 2).' L'.round($x(0), 2).','.round($top + $plotHeight, 2).' Z';
                    @endphp
                    @if ($type === 'area')
                        <path d="{{ $area }}" fill="url(#{{ $uid }}-g{{ $s }})" stroke="none" />
                    @endif
                    <path class="milled-chart__line milled-chart__s{{ ($s % 5) + 1 }}" d="{{ $line }}" fill="none" />
                    @if ($compact)
                        @php $lastIndex = count($values) - 1 @endphp
                        {{-- Der letzte Punkt ist ein Strich der Länge null mit runden Enden, damit er bei jeder Breite ein Kreis bleibt (die Zeichenfläche wird gestreckt) --}}
                <path class="milled-chart__tip milled-chart__s{{ ($s % 5) + 1 }}" d="M{{ round($x($lastIndex), 2) }},{{ round($y($values[$lastIndex]), 2) }}h0" />
                    @else
                        @foreach ($values as $i => $value)
                            <circle class="milled-chart__point milled-chart__s{{ ($s % 5) + 1 }}" cx="{{ round($x($i), 2) }}" cy="{{ round($y($value), 2) }}" r="4" style="--milled-i: {{ $i }}; --milled-n: {{ $count }}" @if ($tipOn) x-bind:data-active="active === {{ $i }}" @endif>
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
            <div class="milled-chart__tooltip" style="display: none" x-show="active !== null" x-bind:style="tipStyle" aria-hidden="true">
                <div class="milled-chart__tooltip-title" x-text="title"></div>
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
             und würden sonst unsichtbar über den Rand ragen (waagerechter Scrollbalken auf der Seite). --}}
        <div class="milled-sr-only">
            <table>
                <caption>{{ $label }}</caption>
                <thead><tr><th>{{ __('milled::milled.chart.position') }}</th>@foreach ($names as $name)<th>{{ $name }}</th>@endforeach</tr></thead>
                <tbody>
                    @for ($i = 0; $i < $count; $i++)
                        <tr><th>{{ $labels[$i] ?? $i + 1 }}</th>@foreach ($series as $values)<td>{{ isset($values[$i]) ? $format($values[$i]).$unit : '' }}</td>@endforeach</tr>
                    @endfor
                </tbody>
            </table>
        </div>
    </figure>
@endif

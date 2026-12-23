{{--
    Milled – Chart Radar (Netzdiagramm; intern für <milled:chart type="radar">)

    Was: Vergleicht mehrere Eigenschaften auf Achsen, die wie Speichen von der Mitte ausgehen; je Reihe entsteht eine Fläche.
    Warum: Eigene Datei wegen der Polar-Geometrie. Aufruf immer über <milled:chart type="radar" ...>; hier stehen nur die
           zusätzlichen Props.

    Props:
      data     Liste [80, 65, 90, 70, 55] (eine Reihe) ODER mehrere Reihen ['Team A' => [..], 'Team B' => [..]]
      labels   Namen der Achsen (mindestens drei), z. B. ['Tempo', 'Kraft', 'Technik', 'Ausdauer', 'Taktik']
      height   Durchmesser des Netzes in Pixeln (Standard: 300); links und rechts kommt Platz für die Beschriftungen dazu
      label    Kurzbeschreibung für Screenreader
      legend   false = Legende bei mehreren Reihen ausblenden
      unit     Einheit, die an Werte im Tooltip gehängt wird
      animate  true = die Flächen wachsen aus der Mitte, sobald das Diagramm ins Bild kommt (Standard: true)
      tooltip  true = beim Darüberfahren erscheint eine Karte mit den Werten aller Reihen für die nächste Achse (Standard: true)
      dots     true = Punkte an allen Ecken zeigen, sonst nur an der Achse unter dem Zeiger (Standard: false)
      stroke   Linienstärke der Flächen in Pixeln (Standard: 2)
      max      Wert am Rand des Netzes (Standard: automatisch, auf eine runde Zahl aufgerundet)
      levels   Anzahl der Ringe im Netz (Standard: 4)
      fill     false = nur die Umrisse, ohne getönte Fläche (Standard: true)
      palette  fertiger style-Inhalt für die Farben der Reihen (kommt von <milled:chart colors="…">; nicht von Hand setzen)
--}}
@props(['data' => [], 'labels' => [], 'height' => 300, 'label' => __('milled::milled.chart.label'), 'legend' => true, 'unit' => '', 'animate' => true, 'tooltip' => true, 'dots' => false, 'stroke' => 2, 'max' => null, 'levels' => 4, 'fill' => true, 'palette' => ''])

@php
    $animate = \Milled\Props::bool($animate);
    $tooltip = \Milled\Props::bool($tooltip);
    $legend = \Milled\Props::bool($legend);
    $dots = \Milled\Props::bool($dots);
    $fill = \Milled\Props::bool($fill);
    $isFlat = is_array($data) && count($data) > 0 && ! is_array(reset($data));
    $series = $isFlat ? [$label => array_values($data)] : collect((array) $data)->map(fn ($values) => array_values((array) $values))->all();
    $count = collect($series)->map(fn ($values) => count($values))->max() ?? 0;
    $names = array_keys($series);
    $seriesCount = count($series);
    $format = fn ($number) => number_format((float) $number, floor((float) $number) == (float) $number ? 0 : 1, ',', '.');
@endphp

@if ($count < 3)
    <p class="milled-chart__empty">{{ __('milled::milled.chart.empty') }}</p>
@else
    @php
        // Rand des Netzes: vorgegeben oder auf eine "schöne" Zahl aufgerundet (1, 2, 5 × 10^n)
        if ($max === null) {
            $rawMax = max(1e-9, (float) collect($series)->flatten()->max());
            $exponent = floor(log10($rawMax));
            $fraction = $rawMax / (10 ** $exponent);
            $max = ($fraction <= 1 ? 1 : ($fraction <= 2 ? 2 : ($fraction <= 5 ? 5 : 10))) * (10 ** $exponent);
        }
        $max = max(1e-9, (float) $max);
        $levels = max(1, min(8, (int) $levels));

        $diameter = max(160, (int) $height);
        $R = $diameter / 2;
        $width = $diameter + 150;
        $viewHeight = $diameter + 48;
        $cx = $width / 2;
        $cy = $viewHeight / 2;
        $angle = fn (int $k) => -M_PI_2 + $k * 2 * M_PI / $count;
        $point = fn (int $k, float $radius) => [round($cx + $radius * cos($angle($k)), 2), round($cy + $radius * sin($angle($k)), 2)];
        $polygon = fn (array $radii) => collect($radii)->map(fn ($radius, $k) => implode(',', $point($k, $radius)))->implode(' ');

        $tipOn = $tooltip;
        $tip = $tipOn ? [
            'radar' => ['cx' => $cx, 'cy' => $cy, 'n' => $count, 'width' => $width],
            'titles' => array_map(fn ($k) => (string) ($labels[$k] ?? $k + 1), range(0, $count - 1)),
            'series' => collect($series)->map(fn ($values, $name) => [
                'name' => (string) $name,
                'color' => 'var(--milled-chart-'.((array_search($name, $names, true) % 5) + 1).')',
                'values' => array_map(fn ($k) => isset($values[$k]) ? $format($values[$k]).$unit : '–', range(0, $count - 1)),
            ])->values()->all(),
        ] : null;
        $uid = \Milled\Milled::id('chart', $attributes);
    @endphp

    {{-- Mit Tooltip fokussierbar: Pfeile drehen die aktive Achse (Befund C5-22); den Namen liefert die Beschriftung der Datentabelle --}}
    <figure @if ($animate || $tipOn) x-data="milledChart(@js(['animate' => $animate]))" @endif @if ($tipOn) data-milled-chart-tip="{{ json_encode($tip) }}" x-bind:data-hover="active !== null" tabindex="0" x-on:keydown="key($event)" x-on:blur="leave()" @endif aria-labelledby="{{ $uid }}-caption" style="--milled-chart-stroke: {{ (float) $stroke }}; {{ $palette }}" {{ $attributes->class(['milled-chart', 'milled-chart--radar', 'milled-chart--dots' => $dots]) }}>
        <svg @if ($tipOn) x-ref="svg" x-on:pointermove="moveRadar($event)" x-on:pointerdown="moveRadar($event)" x-on:pointerleave="leave()" @endif viewBox="0 0 {{ $width }} {{ $viewHeight }}" aria-hidden="true" class="milled-chart__svg--fixed" style="--milled-chart-max: {{ $width }}px; --milled-chart-origin: {{ $cx }}px {{ $cy }}px">
            {{-- Netz: Ringe, Speichen, Werte an der senkrechten Achse --}}
            @for ($l = 1; $l <= $levels; $l++)
                <polygon class="milled-chart__grid milled-chart__ring" points="{{ $polygon(array_fill(0, $count, $R * $l / $levels)) }}" />
                <text class="milled-chart__tick" x="{{ $cx + 5 }}" y="{{ round($cy - $R * $l / $levels - 3, 2) }}">{{ $format($max * $l / $levels) }}</text>
            @endfor
            @for ($k = 0; $k < $count; $k++)
                @php [$sx, $sy] = $point($k, $R) @endphp
                <line class="milled-chart__grid milled-chart__spoke" x1="{{ $cx }}" y1="{{ $cy }}" x2="{{ $sx }}" y2="{{ $sy }}" @if ($tipOn) x-bind:data-active="active === {{ $k }}" @endif />
                @php
                    [$lx, $ly] = $point($k, $R + 14);
                    $cos = cos($angle($k));
                    $sin = sin($angle($k));
                    $anchor = $cos > 0.25 ? 'start' : ($cos < -0.25 ? 'end' : 'middle');
                @endphp
                <text class="milled-chart__tick milled-chart__axis-label" x="{{ $lx }}" y="{{ round($ly + ($sin > 0.8 ? 8 : ($sin < -0.8 ? -1 : 4)), 2) }}" text-anchor="{{ $anchor }}">{{ $labels[$k] ?? $k + 1 }}</text>
            @endfor

            <g class="milled-chart__plot">
                @foreach ($series as $name => $values)
                    @php
                        $s = array_search($name, $names, true);
                        $radii = array_map(fn ($k) => $R * min(1, max(0, (float) ($values[$k] ?? 0) / $max)), range(0, $count - 1));
                    @endphp
                    <polygon class="milled-chart__radar-area milled-chart__s{{ ($s % 5) + 1 }}{{ $fill ? '' : ' milled-chart__radar-area--open' }}" points="{{ $polygon($radii) }}" style="--milled-i: {{ $s }}" />
                    @foreach ($radii as $k => $radius)
                        @php [$px, $py] = $point($k, $radius) @endphp
                        <circle class="milled-chart__point milled-chart__s{{ ($s % 5) + 1 }}" cx="{{ $px }}" cy="{{ $py }}" r="4" style="--milled-i: {{ $k }}; --milled-n: {{ $count }}" @if ($tipOn) x-bind:data-active="active === {{ $k }}" @endif />
                    @endforeach
                @endforeach
            </g>
        </svg>

        @if ($tipOn)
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

        {{-- Daten als Tabelle für Screenreader --}}
        <div class="milled-sr-only">
            <table>
                <caption id="{{ $uid }}-caption">{{ $label }}</caption>
                <thead><tr><th>{{ __('milled::milled.chart.position') }}</th>@foreach ($names as $name)<th>{{ $name }}</th>@endforeach</tr></thead>
                <tbody>
                    @for ($k = 0; $k < $count; $k++)
                        <tr><th>{{ $labels[$k] ?? $k + 1 }}</th>@foreach ($series as $values)<td>{{ isset($values[$k]) ? $format($values[$k]).$unit : '' }}</td>@endforeach</tr>
                    @endfor
                </tbody>
            </table>
        </div>
    </figure>
@endif

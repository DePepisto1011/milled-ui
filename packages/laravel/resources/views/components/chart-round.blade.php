{{--
    Milled – Chart rund (Donut, Kreis, Radial, Tacho; intern für <milled:chart type="donut">)

    Was: Zeichnet runde Diagramme als SVG auf dem Server: Anteile (donut, pie) oder Fortschritt/Auslastung (radial, gauge).
    Warum: Eigene Datei, weil Geometrie, Daten und Beschriftung anders sind als bei Linie und Balken. Aufruf immer über
           <milled:chart type="donut" :data="['Direkt' => 40, 'Suche' => 30]" />; hier stehen nur die Props der runden Typen.

    Props:
      type       donut | pie | radial | gauge (Standard: donut).
                 donut/pie: Anteile an der Summe; radial: Ringe von innen nach außen, jeder bis zu seinem Anteil an max; gauge: wie radial als Halbkreis (Tacho)
      data       ['Direkt' => 40, 'Suche' => 30] (Name => Wert) oder eine Liste [40, 30] mit labels
      labels     Namen, wenn data eine Liste ist
      height     Größe (Durchmesser) in Pixeln (Standard: 220); beim Tacho die Breite
      label      Kurzbeschreibung für Screenreader
      legend     false = Legende mit Namen und Anteilen ausblenden
      unit       Einheit, die an Werte gehängt wird (z. B. "€")
      animate    true = Segmente laufen ein, sobald das Diagramm ins Bild kommt (Standard: true)
      tooltip    true = beim Darüberfahren erscheint eine Karte mit Name und Wert (Standard: true)
      center     Text in der Mitte (donut, radial, gauge). Standard: bei donut die Summe (die Einheit nur, wenn sie höchstens zwei Zeichen hat), bei einem einzelnen Ring der Wert in Prozent; false = nichts
      caption    kleiner Text unter dem Wert in der Mitte (Standard bei donut: "Gesamt")
      max        radial/gauge: Wert, der einem vollen Ring entspricht (Standard: 100)
      thickness  Dicke des Rings in Pixeln (Standard: passend zur Größe)
      palette  fertiger style-Inhalt für die Farben der Reihen (kommt von <milled:chart colors="…">; nicht von Hand setzen)
--}}
@props(['type' => 'donut', 'data' => [], 'labels' => [], 'height' => 220, 'label' => __('milled::milled.chart.label'), 'legend' => true, 'unit' => '', 'animate' => true, 'tooltip' => true, 'center' => null, 'caption' => null, 'max' => 100, 'thickness' => null, 'palette' => ''])

@php
    $animate = \Milled\Props::bool($animate);
    $tooltip = \Milled\Props::bool($tooltip);
    $legend = \Milled\Props::bool($legend);
    $type = in_array($type, ['donut', 'pie', 'radial', 'gauge'], true) ? $type : 'donut';
    $isList = is_array($data) && array_is_list($data);
    $items = collect((array) $data)->map(fn ($value, $key) => [
        'name' => $isList ? (string) ($labels[$key] ?? ($type === 'radial' || $type === 'gauge' ? $label : $key + 1)) : (string) $key,
        'value' => max(0.0, (float) (is_array($value) ? array_sum($value) : $value)),
    ])->values();
    $count = $items->count();
    $total = (float) $items->sum('value');
    $format = fn ($number) => number_format((float) $number, floor((float) $number) == (float) $number ? 0 : 1, ',', '.');
    $percent = fn ($fraction) => number_format($fraction * 100, $fraction * 100 >= 10 || $fraction == 0 ? 0 : 1, ',', '.').' %';
@endphp

@if ($count === 0 || ($total <= 0 && in_array($type, ['donut', 'pie'], true)))
    <p class="milled-chart__empty">{{ __('milled::milled.chart.empty') }}</p>
@else
    @php
        $half = $type === 'gauge';
        $ring = in_array($type, ['radial', 'gauge'], true);
        $size = max(100, (int) $height);
        $c = $size / 2;
        $pad = 6;
        $outer = $c - $pad;
        $viewHeight = $half ? $c + max(14, $size * 0.1) : $size;
        $maxValue = max(1e-9, (float) $max);

        // Dicke und Abstand der Ringe
        if ($type === 'pie') {
            $th = $outer;
        } elseif ($ring) {
            $th = $thickness !== null ? (float) $thickness : min(18.0, max(6.0, $outer * 0.5 / max(1, $count)));
        } else {
            $th = $thickness !== null ? (float) $thickness : max(12.0, $size * 0.11);
        }
        $th = min($th, $outer);
        $step = $th * 1.35;

        // Segmente: Länge und Start auf einem Umfang von 100 (pathLength), damit die Rechnung einfach bleibt
        $slices = [];
        $cursor = 0.0;
        $gapUnits = $count > 1 ? ($type === 'pie' ? 0.6 : 1.2) : 0.0;
        foreach ($items as $i => $item) {
            if ($ring) {
                $fraction = min(1.0, $item['value'] / $maxValue);
                $radius = $outer - $th / 2 - $i * $step;
                $length = $fraction * ($half ? 50 : 100);
                $offset = 0.0;
            } else {
                $fraction = $item['value'] / $total;
                $radius = $type === 'pie' ? $outer / 2 : $outer - $th / 2;
                $length = max(0.0, $fraction * 100 - $gapUnits);
                $offset = $cursor + $gapUnits / 2;
                $cursor += $fraction * 100;
            }
            $slices[] = $item + [
                'fraction' => $fraction,
                'radius' => max(1.0, $radius),
                'length' => round($length, 3),
                'offset' => round($offset, 3),
                'color' => 'var(--milled-chart-'.(($i % 5) + 1).')',
                'text' => ($ring ? ($maxValue == 100 && $unit === '' ? $percent($fraction) : $format($item['value']).$unit.' ('.$percent($fraction).')') : $format($item['value']).$unit.' · '.$percent($fraction)),
            ];
        }

        // Text in der Mitte
        $centerText = $center === false || $type === 'pie' ? null : ($center ?? ($type === 'donut' ? $format($total).(mb_strlen(trim($unit)) <= 2 ? $unit : '') : ($count === 1 ? $percent($slices[0]['fraction']) : null)));
        $captionText = $centerText === null ? null : ($caption ?? ($type === 'donut' ? __('milled::milled.chart.total') : null));
        // Schriftgröße: höchstens so groß, dass der Text ins Loch des Rings passt (grob 0,56 Schriftgrößen je Zeichen)
        $innerRadius = $ring ? max(10.0, end($slices)['radius'] - $th / 2) : max(10.0, $outer - $th);
        $fontSize = min($size * ($half ? 0.17 : 0.13), 2 * $innerRadius * 0.86 / max(1, mb_strlen((string) $centerText) * 0.56));

        $tipOn = $tooltip;
        $tip = $tipOn ? ['slices' => array_map(fn ($s) => ['name' => $s['name'], 'color' => $s['color'], 'value' => $s['text']], $slices)] : null;
        $uid = \Milled\Milled::id('chart', $attributes);
    @endphp

    {{-- Mit Tooltip fokussierbar: Pfeile wählen das Segment (Befund C5-20); den Namen liefert die Beschriftung der Datentabelle --}}
    <figure @if ($animate || $tipOn) x-data="milledChart(@js(['animate' => $animate]))" @endif @if ($tipOn) data-milled-chart-tip="{{ json_encode($tip) }}" x-bind:data-hover="active !== null" tabindex="0" x-on:keydown="key($event)" x-on:blur="leave()" @endif aria-labelledby="{{ $uid }}-caption" @if ($palette !== '') style="{{ $palette }}" @endif {{ $attributes->class(['milled-chart', 'milled-chart--round', "milled-chart--{$type}"]) }}>
        <svg @if ($tipOn) x-ref="svg" @endif viewBox="0 0 {{ $size }} {{ round($viewHeight, 2) }}" aria-hidden="true" class="milled-chart__svg--fixed" style="--milled-chart-max: {{ $size }}px">
            <g class="milled-chart__plot">
                @foreach ($slices as $i => $slice)
                    @if ($ring)
                        {{-- Bahn hinter dem Ring --}}
                        <circle class="milled-chart__track" cx="{{ $c }}" cy="{{ $c }}" r="{{ round($slice['radius'], 2) }}" stroke-width="{{ round($th, 2) }}" pathLength="100" stroke-dasharray="{{ $half ? '50 100' : '100 100' }}" transform="rotate({{ $half ? 180 : -90 }} {{ $c }} {{ $c }})" stroke-linecap="round" />
                    @endif
                    <circle
                        class="milled-chart__arc milled-chart__s{{ ($i % 5) + 1 }}{{ $ring ? ' milled-chart__arc--round' : '' }}"
                        cx="{{ $c }}" cy="{{ $c }}" r="{{ round($slice['radius'], 2) }}"
                        stroke-width="{{ round($th, 2) }}" pathLength="100"
                        stroke-dasharray="{{ $slice['length'] }} 100"
                        @if (! $ring) stroke-dashoffset="-{{ $slice['offset'] }}" @endif
                        transform="rotate({{ $half ? 180 : -90 }} {{ $c }} {{ $c }})"
                        style="--milled-i: {{ $i }}"
                        @if ($tipOn) x-bind:data-active="active === {{ $i }}" x-on:pointerenter="hover({{ $i }}, $event)" x-on:pointermove="hover({{ $i }}, $event)" x-on:pointerdown="hover({{ $i }}, $event)" x-on:pointerleave="leave()" @endif
                    />
                @endforeach
            </g>

            @if ($centerText !== null)
                <text class="milled-chart__center" x="{{ $c }}" y="{{ round($half ? $c - $fontSize * 0.1 : ($captionText ? $c : $c + $fontSize * 0.35), 2) }}" text-anchor="middle" font-size="{{ round($fontSize, 1) }}">{{ $centerText }}</text>
                @if ($captionText)
                    <text class="milled-chart__caption" x="{{ $c }}" y="{{ round($half ? $c + $fontSize * 0.75 : $c + $fontSize * 0.95, 2) }}" text-anchor="middle" font-size="{{ round($fontSize * 0.5, 1) }}">{{ $captionText }}</text>
                @endif
            @endif
        </svg>

        @if ($tipOn)
            <div class="milled-chart__tooltip" x-cloak x-show="active !== null" x-bind:style="tipStyle" aria-hidden="true">
                <template x-for="row in rows" x-bind:key="row.name">
                    <div class="milled-chart__tooltip-row">
                        <i class="milled-chart__tooltip-dot" x-bind:style="'background:' + row.color"></i>
                        <span x-text="row.name"></span>
                        <b x-text="row.value"></b>
                    </div>
                </template>
            </div>
        @endif

        @if ($legend && ($count > 1 || ! $ring))
            <figcaption class="milled-chart__legend milled-chart__legend--values">
                @foreach ($slices as $i => $slice)
                    {{-- Ringe (radial, gauge) zeigen ihren Wert samt Einheit wie Tooltip und Tabelle; Anteile (donut, pie) den Prozentwert --}}
                    <span><i class="milled-chart__swatch milled-chart__s{{ ($i % 5) + 1 }}"></i>{{ $slice['name'] }} <b>{{ $ring ? $slice['text'] : $percent($slice['fraction']) }}</b></span>
                @endforeach
            </figcaption>
        @endif

        {{-- Daten als Tabelle für Screenreader --}}
        <div class="milled-sr-only">
            <table>
                <caption id="{{ $uid }}-caption">{{ $label }}</caption>
                <thead><tr><th>{{ __('milled::milled.chart.position') }}</th><th>{{ __('milled::milled.chart.value') }}</th></tr></thead>
                <tbody>
                    @foreach ($slices as $slice)
                        <tr><th>{{ $slice['name'] }}</th><td>{{ $slice['text'] }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </figure>
@endif

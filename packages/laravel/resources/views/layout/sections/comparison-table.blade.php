{{--
    Milled - Vergleichstabelle

    Der Rahmen ist ein benannter, per Tastatur erreichbarer Scrollbereich (role="region", tabindex="0"): Ist die Tabelle breiter als
    der Platz, scrollt sie mit den Pfeiltasten. Fehlende Zellen einer Zeile werden mit leeren Zellen aufgefüllt, überzählige fallen weg.
    Mit title, overline oder description wird die Tabelle zur Seitensektion (<section class="milled-section"> mit Sektionskopf,
    DESIGN-GUIDELINES 8.6); die Attribute stehen dann an der Sektion.

    Props:
      plans     Spaltenüberschriften, z. B. ['Starter', 'Pro', 'Team']
      rows      Zeilen: ['Funktion', true, true, '5 GB'] - true = Haken, false = Strich, sonst Text
      featured  hervorgehobene Spalte: Name des Plans oder Index ab 0 (optional); wird zusätzlich als "empfohlen" vorgelesen
      label     Zugänglicher Name der Tabelle (Standard: der Sektionstitel, sonst "Vergleich der Pläne")
      overline     kleine Zeile über dem Sektionstitel (optional)
      title        Sektionstitel (optional)
      description  Text unter dem Sektionstitel (optional)
      level        Ebene des Sektionstitels 2-6 (Standard: 2)
--}}
@props(['plans' => [], 'rows' => [], 'featured' => null, 'label' => null, 'overline' => null, 'title' => null, 'description' => null, 'level' => 2])

@php
    $plans = array_values((array) $plans);
    $columnCount = count($plans);
    $featuredIndex = null;
    if (is_int($featured) || (is_string($featured) && ctype_digit($featured) && ! in_array($featured, $plans, true))) {
        $featuredIndex = (int) $featured < $columnCount ? (int) $featured : null;
    } elseif (filled($featured)) {
        $found = array_search($featured, $plans, true);
        $featuredIndex = $found === false ? null : $found;
    }
    $level = max(2, min(6, (int) $level));
    $hasHeader = filled($overline) || filled($title) || filled($description);
    $titleId = $hasHeader && filled($title) ? ($attributes->get('id') ?: \Milled\Milled::id('compare', $attributes)).'-title' : null;
    $tableName = filled($label) ? $label : (filled($title) ? $title : __('milled::milled.comparison.label'));
@endphp

@if ($hasHeader)
<section {{ $attributes->class(['milled-section']) }} @if ($titleId) aria-labelledby="{{ $titleId }}" @endif>
    <div class="milled-section__header">
        @if (filled($overline))<p class="milled-section__overline">{{ $overline }}</p>@endif
        @if ($titleId)<h{{ $level }} id="{{ $titleId }}" class="milled-section__title">{{ $title }}</h{{ $level }}>@endif
        @if (filled($description))<p class="milled-section__description">{{ $description }}</p>@endif
    </div>
    <div class="milled-compare" role="region" tabindex="0" aria-label="{{ $tableName }}">
@else
    <div {{ $attributes->class('milled-compare') }} role="region" tabindex="0" aria-label="{{ $tableName }}">
@endif
        <table>
            <caption class="milled-sr-only">{{ $tableName }}</caption>
            <thead>
                <tr>
                    <th scope="col"><span class="milled-sr-only">{{ __('milled::milled.comparison.feature') }}</span></th>
                    @foreach ($plans as $index => $plan)
                        <th scope="col" @class(['milled-compare__col--featured' => $index === $featuredIndex])>{{ $plan }}@if ($index === $featuredIndex)<span class="milled-sr-only"> ({{ __('milled::milled.comparison.featured') }})</span>@endif</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $row)
                    @php
                        $row = array_values((array) $row);
                        $cells = array_slice($row, 1);
                        if ($columnCount > 0) {
                            $cells = array_pad(array_slice($cells, 0, $columnCount), $columnCount, null);
                        }
                    @endphp
                    <tr>
                        <th scope="row">{{ $row[0] ?? '' }}</th>
                        @foreach ($cells as $index => $cell)
                            <td @class(['milled-compare__col--featured' => $index === $featuredIndex])>
                                @if ($cell === true)
                                    <milled:icon name="check" class="milled-compare__yes" /><span class="milled-sr-only">{{ __('milled::milled.common.yes') }}</span>
                                @elseif ($cell === false)
                                    <milled:icon name="minus" class="milled-compare__no" /><span class="milled-sr-only">{{ __('milled::milled.common.no') }}</span>
                                @else
                                    {{ $cell }}
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@if ($hasHeader)
</section>
@endif

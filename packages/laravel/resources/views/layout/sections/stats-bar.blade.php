{{--
    Milled - Statistik-Leiste

    Jede Kennzahl ist ein Paar aus Beschriftung (dt) und Wert (dd), in dieser Reihenfolge im HTML; optisch steht der Wert oben.
    Mit title, overline oder description wird die Leiste zur Seitensektion (<section class="milled-section"> mit Sektionskopf,
    DESIGN-GUIDELINES 8.6); die Attribute stehen dann an der Sektion.

    Props:
      items  Liste aus ['value' => Zahl, 'label' => Beschriftung]
      overline     kleine Zeile über dem Sektionstitel (optional)
      title        Sektionstitel (optional)
      description  Text unter dem Sektionstitel (optional)
      level        Ebene des Sektionstitels 2-6 (Standard: 2)
--}}
@props(['items' => [], 'overline' => null, 'title' => null, 'description' => null, 'level' => 2])

@php
    $level = max(2, min(6, (int) $level));
    $hasHeader = filled($overline) || filled($title) || filled($description);
    $titleId = $hasHeader && filled($title) ? ($attributes->get('id') ?: \Milled\Milled::id('stats', $attributes)).'-title' : null;
@endphp

@if ($hasHeader)
<section {{ $attributes->class(['milled-section']) }} @if ($titleId) aria-labelledby="{{ $titleId }}" @endif>
    <div class="milled-section__header">
        @if (filled($overline))<p class="milled-section__overline">{{ $overline }}</p>@endif
        @if ($titleId)<h{{ $level }} id="{{ $titleId }}" class="milled-section__title">{{ $title }}</h{{ $level }}>@endif
        @if (filled($description))<p class="milled-section__description">{{ $description }}</p>@endif
    </div>
    <dl class="milled-stats">
@else
    <dl {{ $attributes->class('milled-stats') }}>
@endif
        @foreach ($items as $item)
            <div class="milled-stats__item">
                <dt class="milled-stats__label">{{ $item['label'] ?? '' }}</dt>
                <dd class="milled-stats__value">{{ $item['value'] ?? '' }}</dd>
            </div>
        @endforeach
    </dl>
@if ($hasHeader)
</section>
@endif

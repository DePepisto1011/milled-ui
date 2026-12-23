{{--
    Milled - Preistabelle (Container für Pläne)

    Mit title, overline oder description wird die Preistabelle zur Seitensektion (<section class="milled-section"> mit Sektionskopf,
    DESIGN-GUIDELINES 8.6); die Attribute stehen dann an der Sektion. Beim Umschalten Monatlich/Jährlich sagt eine Live-Region
    den neuen Zeitraum an, damit Screenreader den Wechsel der Preise mitbekommen.

    Props:
      toggle    true = Umschalter Monatlich/Jährlich (die Pläne brauchen dann yearly-price)
      discount  Text neben "Jährlich", z. B. "-20 %" (Standard: keiner)
      overline     kleine Zeile über dem Sektionstitel (optional)
      title        Sektionstitel (optional)
      description  Text unter dem Sektionstitel (optional)
      level        Ebene des Sektionstitels 2-6 (Standard: 2); die Pläne haben level 3
    Pläne: <milled:pricing-plan name="Pro" price="19" yearly-price="15" :features="[.]">

    Slots:
      default  Die Pläne (<milled:pricing-plan>)
--}}
@props(['toggle' => false, 'discount' => null, 'overline' => null, 'title' => null, 'description' => null, 'level' => 2])

@php
    $toggle = \Milled\Props::bool($toggle);
    $level = max(2, min(6, (int) $level));
    $hasHeader = filled($overline) || filled($title) || filled($description);
    $titleId = $hasHeader && filled($title) ? ($attributes->get('id') ?: \Milled\Milled::id('pricing', $attributes)).'-title' : null;
    $rootAttributes = $hasHeader ? $attributes->class(['milled-section', 'milled-pricing']) : $attributes->class('milled-pricing');
@endphp

<{{ $hasHeader ? 'section' : 'div' }} {{ $rootAttributes }} @if ($titleId) aria-labelledby="{{ $titleId }}" @endif @if ($toggle) x-data="{ yearly: false, announcement: '' }" @endif>
    @if ($hasHeader)
        <div class="milled-section__header">
            @if (filled($overline))<p class="milled-section__overline">{{ $overline }}</p>@endif
            @if ($titleId)<h{{ $level }} id="{{ $titleId }}" class="milled-section__title">{{ $title }}</h{{ $level }}>@endif
            @if (filled($description))<p class="milled-section__description">{{ $description }}</p>@endif
        </div>
    @endif
    @if ($toggle)
        <div class="milled-pricing__toggle">
            <div class="milled-tablist milled-tablist--pills" role="group" aria-label="{{ __('milled::milled.pricing.period') }}">
                <button type="button" class="milled-tab" aria-pressed="true" x-bind:aria-pressed="!yearly" x-on:click="yearly = false; announcement = @js(__('milled::milled.pricing.showing_monthly'))">{{ __('milled::milled.pricing.monthly') }}</button>
                <button type="button" class="milled-tab" aria-pressed="false" x-bind:aria-pressed="yearly" x-on:click="yearly = true; announcement = @js(__('milled::milled.pricing.showing_yearly'))">{{ __('milled::milled.pricing.yearly') }}@if (filled($discount)) <span class="milled-pricing__discount">{{ $discount }}</span>@endif</button>
            </div>
            {{-- Ansage erst nach einem Wechsel (C7-40); beim Laden bleibt die Region leer --}}
            <span class="milled-sr-only" aria-live="polite" x-text="announcement"></span>
        </div>
    @endif
    <div class="milled-pricing__grid">{{ $slot }}</div>
</{{ $hasHeader ? 'section' : 'div' }}>

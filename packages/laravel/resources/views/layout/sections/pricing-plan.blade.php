{{--
    Milled – Preisplan

    Props:
      name          Name des Plans
      price         Preis pro Monat (Zahl oder Text wie "Kostenlos")
      yearly-price  Preis pro Monat bei jährlicher Zahlung (nur mit <milled:pricing :toggle="true">)
      currency      Währungszeichen (Standard: €)
      currency-position  before | after: Währungszeichen vor oder hinter dem Betrag (Standard nach Sprache der App: en und nl davor, sonst dahinter, "19 €")
      period        Zusatz hinter dem Preis (Standard: "/ Monat")
      description   Kurzbeschreibung
      features      Liste von Leistungen (Texte); ohne Einträge entfällt die Liste
      featured      true = hervorgehoben mit Badge
      tone          primary | accent: Farbe der Hervorhebung (Rahmen und Badge, Standard: primary)
      badge         Text des Badges (Standard: "Beliebt")
      level         Ebene der Überschrift (Name des Plans) 2–6 (Standard: 3)

    Slots:
      action  Button am Ende der Karte
--}}
@props(['name', 'price', 'yearlyPrice' => null, 'currency' => '€', 'currencyPosition' => null, 'period' => __('milled::milled.pricing.per_month'), 'description' => null, 'features' => [], 'featured' => false, 'tone' => 'primary', 'badge' => __('milled::milled.pricing.popular'), 'level' => 3])
@php
    // Überschrift h2–h6; ungültige Werte werden auf diesen Bereich begrenzt
    $heading = min(6, max(2, (int) $level));
    $tone = \Milled\Props::tone($tone, 'primary', ['primary', 'accent']);
    $featured = \Milled\Props::bool($featured);
    $features = array_values(array_filter((array) $features, fn ($feature) => filled($feature)));
    $language = strtolower(substr((string) app()->getLocale(), 0, 2));
    $currencyPosition = in_array($currencyPosition, ['before', 'after'], true) ? $currencyPosition : (in_array($language, ['en', 'nl'], true) ? 'before' : 'after');
    $showCurrency = is_numeric($price) && filled($currency);
@endphp

<div {{ $attributes->class(['milled-plan', 'milled-plan--featured' => $featured, "milled-plan--tone-{$tone}" => $featured && $tone !== 'primary']) }}>
    @if ($featured)<milled:badge :tone="$tone" :solid="true" class="milled-plan__badge">{{ $badge }}</milled:badge>@endif
    <div class="milled-plan__head">
        <h{{ $heading }} class="milled-plan__name">{{ $name }}</h{{ $heading }}>
        @if ($description)<p class="milled-plan__description">{{ $description }}</p>@endif
    </div>
    <div class="milled-plan__price">
        @if ($showCurrency && $currencyPosition === 'before')<span class="milled-plan__currency">{{ $currency }}</span>@endif
        @if ($yearlyPrice !== null)
            <span class="milled-plan__amount" x-text="yearly ? @js((string) $yearlyPrice) : @js((string) $price)">{{ $price }}</span>
        @else
            <span class="milled-plan__amount">{{ $price }}</span>
        @endif
        @if ($showCurrency && $currencyPosition === 'after')<span class="milled-plan__currency">{{ $currency }}</span>@endif
        @if (is_numeric($price))<span class="milled-plan__period">{{ $period }}</span>@endif
    </div>
    @if (count($features))
        <ul class="milled-plan__features">
            @foreach ($features as $feature)
                <li><milled:icon name="check" class="milled-plan__check" />{{ $feature }}</li>
            @endforeach
        </ul>
    @endif
    @isset($action)<div class="milled-plan__action">{{ $action }}</div>@endisset
</div>

{{--
    Milled – Preisplan

    Props:
      name          Name des Plans
      price         Preis pro Monat (Zahl oder Text wie "Kostenlos")
      yearly-price  Preis pro Monat bei jährlicher Zahlung (nur mit <milled:pricing :toggle="true">)
      currency      Währungszeichen (Standard: €)
      period        Zusatz hinter dem Preis (Standard: "/ Monat")
      description   Kurzbeschreibung
      features      Liste von Leistungen (Texte)
      featured      true = hervorgehoben mit Badge
      tone          primary | accent: Farbe der Hervorhebung (Rahmen und Badge, Standard: primary)
      badge         Text des Badges (Standard: "Beliebt")
      level         Ebene der Überschrift (Name des Plans) 2–6 (Standard: 3)
    Slot "action" = Button am Ende der Karte.

    Slots:
      action  Button am Ende der Karte
--}}
@props(['name', 'price', 'yearlyPrice' => null, 'currency' => '€', 'period' => __('milled::milled.pricing.per_month'), 'description' => null, 'features' => [], 'featured' => false, 'tone' => 'primary', 'badge' => __('milled::milled.pricing.popular'), 'level' => 3])
@php
    // Überschrift h2–h6; ungültige Werte werden auf diesen Bereich begrenzt
    $heading = min(6, max(2, (int) $level));
    $tone = $tone === 'accent' ? 'accent' : 'primary';
@endphp

<div {{ $attributes->class(['milled-plan', 'milled-plan--featured' => $featured, 'milled-plan--accent' => $featured && $tone === 'accent']) }}>
    @if ($featured)<milled:badge :variant="$tone" :solid="true" class="milled-plan__badge">{{ $badge }}</milled:badge>@endif
    <div>
        <h{{ $heading }} class="milled-plan__name">{{ $name }}</h{{ $heading }}>
        @if ($description)<p class="milled-plan__description">{{ $description }}</p>@endif
    </div>
    <div class="milled-plan__price">
        @if (is_numeric($price))<span class="milled-plan__period">{{ $currency }}</span>@endif
        @if ($yearlyPrice !== null)
            <span class="milled-plan__amount" x-text="yearly ? @js((string) $yearlyPrice) : @js((string) $price)">{{ $price }}</span>
        @else
            <span class="milled-plan__amount">{{ $price }}</span>
        @endif
        @if (is_numeric($price))<span class="milled-plan__period">{{ $period }}</span>@endif
    </div>
    <ul class="milled-plan__features">
        @foreach ($features as $feature)
            <li><milled:icon name="check" class="milled-plan__check" />{{ $feature }}</li>
        @endforeach
    </ul>
    @isset($action){{ $action }}@endisset
</div>

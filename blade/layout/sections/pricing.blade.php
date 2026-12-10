{{--
    Milled – Preistabelle (Container für Pläne)

    Props:
      toggle  true = Umschalter Monatlich/Jährlich (die Pläne brauchen dann yearly-price)
    Pläne: <milled:pricing-plan name="Pro" price="19" yearly-price="15" :features="[…]">
--}}
@props(['toggle' => false])

<div x-data="{ yearly: false }" {{ $attributes }}>
    @if ($toggle)
        <div class="milled-pricing__toggle">
            <div class="milled-tablist milled-tablist--pills" role="group" aria-label="{{ __('milled::milled.pricing.period') }}">
                <button type="button" class="milled-tab" x-bind:aria-pressed="!yearly" x-on:click="yearly = false">{{ __('milled::milled.pricing.monthly') }}</button>
                <button type="button" class="milled-tab" x-bind:aria-pressed="yearly" x-on:click="yearly = true">{{ __('milled::milled.pricing.yearly') }} <span class="font-milled-mono text-xs text-milled-success-text">−20 %</span></button>
            </div>
        </div>
    @endif
    <div class="milled-pricing__grid">{{ $slot }}</div>
</div>

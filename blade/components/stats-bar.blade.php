{{--
    Milled – Statistik-Leiste
    Props: items – Liste aus ['value' => '99,9 %', 'label' => 'Verfügbarkeit']
--}}
@props(['items' => []])

<dl {{ $attributes->class('milled-stats') }}>
    @foreach ($items as $item)
        <div class="milled-stats__item">
            <dd class="milled-stats__value">{{ $item['value'] }}</dd>
            <dt class="milled-stats__label">{{ $item['label'] }}</dt>
        </div>
    @endforeach
</dl>

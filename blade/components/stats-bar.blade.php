{{--
    Milled – Statistik-Leiste

    Props:
      items  Liste aus ['value' => Zahl, 'label' => Beschriftung]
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

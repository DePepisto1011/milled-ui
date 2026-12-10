{{--
    Milled – Separator (Trennlinie)

    Props:
      label     Text in der Mitte der Linie (z. B. "oder")
      vertical  true = senkrechte Linie (in einer Zeile aus Elementen)
--}}
@props(['label' => null, 'vertical' => false])

@if ($vertical)
    <div role="separator" aria-orientation="vertical" {{ $attributes->class('milled-separator milled-separator--vertical') }}></div>
@elseif ($label)
    <div role="separator" {{ $attributes->class('milled-separator') }}>{{ $label }}</div>
@else
    <hr {{ $attributes->class('milled-separator milled-separator--plain') }} />
@endif

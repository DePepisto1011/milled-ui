{{--
    Milled – Separator (Trennlinie)

    Props:
      label     Text in der Mitte der Linie (z. B. "oder"); Screenreader hören ihn über aria-label, denn die Kinder
                eines role="separator" gelten als rein dekorativ
      vertical  true = senkrechte Linie (in einer Zeile aus Elementen)
--}}
@props(['label' => null, 'vertical' => false])

@if (\Milled\Props::bool($vertical))
    <div role="separator" aria-orientation="vertical" {{ $attributes->class('milled-separator milled-separator--vertical') }}></div>
@elseif (filled($label))
    <div role="separator" aria-label="{{ $label }}" {{ $attributes->class('milled-separator') }}>{{ $label }}</div>
@else
    <hr {{ $attributes->class('milled-separator milled-separator--plain') }} />
@endif

{{--
    Milled – Breadcrumbs (Brotkrumen-Navigation)

    Props:
      label  Zugänglicher Name der Navigation (Standard: Brotkrumen)
      items  Liste aus ['label' => 'Text', 'href' => '/url']. Der letzte Eintrag ist die aktuelle Seite (href kann fehlen).
--}}
@props(['items' => [], 'label' => __('milled::milled.common.breadcrumbs')])

<nav aria-label="{{ $label }}" {{ $attributes->class('milled-breadcrumbs') }}>
    <ol>
        @foreach ($items as $item)
            @php $isLast = $loop->last @endphp
            <li>
                @if (! $isLast && ! empty($item['href']))
                    <a href="{{ $item['href'] }}">{{ $item['label'] }}</a>
                @else
                    <span @if ($isLast)aria-current="page"@endif>{{ $item['label'] }}</span>
                @endif
                @unless ($isLast)
                    <milled:icon name="chevron-right" class="milled-breadcrumbs__sep" />
                @endunless
            </li>
        @endforeach
    </ol>
</nav>

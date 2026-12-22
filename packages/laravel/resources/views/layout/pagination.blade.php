{{--
    Milled - Pagination (Seitenzahlen)

    Zwei Arten der Nutzung:
      1) Mit Laravel-Paginator:  <milled:pagination :paginator="$users" />
      2) Von Hand:               <milled:pagination :current="3" :last="12" url="?page=" />
    In einer Livewire-Komponente mit WithPagination: <milled:pagination :paginator="$rows" :livewire="true" />
    Die Links bleiben echte Adressen (ohne JavaScript funktionieren sie weiter), ein Klick ruft aber gotoPage() auf:
    Filter und Scrollposition bleiben erhalten.

    Props:
      paginator  LengthAwarePaginator (liefert current/last/url automatisch)
      current    aktuelle Seite
      last       letzte Seite
      url        Anfang der Adresse; die Seitenzahl wird angehängt (Standard: "?page=")
      window     Anzahl Seiten links/rechts neben der aktuellen (Standard: 1)
      size       xs | sm | md | lg | xl: Höhe der Knöpfe wie Buttons derselben Größe (Standard: md)
      livewire   true = Seitenwechsel über Livewire (gotoPage, previousPage, nextPage) statt Neuladen
      label      Zugänglicher Name der Navigation (Standard: Seitennavigation); bei mehreren Paginierungen auf einer Seite eindeutig wählen
--}}
@props(['paginator' => null, 'current' => 1, 'last' => 1, 'url' => '?page=', 'window' => 1, 'size' => 'md', 'livewire' => false, 'label' => __('milled::milled.pagination.label')])

@php
    $current = (int) ($paginator?->currentPage() ?? $current);
    $last = max(1, (int) ($paginator?->lastPage() ?? $last));
    $link = fn (int $page): string => $paginator ? $paginator->url($page) : $url.$page;
    $size = in_array($size, ['xs', 'sm', 'md', 'lg', 'xl'], true) ? $size : 'md';
    $livewire = \Milled\Props::bool($livewire);
    $pageName = $paginator && method_exists($paginator, 'getPageName') ? $paginator->getPageName() : 'page';
    // Livewire: Klick wechselt die Seite in der Komponente, href bleibt als Rückfall
    $wire = fn (string $call): string => $livewire ? 'wire:click.prevent="'.e($call).'"' : '';

    // Seiten bestimmen: immer erste, letzte und die Umgebung der aktuellen Seite. Lücken werden zu "…".
    $window = max(0, (int) $window);
    $wanted = collect([1, $last])
        ->merge(range(max(1, $current - $window), min($last, $current + $window)))
        ->unique()->sort()->values();

    $items = [];
    $previous = 0;
    foreach ($wanted as $page) {
        if ($page - $previous > 1) {
            $items[] = null; // Lücke
        }
        $items[] = $page;
        $previous = $page;
    }
@endphp

@if ($last > 1)
    <nav aria-label="{{ $label }}" {{ $attributes->class(['milled-pagination', "milled-pagination--{$size}"]) }}>
        <ul>
            <li>
                @if ($current > 1)
                    <a class="milled-page" href="{{ $link($current - 1) }}" rel="prev" aria-label="{{ __('milled::milled.pagination.previous') }}" {!! $wire("previousPage('".$pageName."')") !!}><milled:icon name="chevron-left" /></a>
                @else
                    <span class="milled-page" role="link" aria-disabled="true" aria-label="{{ __('milled::milled.pagination.previous') }}"><milled:icon name="chevron-left" /></span>
                @endif
            </li>
            @foreach ($items as $index => $item)
                <li @if ($livewire) wire:key="{{ $pageName }}-{{ $item === null ? 'gap-'.$index : $item }}" @endif>
                    @if ($item === null)
                        <span class="milled-page milled-page--gap" aria-hidden="true">…</span>
                    @elseif ($item === $current)
                        {{-- Aktuelle Seite mit demselben Namen wie die Links ("Seite 3"), aria-current sagt "aktuell" (Befund C4-57) --}}
                        <span class="milled-page" aria-current="page" aria-label="{{ __('milled::milled.pagination.page', ['page' => $item]) }}">{{ $item }}</span>
                    @else
                        <a class="milled-page" href="{{ $link($item) }}" aria-label="{{ __('milled::milled.pagination.page', ['page' => $item]) }}" {!! $wire('gotoPage('.$item.", '".$pageName."')") !!}>{{ $item }}</a>
                    @endif
                </li>
            @endforeach
            <li>
                @if ($current < $last)
                    <a class="milled-page" href="{{ $link($current + 1) }}" rel="next" aria-label="{{ __('milled::milled.pagination.next') }}" {!! $wire("nextPage('".$pageName."')") !!}><milled:icon name="chevron-right" /></a>
                @else
                    <span class="milled-page" role="link" aria-disabled="true" aria-label="{{ __('milled::milled.pagination.next') }}"><milled:icon name="chevron-right" /></span>
                @endif
            </li>
        </ul>
    </nav>
@endif

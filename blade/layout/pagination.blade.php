{{--
    Milled – Pagination (Seitenzahlen)

    Zwei Arten der Nutzung:
      1) Mit Laravel-Paginator:  <milled:pagination :paginator="$users" />
      2) Von Hand:               <milled:pagination :current="3" :last="12" url="?page=" />

    Props:
      paginator  LengthAwarePaginator (liefert current/last/url automatisch)
      current    aktuelle Seite
      last       letzte Seite
      url        Anfang der Adresse; die Seitenzahl wird angehängt (Standard: "?page=")
      window     Anzahl Seiten links/rechts neben der aktuellen (Standard: 1)
      label      Zugänglicher Name der Navigation (Standard: Seitennavigation); bei mehreren Paginierungen auf einer Seite eindeutig wählen
--}}
@props(['paginator' => null, 'current' => 1, 'last' => 1, 'url' => '?page=', 'window' => 1, 'label' => __('milled::milled.pagination.label')])

@php
    $current = (int) ($paginator?->currentPage() ?? $current);
    $last = max(1, (int) ($paginator?->lastPage() ?? $last));
    $link = fn (int $page): string => $paginator ? $paginator->url($page) : $url.$page;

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
    <nav aria-label="{{ $label }}" {{ $attributes->class('milled-pagination') }}>
        <ul>
            <li>
                @if ($current > 1)
                    <a class="milled-page" href="{{ $link($current - 1) }}" rel="prev" aria-label="{{ __('milled::milled.pagination.previous') }}"><milled:icon name="chevron-left" class="size-4" /></a>
                @else
                    <span class="milled-page" role="link" aria-disabled="true" aria-label="{{ __('milled::milled.pagination.previous') }}"><milled:icon name="chevron-left" class="size-4" /></span>
                @endif
            </li>
            @foreach ($items as $item)
                <li>
                    @if ($item === null)
                        <span class="milled-page milled-page--gap" aria-hidden="true">…</span>
                    @elseif ($item === $current)
                        <span class="milled-page" aria-current="page">{{ $item }}</span>
                    @else
                        <a class="milled-page" href="{{ $link($item) }}" aria-label="{{ __('milled::milled.pagination.page', ['page' => $item]) }}">{{ $item }}</a>
                    @endif
                </li>
            @endforeach
            <li>
                @if ($current < $last)
                    <a class="milled-page" href="{{ $link($current + 1) }}" rel="next" aria-label="{{ __('milled::milled.pagination.next') }}"><milled:icon name="chevron-right" class="size-4" /></a>
                @else
                    <span class="milled-page" role="link" aria-disabled="true" aria-label="{{ __('milled::milled.pagination.next') }}"><milled:icon name="chevron-right" class="size-4" /></span>
                @endif
            </li>
        </ul>
    </nav>
@endif

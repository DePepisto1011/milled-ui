{{-- Milled - "Zurück" und "Weiter" für simplePaginate() und cursorPaginate(): ->links('milled::paginator-simple') --}}
@if ($paginator->hasPages())
    <nav aria-label="{{ __('milled::milled.pagination.label') }}" class="milled-pagination">
        <ul>
            <li>
                @if ($paginator->previousPageUrl())
                    <a class="milled-page milled-page--wide" href="{{ $paginator->previousPageUrl() }}" rel="prev"><milled:icon name="chevron-left" class="size-4" /> {{ __('milled::milled.pagination.previous') }}</a>
                @else
                    <span class="milled-page milled-page--wide" role="link" aria-disabled="true"><milled:icon name="chevron-left" class="size-4" /> {{ __('milled::milled.pagination.previous') }}</span>
                @endif
            </li>
            <li>
                @if ($paginator->nextPageUrl())
                    <a class="milled-page milled-page--wide" href="{{ $paginator->nextPageUrl() }}" rel="next">{{ __('milled::milled.pagination.next') }} <milled:icon name="chevron-right" class="size-4" /></a>
                @else
                    <span class="milled-page milled-page--wide" role="link" aria-disabled="true">{{ __('milled::milled.pagination.next') }} <milled:icon name="chevron-right" class="size-4" /></span>
                @endif
            </li>
        </ul>
    </nav>
@endif

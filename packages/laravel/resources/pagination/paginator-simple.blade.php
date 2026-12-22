{{-- Milled - "Zurück" und "Weiter" für simplePaginate() und cursorPaginate(): ->links('milled::paginator-simple') --}}
@if ($paginator->hasPages())
    <nav aria-label="{{ __('milled::milled.pagination.label') }}" class="milled-pagination milled-pagination--md">
        <ul>
            <li>
                @if ($paginator->previousPageUrl())
                    <a class="milled-page milled-page--wide" href="{{ $paginator->previousPageUrl() }}" rel="prev"><milled:icon name="chevron-left" /><span>{{ __('milled::milled.pagination.previous') }}</span></a>
                @else
                    <span class="milled-page milled-page--wide" role="link" aria-disabled="true"><milled:icon name="chevron-left" /><span>{{ __('milled::milled.pagination.previous') }}</span></span>
                @endif
            </li>
            <li>
                @if ($paginator->nextPageUrl())
                    <a class="milled-page milled-page--wide" href="{{ $paginator->nextPageUrl() }}" rel="next"><span>{{ __('milled::milled.pagination.next') }}</span><milled:icon name="chevron-right" /></a>
                @else
                    <span class="milled-page milled-page--wide" role="link" aria-disabled="true"><span>{{ __('milled::milled.pagination.next') }}</span><milled:icon name="chevron-right" /></span>
                @endif
            </li>
        </ul>
    </nav>
@endif

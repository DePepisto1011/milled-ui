{{-- Milled - Seitenzahlen für Laravels $paginator->links(): \Milled\Milled::usePagination() oder ->links('milled::paginator') --}}
@if ($paginator->hasPages())
    <milled:pagination :paginator="$paginator" />
@endif

{{-- Milled – Karte im Kanban-Board (ziehbar und per Tastatur verschiebbar). Prop: id (eindeutig). --}}
@props(['id'])

<li draggable="true" tabindex="0" data-milled-card data-id="{{ $id }}" aria-roledescription="verschiebbare Karte" {{ $attributes->class('milled-card-item') }}>{{ $slot }}</li>

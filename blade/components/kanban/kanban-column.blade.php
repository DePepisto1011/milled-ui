{{--
    Milled – Spalte im Kanban-Board

    Props:
      id  Eindeutige Kennung der Spalte
      title  Überschrift der Spalte
    Slots:
      default  Karten (kanban-card)
--}}
@props(['id', 'title'])

<section class="milled-column" data-milled-column data-id="{{ $id }}" aria-label="{{ $title }}" {{ $attributes }}>
    <header class="milled-column__header">
        <span data-milled-column-title>{{ $title }}</span>
        <span class="milled-column__count" data-milled-count></span>
    </header>
    <ul class="milled-column__list" data-milled-list>{{ $slot }}</ul>
</section>

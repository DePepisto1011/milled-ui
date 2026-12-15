{{--
    Milled – Karte im Kanban-Board

    Ziehbar mit der Maus und per Tastatur verschiebbar (Alt + Pfeiltasten).

    Props:
      id  Eindeutige Kennung, wird im Ereignis milled-kanban-move gemeldet
    Slots:
      default  Inhalt der Karte
--}}
@props(['id'])

<li draggable="true" tabindex="0" data-milled-card data-id="{{ $id }}" aria-roledescription="{{ __('milled::milled.common.draggable_card') }}" {{ $attributes->class('milled-card-item') }}>{{ $slot }}</li>

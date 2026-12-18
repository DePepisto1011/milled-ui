{{--
    Milled – Karte im Kanban-Board

    Ziehbar mit der Maus und per Tastatur verschiebbar (Alt + Pfeiltasten).
    Im Board mit editable erscheinen beim Überfahren und bei Fokus Stift (umbenennen) und Löschen. Zum Umbenennen braucht der Inhalt ein
    Element mit data-milled-card-title; ohne dieses entfällt der Stift.

    Props:
      id  Eindeutige Kennung, wird im Ereignis milled-kanban-move gemeldet
    Slots:
      default  Inhalt der Karte
--}}
@props(['id'])

<li draggable="true" tabindex="0" data-milled-card data-id="{{ $id }}" aria-roledescription="{{ __('milled::milled.common.draggable_card') }}" {{ $attributes->class('milled-card-item') }}>
    <span class="milled-card-item__body">{{ $slot }}</span>
    <span class="milled-card-item__actions">
        <button type="button" class="milled-column__tool" data-action="edit-card" aria-label="{{ __('milled::milled.kanban.rename_card') }}" title="{{ __('milled::milled.kanban.rename') }}">
            <milled:icon name="pencil-square" class="milled-kanban__icon" />
        </button>
        <button type="button" class="milled-column__tool milled-column__tool--danger" data-action="delete-card" aria-label="{{ __('milled::milled.kanban.delete_card') }}" title="{{ __('milled::milled.kanban.delete_card') }}">
            <milled:icon name="trash" class="milled-kanban__icon" />
        </button>
    </span>
</li>

{{--
    Milled - Tabellenzeile (markiert die Zeile für Sortierung, Suche und Auswahl)

    Props:
      key  Schlüssel der Zeile, z. B. die ID; nötig, wenn die Tabelle selectable ist und die Auswahl Neuladen überleben soll
           (ohne key zählt die Reihenfolge der Zeilen). Livewire: key wird auch als wire:key ausgegeben (außer die Zeile hat schon
           einen eigenen), damit Livewire die Zeilen nach einem Update richtig zuordnet; in @foreach also :key="$row->getKey()"
      label  Name der Zeile für das Auswahl-Kästchen, z. B. "Anna" → „Anna auswählen“ (sonst heißen alle Kästchen „Zeile auswählen“)
    Ist die Tabelle selectable, setzt die Zeile selbst das Kästchen vorn davor (bei single ein Radio) und wird beim Auswählen
    hervorgehoben (data-selected). Den Zustand trägt das Kästchen; aria-selected gehört nicht an eine Zeile einer normalen Tabelle.
--}}
@aware(['selectable' => false])
@props(['key' => null, 'label' => null])

@php
    if ($key !== null && (string) $key !== '' && ! $attributes->has('wire:key')) {
        $attributes = $attributes->merge(['wire:key' => (string) $key]);
    }
    $selectable = in_array($selectable, ['multiple', 'single'], true) ? $selectable : ($selectable === true ? 'multiple' : '');
    $selectLabel = $label !== null && trim((string) $label) !== ''
        ? __('milled::milled.table.select_row_named', ['name' => trim((string) $label)])
        : __('milled::milled.table.select_row');
@endphp

<tr data-milled-row @if ($key !== null) data-key="{{ $key }}" @endif @if ($selectable !== '') x-bind:data-selected="isSelected($el.dataset.key) ? 'true' : 'false'" @endif {{ $attributes }}>
    @if ($selectable === 'single')
        <td class="milled-table__select"><input type="radio" class="milled-radio" aria-label="{{ $selectLabel }}" x-bind:name="uid + '-row'" x-bind:checked="isSelected($el.closest('tr').dataset.key)" x-on:change="toggleRow($el.closest('tr').dataset.key)"></td>
    @elseif ($selectable !== '')
        <td class="milled-table__select"><input type="checkbox" class="milled-checkbox" aria-label="{{ $selectLabel }}" x-bind:checked="isSelected($el.closest('tr').dataset.key)" x-on:change="toggleRow($el.closest('tr').dataset.key)"></td>
    @endif
    {{ $slot }}
</tr>

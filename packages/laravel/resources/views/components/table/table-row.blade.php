{{--
    Milled - Tabellenzeile (markiert die Zeile für Sortierung, Suche und Auswahl)

    Props:
      key  Schlüssel der Zeile, z. B. die ID; nötig, wenn die Tabelle selectable ist und die Auswahl Neuladen überleben soll
           (ohne key zählt die Reihenfolge der Zeilen). Livewire: key wird auch als wire:key ausgegeben (außer die Zeile hat schon
           einen eigenen), damit Livewire die Zeilen nach einem Update richtig zuordnet; in @foreach also :key="$row->getKey()"
    Ist die Tabelle selectable, setzt die Zeile selbst das Kästchen vorn davor und wird beim Auswählen hervorgehoben (data-selected).
--}}
@aware(['selectable' => false])
@props(['key' => null])

@php
    if ($key !== null && (string) $key !== '' && ! $attributes->has('wire:key')) {
        $attributes = $attributes->merge(['wire:key' => (string) $key]);
    }
    $selectable = in_array($selectable, ['multiple', 'single'], true) ? $selectable : ($selectable === true ? 'multiple' : '');
@endphp

<tr data-milled-row @if ($key !== null) data-key="{{ $key }}" @endif @if ($selectable !== '') x-bind:data-selected="isSelected($el.dataset.key) ? 'true' : 'false'" x-bind:aria-selected="isSelected($el.dataset.key) ? 'true' : 'false'" @endif {{ $attributes }}>
    @if ($selectable !== '')
        <td class="milled-table__select"><input type="checkbox" class="milled-checkbox" aria-label="{{ __('milled::milled.table.select_row') }}" x-bind:checked="isSelected($el.closest('tr').dataset.key)" x-on:change="toggleRow($el.closest('tr').dataset.key)"></td>
    @endif
    {{ $slot }}
</tr>

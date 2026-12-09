{{--
    Milled – Tabellenzelle
    Prop: sort  Wert, nach dem sortiert wird (z. B. 2025-03-14 statt "14. März"). Ohne Angabe zählt der sichtbare Text.
--}}
@props(['sort' => null])

<td @if ($sort !== null) data-sort="{{ $sort }}" @endif {{ $attributes }}>{{ $slot }}</td>

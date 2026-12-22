{{--
    Milled – Tabellenzelle

    Props:
      sort    Wert, nach dem sortiert wird (z. B. 2025-03-14 statt "14. März"); ohne Angabe zählt der Text
      filter  Wert, nach dem gefiltert wird (z. B. "aktiv" statt Badge-Text); ohne Angabe zählt der Text
      header  true = Zeilenkopf: die Zelle wird <th scope="row">, Screenreader sagen ihren Text beim Wechsel der Spalte mit an
              (z. B. der Name in der ersten Spalte)
      align   start | center | end: Ausrichtung; end = rechtsbündig mit gleich breiten Ziffern (für Zahlen und Beträge)
    Slots:
      default  Inhalt der Zelle
--}}
@props(['sort' => null, 'filter' => null, 'header' => false, 'align' => null])

@php
    $header = \Milled\Props::bool($header);
    $attributes = $attributes->class([
        'milled-table__cell--end' => $align === 'end',
        'milled-table__cell--center' => $align === 'center',
    ]);
@endphp

@if ($header)
<th scope="row" @if ($sort !== null) data-sort="{{ $sort }}" @endif @if ($filter !== null) data-filter="{{ $filter }}" @endif {{ $attributes }}>{{ $slot }}</th>
@else
<td @if ($sort !== null) data-sort="{{ $sort }}" @endif @if ($filter !== null) data-filter="{{ $filter }}" @endif {{ $attributes }}>{{ $slot }}</td>
@endif

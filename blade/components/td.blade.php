{{--
    Milled – Tabellenzelle

    Props:
      sort    Wert, nach dem sortiert wird (z. B. 2025-03-14 statt "14. März"); ohne Angabe zählt der Text
      filter  Wert, nach dem gefiltert wird (z. B. "aktiv" statt Badge-Text); ohne Angabe zählt der Text
    Slots:
      default  Inhalt der Zelle
--}}
@props(['sort' => null, 'filter' => null])

<td @if ($sort !== null) data-sort="{{ $sort }}" @endif @if ($filter !== null) data-filter="{{ $filter }}" @endif {{ $attributes }}>{{ $slot }}</td>

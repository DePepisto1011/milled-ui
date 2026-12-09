{{--
    Milled – Tabellenzelle

    Props:
      sort  Wert, nach dem sortiert wird (z. B. 2025-03-14 statt "14. März"); ohne Angabe zählt der Text
    Slots:
      default  Inhalt der Zelle
--}}
@props(['sort' => null])

<td @if ($sort !== null) data-sort="{{ $sort }}" @endif {{ $attributes }}>{{ $slot }}</td>

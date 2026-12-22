{{--
    Milled - Tabellenkopf

    Was: Die Kopfzeile der Tabelle; enthält <milled:table-column> für jede Spalte.
    Warum: Kein <x-slot:head> mit rohem <tr> mehr; der Kopf liest sich wie die Zeilen.

    Beispiel:
      <milled:table-columns>
          <milled:table-column sortable>Name</milled:table-column>
          <milled:table-column>Rolle</milled:table-column>
      </milled:table-columns>

    Slots:
      default  die Spalten (<milled:table-column>)
--}}
<thead x-ref="head" {{ $attributes }}><tr>{{ $slot }}</tr></thead>

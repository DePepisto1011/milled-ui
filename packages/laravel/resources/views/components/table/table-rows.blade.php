{{--
    Milled - Tabellenzeilen

    Was: Der Körper der Tabelle; enthält <milled:table-row> für jede Zeile.
    Warum: Gegenstück zu <milled:table-columns>; Sortieren, Suchen und Auswahl arbeiten auf diesen Zeilen.

    Beispiel:
      <milled:table-rows>
          <milled:table-row key="1"><milled:table-cell>Anna</milled:table-cell></milled:table-row>
      </milled:table-rows>

    Slots:
      default  die Zeilen (<milled:table-row>)
--}}
<tbody x-ref="body" {{ $attributes }}>{{ $slot }}</tbody>

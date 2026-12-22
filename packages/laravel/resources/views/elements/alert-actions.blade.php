{{--
    Milled - Aktionen im Alert

    Was: Eine Reihe Knöpfe unter dem Text eines Alerts. Gehört als Kind in <milled:alert>.
    Warum: Kein <x-slot:actions> mehr; die Knöpfe stehen im Inhalt des Alerts, wie sie gezeigt werden. In der Karte (appearance="card") bilden
           sie den Fuß über die volle Breite, rechtsbündig; in Box und Balken stehen sie unter dem Text.

    Beispiel:
      <milled:alert title="Speicher fast voll">
          Erweitere deinen Plan.
          <milled:alert-actions>
              <milled:button size="sm">Upgrade</milled:button>
          </milled:alert-actions>
      </milled:alert>

    Slots:
      default  die Knöpfe
--}}
{{-- Die Kommentare markieren die Aktionen: in der Karte holt <milled:alert> sie heraus und setzt sie als Fuß über die volle Breite --}}
<!--milled-alert-actions--><div {{ $attributes->class('milled-alert__actions') }}>{{ $slot }}</div><!--/milled-alert-actions-->

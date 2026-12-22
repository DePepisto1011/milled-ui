{{--
    Milled - Aktionen im Alert

    Was: Eine Reihe Knöpfe unter dem Text eines Alerts. Gehört als Kind in <milled:alert>.
    Warum: Kein <x-slot:actions> mehr; die Knöpfe stehen im Inhalt des Alerts, wie sie gezeigt werden.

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
<div {{ $attributes->class('milled-alert__actions') }}>{{ $slot }}</div>

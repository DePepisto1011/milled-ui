{{--
    Milled – Header Action (kleiner Knopf rechts in der Kopfzeile)

    Was: Icon-Knopf (oder Link) für Konto, Merkliste, Warenkorb, Beratung usw. mit optionalem Zähler-Punkt.
         Mit text steht neben dem Symbol eine Beschriftung (auf kleinen Bildschirmen nur das Symbol).
    Warum: Alle Aktionen der Kopfzeile sehen gleich aus, der Zähler ist richtig positioniert und der
           Bildschirmleser bekommt Name und Anzahl ("Warenkorb, 3").

    Props:
      icon    Icon-Name (heroicons), z. B. shopping-bag, heart, user
      label   Zugänglicher Name (Pflicht)
      href    wenn gesetzt, wird es ein Link statt eines Knopfs
      text    sichtbare Beschriftung neben dem Symbol (optional)
      count   Zähler am Symbol; erscheint ab 1 (optional)
    Weitere Attribute (z. B. x-on:click) gehen an den Knopf bzw. Link.
--}}
@props(['icon', 'label', 'href' => null, 'text' => null, 'count' => null])

@php
    $hasCount = $count !== null && (int) $count > 0;
    $name = $label.($hasCount ? ', '.(int) $count : '');
    // Sichtbar höchstens zweistellig (99+), der zugängliche Name nennt die genaue Zahl
    $countText = $hasCount ? ((int) $count > 99 ? '99+' : (string) (int) $count) : null;
@endphp

<span @class(['milled-header-action', 'milled-header-action--text' => $text])>
    <milled:button variant="ghost" size="sm" :icon="! $text" :href="$href" :label="$name" {{ $attributes }}>
        <milled:icon :name="$icon" class="milled-header-action__icon" />
        @if ($text)<span class="milled-header-action__text">{{ $text }}</span>@endif
    </milled:button>
    @if ($hasCount)<span class="milled-header-action__count" aria-hidden="true">{{ $countText }}</span>@endif
</span>

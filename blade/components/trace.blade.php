{{--
    Milled – Trace (Verlauf von Schritten)

    Eine Liste von Schritten, z. B. was ein Agent oder Prozess getan hat: Werkzeugaufrufe, Befehle, Suchen, Quellen.
    Jeder Schritt ist eine <x-milled::trace-line> mit Icon, Titel, optionaler Beschreibung und Status; ein Schritt kann
    aufklappen (Slot detail), verlinken (href) und weitere Schritte enthalten (verschachtelte Trace).

    Props:
      label  Zugänglicher Name der Liste (optional)
    Slots:
      default  die <x-milled::trace-line>-Schritte
--}}
@props(['label' => null])

<ul {{ $attributes->class('milled-trace') }} @if ($label) aria-label="{{ $label }}" @endif>
    {{ $slot }}
</ul>
{{--
    Milled – Header Actions (Gruppe kleiner Aktionen rechts in der Kopfzeile)

    Was: Reihe aus <milled:header-action> mit gleichmäßigem Abstand, gehört in den Slot "actions" des Site-Headers.

    Props:
      label  Zugänglicher Name der Gruppe (optional)
    Slots:
      default  die <milled:header-action>-Einträge, daneben auch Suchfeld oder Dropdowns
--}}
@props(['label' => null])

<div {{ $attributes->class('milled-header-actions') }} @if ($label) role="group" aria-label="{{ $label }}" @endif>{{ $slot }}</div>

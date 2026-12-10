{{--
    Milled – Einstellungsliste

    Fläche mit Trennlinien für mehrere <x-milled::setting-picker>-Zeilen (z. B. Darstellung, Filter, Voreinstellungen).

    Props:
      label  Zugänglicher Name der Gruppe (optional)
    Slots:
      default  die <x-milled::setting-picker>-Zeilen
--}}
@props(['label' => null])

<div role="group" @if ($label) aria-label="{{ $label }}" @endif {{ $attributes->class('milled-setting-list') }}>{{ $slot }}</div>
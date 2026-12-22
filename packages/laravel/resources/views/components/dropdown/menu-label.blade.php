{{--
    Milled - Menü-Überschrift (kleine Beschriftung in Großbuchstaben über einer Gruppe von Einträgen)

    Für Screenreader trägt erst <milled:menu-group label="…"> die Gruppe (role="group" mit aria-labelledby). Eine freie
    Überschrift ist nur Optik (role="none") und wird im Menü nicht vorgelesen. Die id setzt <milled:menu-group> selbst.

    Slots:
      default  Text der Überschrift
--}}
<div role="none" {{ $attributes->class('milled-menu-label') }}>{{ $slot }}</div>
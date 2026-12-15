{{--
    Milled – Widget Grid (12-Spalten-Raster für Widgets)

    Was: Ordnet mehrere <milled:widget> in einem Raster mit zwölf Spalten an. Jedes Widget bestimmt mit span, wie viele
         Spalten es belegt (z. B. 8 und 4 nebeneinander, 6 und 6, 12 für die ganze Breite). Mit resizable am Widget
         kann man die Breite selbst ändern. Auf kleinen Bildschirmen steht jedes Widget in ganzer Breite.
    Warum: Ein Dashboard braucht überall denselben Abstand und dieselben Spalten; so ist die Breite pro Widget nur eine Zahl.

    Höhe: Jedes Widget entscheidet selbst mit equal (oder hinter dem Stift), ob es sich an die Höhe der Reihe angleicht.
    Slots:
      default  die <milled:widget>-Einträge (andere Elemente belegen die ganze Breite)
--}}
<div {{ $attributes->class('milled-widget-grid') }}>{{ $slot }}</div>

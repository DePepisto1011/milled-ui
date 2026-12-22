{{--
    Milled - Map Popup (freies Fenster an einem Ort der <milled:map>)

    Was: Ein Fenster mit Inhalt an einem Ort, ohne Markierung, z. B. "Abholung bereit". Es ist sofort sichtbar.
    Warum: Für Hinweise, die zu einem Ort gehören, aber keinen Punkt brauchen.

    Props:
      latitude      Breitengrad (Pflicht)
      longitude     Längengrad (Pflicht)
      name          Name für Ereignisse (Standard: leer)
      close-button  true = Schließen-Knopf; beim Schließen kommt das Ereignis milled-map-popup-close (Standard: true).
                    Esc schließt das Fenster ebenfalls; mit false bleibt es nur per Esc schließbar
    Slots:
      default  Inhalt des Fensters
--}}
@props(['latitude', 'longitude', 'name' => null, 'closeButton' => true])

<div hidden data-milled-map-item="popup" data-lat="{{ (float) $latitude }}" data-lng="{{ (float) $longitude }}" data-name="{{ $name }}" data-close-button="{{ filter_var($closeButton, FILTER_VALIDATE_BOOLEAN) ? 'true' : 'false' }}">
    <div data-part="popup">{{ $slot }}</div>
</div>

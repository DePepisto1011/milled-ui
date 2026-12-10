{{--
    Milled – Icon (Heroicons, MIT-Lizenz)

    Was: Zeigt ein Icon anhand seines Namens, z. B. <x-milled::icon name="trash" />.
    Warum: Die Icons werden mit dem Paket mitgeliefert (Ordner blade/elements/icon/), es ist keine
           zusätzliche Bibliothek nötig. Größe und Farbe kommen über Klassen/currentColor:
           <x-milled::icon name="check" class="size-4 text-milled-accent-text" />

    Props:
      name  Icon-Name (siehe Docs-Seite, Abschnitt Icons)
--}}
@props(['name'])

<x-dynamic-component :component="'milled::icon.'.$name" {{ $attributes }} />

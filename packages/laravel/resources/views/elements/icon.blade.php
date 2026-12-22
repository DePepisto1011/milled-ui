{{--
    Milled – Icon (Heroicons, Tabler, Lucide)

    Was: Zeigt ein Icon anhand seines Namens, z. B. <milled:icon name="trash" />.
    Warum: Die Icons liegen als SVG-Dateien im Paket (Ordner icons/), es ist keine zusätzliche Bibliothek nötig.
           Größe und Farbe kommen über Klassen/currentColor: <milled:icon name="check" class="size-4 text-milled-primary-text" />
           Ohne Klasse gilt --milled-icon-size des Eltern-Elements (Buttons setzen sie je Größe), sonst 20 px.
           Ohne Präfix gilt das Icon-Set des Presets (Heroicons, Tabler oder Lucide); fehlt dort ein Motiv, kommt das Heroicon.
           Ohne label ist das Icon dekorativ (aria-hidden); mit label ist es ein beschriftetes Bild (role="img").

    Props:
      name     Icon-Name (Heroicons-Namen, siehe Docs-Seite Icons) oder mit Präfix aus einem Set, z. B. tabler:brand-github,
               lucide:house, heroicons:trash. Mit Präfix gilt der eigene Name des Sets; nicht mitgelieferte Icons werden in
               node_modules der App gesucht (npm install @tabler/icons bzw. lucide-static)
      variant  outline | solid | mini | micro (Standard: outline). solid = gefüllt; mini (20 px) und micro (16 px) sind für
               kleine Größen gezeichnet (nur Heroicons; Tabler nutzt für alle gefüllten Varianten "filled", Lucide nur Umrisse)
      set      heroicons | tabler | lucide: Set für dieses eine Icon erzwingen (Standard: Set des Presets)
      stroke   Strichstärke für Umriss-Icons, z. B. 1.5 oder 2 (Standard: wie im Set)
      label    Zugänglicher Name für bedeutungstragende Icons ohne Text (z. B. Statussymbol in einer Tabelle)
--}}
@props(['name', 'variant' => null, 'set' => null, 'stroke' => null, 'label' => null])

@php
    $icon = \Milled\Icons::get((string) $name, $variant, $set);
    if ($icon === null && app()->hasDebugModeEnabled()) {
        throw new \InvalidArgumentException("Milled: Icon [{$name}] nicht gefunden. Namen siehe Docs-Seite Icons; für tabler:/lucide: ggf. npm install @tabler/icons bzw. lucide-static.");
    }
    $svgAttrs = $icon['attrs'] ?? [];
    if ($stroke !== null && isset($svgAttrs['stroke-width'])) {
        $svgAttrs['stroke-width'] = (string) $stroke;
    }
@endphp

@if ($icon)
<svg xmlns="http://www.w3.org/2000/svg" @foreach ($svgAttrs as $key => $value){{ $key }}="{{ $value }}" @endforeach @if (filled($label)) role="img" aria-label="{{ $label }}" @else aria-hidden="true" @endif data-slot="icon" data-icon="{{ $icon['id'] }}" {{ $attributes->class('milled-icon') }}>{!! $icon['inner'] !!}</svg>
@endif

{{--
    Milled – Description List (Beschreibungsliste, z. B. für Eigenschaften, Details, Steckbriefe)

    Semantisch eine Definitionsliste (dl mit dt und dd). Jede Zeile hat links einen Begriff und rechts die Beschreibung.
    Auf schmalen Bildschirmen stehen beide untereinander.

    Props:
      items  Liste von Zeilen: ['term' => 'size', 'description' => 'Größe des Buttons', 'meta' => 'Standard: md', 'required' => false]
      mono   true = Begriff in Mono-Schrift als Code-Markierung (Standard); false = normaler Text
    Zeilenfelder: term (Pflicht), description, meta (kleine Zusatzzeile, z. B. Standardwert), required (true = zeigt "Pflicht")
--}}
@props(['items' => [], 'mono' => true])

<dl {{ $attributes->class('milled-dl') }}>
    @foreach ($items as $item)
        <div class="milled-dl__row">
            <dt class="milled-dl__term">
                @if ($mono)<code>{{ $item['term'] }}</code>@else{{ $item['term'] }}@endif
                @if (! empty($item['required']))<span class="milled-dl__required">{{ __('milled::milled.common.required') }}</span>@endif
            </dt>
            <dd class="milled-dl__desc">
                @if (! empty($item['description']))<span>{{ $item['description'] }}</span>@endif
                @if (! empty($item['meta']))<span class="milled-dl__meta">{{ $item['meta'] }}</span>@endif
            </dd>
        </div>
    @endforeach
</dl>

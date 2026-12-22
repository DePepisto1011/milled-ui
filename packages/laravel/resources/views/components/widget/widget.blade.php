{{--
    Milled - Widget (Card im Widget-Look für Dashboards)

    Was: Eine <milled:card inset>: Ein ruhiger Rahmen mit Titel, Beschreibung, Legende und Aktionen oben und einer abgesetzten, helleren Inhaltsfläche darin.
         Darunter optional eine Fußzeile. Mehrere Widgets bilden zusammen ein Dashboard mit gleichem Rhythmus.
    Warum: Ein Diagramm, eine Tabelle oder eine Kennzahl braucht immer denselben Rahmen. Das Widget liefert ihn, der Inhalt bleibt frei.
           Für Tabellen und andere randlose Inhalte nimmt flush den Innenabstand der Inhaltsfläche weg.

    Props:
      title        Titel des Widgets
      description  Beschreibung neben oder unter dem Titel
      flush        true = Inhaltsfläche ohne Innenabstand, z. B. für eine Tabelle (Standard: false)
      heading      h2 | h3 | h4: Ebene der Überschrift (Standard: h3)
      tone         default | primary | accent: Rahmen in der Primär- oder Akzentfarbe, die Inhaltsfläche bleibt hell (Standard: default)
      glow         false | primary | accent: zarter Farbschimmer oben rechts in der Inhaltsfläche, wie bei den Kacheln der Startseite
                   (true = primary). Passt zu einem hellen Rahmen und zu tone (Standard: false)
      span         Breite in einem 12-Spalten-Raster (1–12), gilt in einem <milled:widget-grid> (Standard: 12 = ganze Breite);
                   in einem schmalen Raster (unter 40 rem Breite des Rasters, nicht des Bildschirms) immer ganze Breite
      resizable    true = Stift oben rechts: öffnet eine kleine Auswahl der Breite (3, 4, 6, 8, 9 oder 12 von 12 Spalten). Der Stift
                   sitzt immer an derselben Stelle (Ecke oben rechts). In einem <milled:widget-grid editable> erscheint er nur im Anpassen-Modus
      name         Kennung des Widgets: merkt die gewählte Breite im Browser (localStorage) und macht das Widget im Raster mit editable
                   verschiebbar, auch in andere Spalten, und entfernbar (steht dann im Katalog "Widget hinzufügen"); muss im Raster eindeutig sein
      spans        Liste der wählbaren Breiten (Standard: [3, 4, 6, 8, 9, 12])
      key          wire:key des Widgets (in @foreach z. B. :key="$widget->getKey()"); ohne key gilt milled-widget-{name}
    Slots:
      default  der Inhalt: Diagramm, Tabelle, Kennzahlen …
      legend   Legende rechts oben, z. B. <milled:widget-legend-item color="var(--color-milled-primary)">Besucher</milled:widget-legend-item>
      actions  Aktionen rechts oben, z. B. ein Zeitraum-Auswahlfeld oder ein Menü
      footer   Zeile unter der Inhaltsfläche, z. B. "Zuletzt aktualisiert vor 5 Minuten"

    Livewire: Mit name bekommt das Widget einen festen wire:key (milled-widget-{name}), außer es ist schon ein eigener gesetzt.
--}}
@props(['title' => null, 'description' => null, 'flush' => false, 'heading' => 'h3', 'tone' => 'default', 'glow' => false, 'span' => 12, 'resizable' => false, 'name' => null, 'spans' => [3, 4, 6, 8, 9, 12], 'key' => null])

@php
    $heading = in_array($heading, ['h2', 'h3', 'h4'], true) ? $heading : 'h3';
    $id = \Milled\Milled::id('widget', $attributes);
    $resizable = filter_var($resizable, FILTER_VALIDATE_BOOLEAN);
    $spans = collect((array) $spans)->map(fn ($s) => (int) $s)->filter(fn (int $s) => $s >= 1 && $s <= 12)->unique()->sort()->values()->all() ?: [12];
    $span = min(12, max(1, (int) $span));
    $hasControls = $resizable || $name;

    // Breite im Raster: Ausdehnung in Spalten (span), mit resizable und name auch im Browser einstellbar und gemerkt
    $attributes = $attributes->class(['milled-widget', 'milled-widget--resizable' => $resizable])->merge(['style' => '--milled-span: '.$span]);
    if ($name) {
        $attributes = $attributes->merge(['data-widget' => $name, 'data-widget-title' => $title]);
        // Fester wire:key aus name: Livewire ordnet das Widget nach dem Neurendern zu, auch wenn es im Browser verschoben wurde
        if (! $attributes->has('wire:key') && (string) $key === '') {
            $attributes = $attributes->merge(['wire:key' => 'milled-widget-'.$name]);
        }
    }
    // Prop key (ARCHITECTURE-CONTRACT 6.4): gilt vor dem aus name abgeleiteten, ein eigener wire:key gilt vor beiden
    if (! $attributes->has('wire:key') && (string) $key !== '') {
        $attributes = $attributes->merge(['wire:key' => (string) $key]);
    }
    if ($resizable) {
        $attributes = $attributes->merge([
            'x-data' => '{ span: '.$span.', name: '.json_encode($name).', open: false, init() { if (this.name) { const saved = parseInt(localStorage.getItem(\'milled-widget-\' + this.name)); if (saved >= 1 && saved <= 12) { this.span = saved } } }, set(value) { this.span = value; if (this.name) { localStorage.setItem(\'milled-widget-\' + this.name, value) } } }',
            'x-bind:style' => "'--milled-span: ' + span",
            'x-milled-dismiss' => 'open',
            'x-on:milled-dismiss' => 'open = false',
        ]);
    }
@endphp

<milled:card
    :title="$title"
    :description="$description"
    :level="(int) substr($heading, 1)"
    :flush="$flush"
    :tone="$tone"
    :glow="$glow"
    :inset="true"
    tag="section"
    {{ $attributes }}
>
    {{ $slot }}
    @isset($legend)
        <x-slot:legend>{{ $legend }}</x-slot:legend>
    @endisset
    @isset($actions)
        <x-slot:actions>{{ $actions }}</x-slot:actions>
    @endisset
    @isset($footer)
        <x-slot:footer>{{ $footer }}</x-slot:footer>
    @endisset
    @if ($hasControls)
        {{-- Bedienelemente immer oben rechts in der Ecke: Griff zum Verschieben, Entfernen und Stift für die Breite --}}
        <x-slot:controls>
            @if ($name)
                <button type="button" class="milled-widget__grip" data-widget-grip aria-label="{{ __('milled::milled.widget.move_hint') }}" title="{{ __('milled::milled.widget.move') }}">
                    <milled:icon name="arrows-up-down" class="milled-widget__edit-icon" />
                </button>
                <button type="button" class="milled-widget__remove" x-on:click="typeof remove === 'function' && remove($el.closest('[data-widget]'))" aria-label="{{ __('milled::milled.widget.remove') }}" title="{{ __('milled::milled.widget.remove_title') }}">
                    <milled:icon name="x-mark" class="milled-widget__edit-icon" />
                </button>
            @endif
            @if ($resizable)
                <div class="milled-widget__edit">
                    <button type="button" class="milled-widget__edit-btn" x-on:click="open = ! open" x-bind:aria-expanded="open ? 'true' : 'false'" aria-expanded="false" aria-controls="{{ $id }}-breite" aria-label="{{ __('milled::milled.widget.change_width') }}" title="{{ __('milled::milled.widget.change_width_short') }}">
                        <milled:icon name="pencil-square" class="milled-widget__edit-icon" />
                    </button>
                    <div id="{{ $id }}-breite" class="milled-widget__edit-panel milled-panel" x-show="open" x-cloak role="group" aria-label="{{ __('milled::milled.widget.width_in_columns') }}">
                        <p class="milled-widget__edit-title">{{ __('milled::milled.widget.width') }} <span class="tabular-nums" x-text="span + @js(' '.__('milled::milled.widget.of_twelve'))">{{ $span }} {{ __('milled::milled.widget.of_twelve') }}</span></p>
                        <div class="milled-widget__edit-bar" aria-hidden="true">
                            @for ($i = 1; $i <= 12; $i++)<span x-bind:data-on="{{ $i }} <= span ? 'true' : 'false'"></span>@endfor
                        </div>
                        <div class="milled-widget__edit-options">
                            @foreach ($spans as $option)
                                <button type="button" x-on:click="set({{ $option }})" x-bind:aria-pressed="span === {{ $option }} ? 'true' : 'false'" aria-pressed="false">{{ $option }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif
        </x-slot:controls>
    @endif
</milled:card>

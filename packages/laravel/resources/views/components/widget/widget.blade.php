{{--
    Milled - Widget (Rahmen für Diagramme, Tabellen und Kennzahlen im Dashboard)

    Was: Ein ruhiger Rahmen mit Titel, Beschreibung, Legende und Aktionen oben und einer abgesetzten, helleren Inhaltsfläche darin.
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
                   auf kleinen Bildschirmen immer ganze Breite
      resizable    true = Stift oben rechts: öffnet eine kleine Auswahl der Breite (3, 4, 6, 8, 9 oder 12 von 12 Spalten). Der Stift
                   sitzt immer an derselben Stelle (Ecke oben rechts). In einem <milled:widget-grid editable> erscheint er nur im Anpassen-Modus
      name         Kennung des Widgets: merkt die gewählte Breite im Browser (localStorage) und macht das Widget im Raster mit editable
                   verschiebbar, auch in andere Spalten, und entfernbar (steht dann im Katalog "Widget hinzufügen"); muss im Raster eindeutig sein
      spans        Liste der wählbaren Breiten (Standard: [3, 4, 6, 8, 9, 12])
    Slots:
      default  der Inhalt: Diagramm, Tabelle, Kennzahlen …
      legend   Legende rechts oben, z. B. <milled:widget-legend-item color="var(--color-milled-primary)">Besucher</milled:widget-legend-item>
      actions  Aktionen rechts oben, z. B. ein Zeitraum-Auswahlfeld oder ein Menü
      footer   Zeile unter der Inhaltsfläche, z. B. "Zuletzt aktualisiert vor 5 Minuten"
--}}
@props(['title' => null, 'description' => null, 'flush' => false, 'heading' => 'h3', 'tone' => 'default', 'glow' => false, 'span' => 12, 'resizable' => false, 'name' => null, 'spans' => [3, 4, 6, 8, 9, 12]])

@php
    $heading = in_array($heading, ['h2', 'h3', 'h4'], true) ? $heading : 'h3';
    $tone = in_array($tone, ['primary', 'accent'], true) ? $tone : 'default';
    $flush = filter_var($flush, FILTER_VALIDATE_BOOLEAN);
    $glowTone = $glow === 'accent' ? 'accent' : ($glow && $glow !== 'false' ? 'primary' : null);
    $id = 'milled-widget-'.substr(md5(uniqid('', true)), 0, 8);
    $resizable = filter_var($resizable, FILTER_VALIDATE_BOOLEAN);
    $spans = collect((array) $spans)->map(fn ($s) => (int) $s)->filter(fn (int $s) => $s >= 1 && $s <= 12)->unique()->sort()->values()->all() ?: [12];
    $span = min(12, max(1, (int) $span));
    $hasHeader = $title || $description || isset($legend) || isset($actions);
    $hasControls = $resizable || $name;
@endphp

<section
    {{ $attributes->class(['milled-widget', "milled-widget--{$tone}" => $tone !== 'default', "milled-widget--glow-{$glowTone}" => $glowTone, 'milled-widget--resizable' => $resizable]) }}
    @if ($title) aria-labelledby="{{ $id }}" @endif
    style="--milled-span: {{ $span }}"
    @if ($name) data-widget="{{ $name }}" data-widget-title="{{ $title }}" @endif
    @if ($resizable)
        x-data="{
            span: {{ $span }},
            name: @js($name),
            open: false,
            init() {
                if (this.name) {
                    const saved = parseInt(localStorage.getItem('milled-widget-' + this.name));
                    if (saved >= 1 && saved <= 12) { this.span = saved }
                }
            },
            set(value) {
                this.span = value;
                if (this.name) { localStorage.setItem('milled-widget-' + this.name, value) }
            },
        }"
        x-bind:style="'--milled-span: ' + span"
        x-on:keydown.escape="open = false"
        x-on:click.outside="open = false"
    @endif
>
    @if ($hasHeader)
        <header class="milled-widget__header">
            <div class="milled-widget__heading">
                @if ($title)<{{ $heading }} id="{{ $id }}" class="milled-widget__title">{{ $title }}</{{ $heading }}>@endif
                @if ($description)<p class="milled-widget__description">{{ $description }}</p>@endif
            </div>
            @isset($legend)<div class="milled-widget__legend">{{ $legend }}</div>@endisset
            @isset($actions)<div class="milled-widget__actions">{{ $actions }}</div>@endisset
        </header>
    @endif
    @if ($hasControls)
        {{-- Bedienelemente immer oben rechts in der Ecke: Griff zum Verschieben und Stift für die Breite --}}
        <div class="milled-widget__controls">
            @if ($name)
                <button type="button" class="milled-widget__grip" data-widget-grip aria-label="Widget verschieben: ziehen oder Alt plus Pfeiltasten" title="Verschieben (ziehen oder Alt + Pfeiltasten)">
                    <milled:icon name="arrows-up-down" class="milled-widget__edit-icon" />
                </button>
            @endif
            @if ($name)
                <button type="button" class="milled-widget__remove" x-on:click="typeof remove === 'function' && remove($el.closest('[data-widget]'))" aria-label="Widget entfernen" title="Entfernen (zurück in den Katalog)">
                    <milled:icon name="x-mark" class="milled-widget__edit-icon" />
                </button>
            @endif
            @if ($resizable)
                <div class="milled-widget__edit">
                    <button type="button" class="milled-widget__edit-btn" x-on:click="open = ! open" x-bind:aria-expanded="open ? 'true' : 'false'" aria-expanded="false" aria-controls="{{ $id }}-breite" aria-label="Breite des Widgets ändern" title="Breite ändern">
                        <milled:icon name="pencil-square" class="milled-widget__edit-icon" />
                    </button>
                    <div id="{{ $id }}-breite" class="milled-widget__edit-panel" x-show="open" x-cloak role="group" aria-label="Breite in Spalten von 12">
                        <p class="milled-widget__edit-title">Breite <span class="tabular-nums" x-text="span + ' von 12'">{{ $span }} von 12</span></p>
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
        </div>
    @endif
    <div @class(['milled-widget__content', 'milled-widget__content--flush' => $flush])>{{ $slot }}</div>
    @isset($footer)<footer class="milled-widget__footer">{{ $footer }}</footer>@endisset
</section>

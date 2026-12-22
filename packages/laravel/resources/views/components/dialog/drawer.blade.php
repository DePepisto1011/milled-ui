{{--
    Milled – Drawer (Slide-over, fährt vom Rand herein)

    Sieht aus wie die Sidebar: getönter Hintergrund, Einträge als Pillen, Gruppen mit kleiner Überschrift,
    Fußbereich unten. Darin passen <milled:sidebar-group> und <milled:nav-item> genauso wie Formulare.
    Öffnen mit <milled:drawer-trigger name="…"> um einen Knopf, Schließen mit <milled:drawer-close>; beide kennen nur den Namen (aus PHP/JavaScript: Ereignisse milled-open / milled-close).

    Zustand binden: wire:model="zeigeDrawer" oder x-model="offen" am Drawer (wie beim Modal); beim Schließen wird das Ereignis "close" ausgelöst.
    Attribute für Alpine/Livewire (wire:*, x-*, @*) landen am äußeren Element, alle anderen am Dialog.
    Der Dialog hat die id milled-drawer-{name} (oder das eigene id-Attribut): für aria-controls am Auslöser (controls="…").

    Props:
      name         eindeutiger Name
      title        Überschrift
      description  Untertitel
      label        zugänglicher Name ohne sichtbaren Titel; mit title nicht nötig
      icon         Icon-Name, wird als kleine Marke vor dem Titel gezeigt (optional)
      side         right | left (Standard: right)
      size         sm | md | lg: Breite 320 / 400 / 560 px (Standard: md)
      width        eigene Breite (Zahl mit rem, px, ch, vw oder %), ersetzt size; andere Werte werden ignoriert
      floating     true = eigenständige Karte mit Abstand zum Rand und allseits runden Ecken (Standard); false = bündig am Rand über die volle Höhe
      closeable    false = nicht per Esc, Klick auf den Hintergrund oder Schließen-Knopf schließbar (z. B. Pflicht-Schritt; wie beim Modal)
      hide-title   true = Titel nur für Screenreader (z. B. wenn der Inhalt selbst eine Marke/Logo zeigt)
      teleport     body | #id | .klasse | false: wohin der Overlay im Dokument verschoben wird (Standard: body). Am Ende des body wirken weder transform, filter,
                   overflow noch z-index der Umgebung auf ihn; false lässt ihn an Ort und Stelle (z. B. in einer Vorschau mit eigenem Preset)
    Slots: Standard = Inhalt, "footer" = Bereich unten (z. B. Einstellungen oder Aktionen).

    Slots:
      default  Inhalt
      footer  Bereich unten
--}}
@props(['name', 'title' => null, 'description' => null, 'label' => null, 'icon' => null, 'side' => 'right', 'size' => 'md', 'width' => null, 'hideTitle' => false, 'floating' => true, 'closeable' => true, 'teleport' => 'body'])

@php
    $side = $side === 'left' ? 'left' : 'right';
    $size = in_array($size, ['sm', 'md', 'lg'], true) ? $size : 'md';
    $floating = \Milled\Props::bool($floating);
    $closeable = \Milled\Props::bool($closeable);
    $hideTitle = \Milled\Props::bool($hideTitle);
    // Eigene Breite nur als Zahl mit Einheit (C3-16): landet in einer CSS-Variable, nie als freies CSS im style-Attribut
    $width = is_string($width) && preg_match('/^\d+(\.\d+)?(rem|px|ch|vw|%)$/', trim($width)) ? trim($width) : null;
    // Wohin der Overlay verschoben wird (Alpine x-teleport): nur body, #id oder .klasse; false = an Ort und Stelle
    $teleportTarget = in_array($teleport, [false, 'false', '0', 0, null, ''], true) ? null : (preg_match('/^(body|[#.][A-Za-z][\w-]*)$/', (string) $teleport) ? (string) $teleport : 'body');
    $teleportOpen = $teleportTarget ? '<template x-teleport="'.e($teleportTarget).'">' : '';
    $teleportClose = $teleportTarget ? '</template>' : '';

    // Attribute für Alpine und Livewire (x-model, wire:model, x-on:close …) gehören an das äußere Element, alles andere an den Dialog (C3-08)
    $outer = $attributes->filter(fn ($value, $key) => preg_match('/^(wire:|x-|@|:)/', $key));
    $inner = $attributes->filter(fn ($value, $key) => ! preg_match('/^(wire:|x-|@|:)/', $key));

    // Feste ID aus dem Namen (als Slug, damit Leerzeichen oder Umlaute die IDREF nicht zerlegen)
    $slug = \Illuminate\Support\Str::slug((string) $name);
    $dialogId = (string) ($inner->get('id') ?: ($slug !== '' ? 'milled-drawer-'.$slug : \Milled\Milled::id('drawer')));
    $titleId = $dialogId.'-title';
@endphp

<div
    x-data="milledOverlay({ name: @js($name), type: 'drawer', closeable: @js($closeable) })"
    x-modelable="open"
    {{ $outer }}
    x-on:milled-modal-open.window="onOpen($event)"
    x-on:milled-open.window="onOpen($event)"
    x-on:milled-modal-close.window="onClose($event)"
    x-on:milled-close.window="onClose($event)"
>
    {{-- Esc schließt über den Overlay-Kern (nur das oberste Overlay), der Hintergrund ebenso. milled-overlay-close kommt von
         <milled:drawer-close> ohne Namen: es schließt genau den Drawer, in dem der Knopf steht. --}}
    {!! $teleportOpen !!}
    <div
        x-ref="backdrop"
        x-show="open"
        x-cloak
        x-transition:enter="milled-overlay--enter"
        x-transition:enter-start="milled-overlay--out"
        x-transition:enter-end="milled-overlay--in"
        x-transition:leave="milled-overlay--leave"
        x-transition:leave-start="milled-overlay--in"
        x-transition:leave-end="milled-overlay--out"
        @class(['milled-overlay', 'milled-overlay--drawer-'.$side, 'milled-overlay--floating' => $floating])
        x-on:milled-overlay-close.stop="hide()"
        @if ($closeable) x-on:click.self="outside($event)" @endif
    >
        <div
            x-ref="dialog"
            id="{{ $dialogId }}"
            role="dialog"
            aria-modal="true"
            @if ($title) aria-labelledby="{{ $titleId }}" @elseif ($label) aria-label="{{ $label }}" @endif
            @if ($description) aria-describedby="{{ $titleId }}-desc" @endif
            tabindex="-1"
            @if ($width) style="--milled-drawer-width: {{ $width }}" @endif
            x-on:keydown="trap($event)"
            x-show="open"
            {{-- Hereingleiten über Komponentenklassen mit Motion-Tokens (bei reduzierter Bewegung 0 ms) --}}
            x-transition:enter="milled-drawer--enter"
            x-transition:enter-start="milled-drawer--out"
            x-transition:enter-end="milled-drawer--in"
            x-transition:leave="milled-drawer--leave"
            x-transition:leave-start="milled-drawer--in"
            x-transition:leave-end="milled-drawer--out"
            {{ $inner->except('id')->class(['milled-dialog', 'milled-dialog--drawer', 'milled-dialog--drawer-'.$size, 'milled-dialog--floating' => $floating]) }}
        >
            <div class="milled-dialog__header">
                <div class="milled-dialog__heading">
                    @if ($icon && ! $hideTitle)<span class="milled-dialog__mark"><milled:icon :name="$icon" /></span>@endif
                    <div>
                        @if ($title)<h2 id="{{ $titleId }}" @class(['milled-dialog__title', 'milled-sr-only' => $hideTitle])>{{ $title }}</h2>@endif
                        @if ($description)<p id="{{ $titleId }}-desc" class="milled-dialog__description">{{ $description }}</p>@endif
                    </div>
                </div>
                @if ($closeable)
                    <milled:close-button class="milled-dialog__close" label="{{ __('milled::milled.common.close') }}" x-on:click="hide()" />
                @endif
            </div>
            <div class="milled-dialog__body milled-scroll-fade" x-data="milledScrollFade" data-milled-scroll>{{ $slot }}</div>
            @isset($footer)
                <div class="milled-dialog__footer">{{ $footer }}</div>
            @endisset
        </div>
    </div>
    {!! $teleportClose !!}
</div>

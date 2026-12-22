{{--
    Milled – Drawer (Slide-over, fährt vom Rand herein)

    Sieht aus wie die Sidebar: getönter Hintergrund, Einträge als Pillen, Gruppen mit kleiner Überschrift,
    Fußbereich unten. Darin passen <milled:sidebar-group> und <milled:nav-item> genauso wie Formulare.
    Öffnen mit <milled:drawer-trigger name="…"> um einen Knopf, Schließen mit <milled:drawer-close>; beide kennen nur den Namen (aus PHP/JavaScript: Ereignisse milled-open / milled-close).

    Props:
      name         eindeutiger Name
      title        Überschrift
      description  Untertitel
      icon         Icon-Name, wird als kleine Marke vor dem Titel gezeigt (optional)
      side         right | left (Standard: right)
      width        Breite als CSS-Wert (Standard: 26rem)
      floating     true = eigenständige Karte mit Abstand zum Rand und allseits runden Ecken (Standard); false = bündig am Rand über die volle Höhe
      hide-title   true = Titel nur für Screenreader (z. B. wenn der Inhalt selbst eine Marke/Logo zeigt)
      teleport     body | #id | .klasse | false: wohin der Overlay im Dokument verschoben wird (Standard: body). Am Ende des body wirken weder transform, filter,
                   overflow noch z-index der Umgebung auf ihn; false lässt ihn an Ort und Stelle (z. B. in einer Vorschau mit eigenem Preset)
    Slots: Standard = Inhalt, "footer" = Bereich unten (z. B. Einstellungen oder Aktionen).

    Slots:
      default  Inhalt
      footer  Bereich unten
--}}
@props(['name', 'title' => null, 'description' => null, 'icon' => null, 'side' => 'right', 'width' => '26rem', 'hideTitle' => false, 'floating' => true, 'teleport' => 'body'])

@php
    $side = $side === 'left' ? 'left' : 'right';
    $titleId = 'milled-drawer-'.$name.'-title';
    $floating = filter_var($floating, FILTER_VALIDATE_BOOLEAN);
    // Wohin der Overlay verschoben wird (Alpine x-teleport): nur body, #id oder .klasse; false = an Ort und Stelle
    $teleportTarget = in_array($teleport, [false, 'false', '0', 0, null, ''], true) ? null : (preg_match('/^(body|[#.][A-Za-z][\w-]*)$/', (string) $teleport) ? (string) $teleport : 'body');
    $teleportOpen = $teleportTarget ? '<template x-teleport="'.e($teleportTarget).'">' : '';
    $teleportClose = $teleportTarget ? '</template>' : '';
    // schwebend: ganz aus dem Bild schieben, einschließlich des Abstands zum Rand
    $translate = $floating
        ? ($side === 'left' ? '-translate-x-[calc(100%+1rem)]' : 'translate-x-[calc(100%+1rem)]')
        : ($side === 'left' ? '-translate-x-full' : 'translate-x-full');
@endphp

<div
    x-data="milledOverlay({ name: @js($name), type: 'drawer' })"
    x-on:milled-modal-open.window="onOpen($event)"
    x-on:milled-open.window="onOpen($event)"
    x-on:milled-modal-close.window="onClose($event)"
    x-on:milled-close.window="onClose($event)"
>
    {{-- Esc schließt über den Overlay-Kern (nur das oberste Overlay), der Hintergrund ebenso --}}
    {!! $teleportOpen !!}
    <div x-ref="backdrop" x-show="open" x-cloak x-transition.opacity.duration.150ms @class(['milled-overlay', 'milled-overlay--drawer-'.$side, 'milled-overlay--floating' => $floating]) x-on:click.self="outside($event)">
        <div
            x-ref="dialog"
            role="dialog"
            aria-modal="true"
            @if ($title) aria-labelledby="{{ $titleId }}" @endif
            @if ($description) aria-describedby="{{ $titleId }}-desc" @endif
            tabindex="-1"
            style="max-width: {{ $width }}"
            x-on:keydown="trap($event)"
            x-show="open"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="{{ $translate }}"
            x-transition:enter-end="translate-x-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="translate-x-0"
            x-transition:leave-end="{{ $translate }}"
            {{ $attributes->class(['milled-dialog', 'milled-dialog--drawer', 'milled-dialog--floating' => $floating]) }}
        >
            <div class="milled-dialog__header">
                <div class="milled-dialog__heading">
                    @if ($icon && ! $hideTitle)<span class="milled-dialog__mark"><milled:icon :name="$icon" class="size-4" /></span>@endif
                    <div>
                        @if ($title)<h2 id="{{ $titleId }}" @class(['milled-dialog__title', 'milled-sr-only' => $hideTitle])>{{ $title }}</h2>@endif
                        @if ($description)<p id="{{ $titleId }}-desc" class="milled-dialog__description">{{ $description }}</p>@endif
                    </div>
                </div>
                <milled:close-button label="{{ __('milled::milled.common.close') }}" x-on:click="hide()" />
            </div>
            <div class="milled-dialog__body milled-scroll-fade" x-data="milledScrollFade">{{ $slot }}</div>
            @isset($footer)
                <div class="milled-dialog__footer">{{ $footer }}</div>
            @endisset
        </div>
    </div>
    {!! $teleportClose !!}
</div>

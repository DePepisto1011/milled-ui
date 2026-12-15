{{--
    Milled – Drawer (Slide-over, fährt vom Rand herein)

    Sieht aus wie die Sidebar: getönter Hintergrund, Einträge als Pillen, Gruppen mit kleiner Überschrift,
    Fußbereich unten. Darin passen <milled:sidebar-group> und <milled:nav-item> genauso wie Formulare.
    Öffnen/Schließen wie beim Modal (Ereignisse "milled-modal-open"/"milled-modal-close" mit dem Namen).

    Props:
      name         eindeutiger Name
      title        Überschrift
      description  Untertitel
      icon         Icon-Name, wird als kleine Marke vor dem Titel gezeigt (optional)
      side         right | left (Standard: right)
      width        Breite als CSS-Wert (Standard: 26rem)
      hide-title   true = Titel nur für Screenreader (z. B. wenn der Inhalt selbst eine Marke/Logo zeigt)
    Slots: Standard = Inhalt, "footer" = Bereich unten (z. B. Einstellungen oder Aktionen).

    Slots:
      default  Inhalt
      footer  Bereich unten
--}}
@props(['name', 'title' => null, 'description' => null, 'icon' => null, 'side' => 'right', 'width' => '26rem', 'hideTitle' => false])

@php
    $side = $side === 'left' ? 'left' : 'right';
    $titleId = 'milled-drawer-'.$name.'-title';
    $translate = $side === 'left' ? '-translate-x-full' : 'translate-x-full';
@endphp

<div
    x-data="milledOverlay({ name: @js($name) })"
    x-on:milled-modal-open.window="onOpen($event)"
    x-on:milled-modal-close.window="onClose($event)"
    x-on:keydown.escape.window="open && hide()"
>
    <div x-show="open" x-cloak x-transition.opacity.duration.150ms class="milled-overlay milled-overlay--drawer-{{ $side }}" x-on:click.self="hide()">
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
            {{ $attributes->class('milled-dialog milled-dialog--drawer') }}
        >
            <div class="milled-dialog__header">
                <div class="milled-dialog__heading">
                    @if ($icon && ! $hideTitle)<span class="milled-dialog__mark"><milled:icon :name="$icon" class="size-4" /></span>@endif
                    <div>
                        @if ($title)<h2 id="{{ $titleId }}" @class(['milled-dialog__title', 'milled-sr-only' => $hideTitle])>{{ $title }}</h2>@endif
                        @if ($description)<p id="{{ $titleId }}-desc" class="milled-dialog__description">{{ $description }}</p>@endif
                    </div>
                </div>
                <button type="button" class="milled-btn milled-btn--ghost milled-btn--sm milled-btn--icon" aria-label="{{ __('milled::milled.common.close') }}" x-on:click="hide()">
                    <milled:icon name="x-mark" class="size-4" />
                </button>
            </div>
            <div class="milled-dialog__body">{{ $slot }}</div>
            @isset($footer)
                <div class="milled-dialog__footer">{{ $footer }}</div>
            @endisset
        </div>
    </div>
</div>

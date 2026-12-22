{{--
    Milled – Announcement Bar (Hinweisleiste ganz oben)

    Was: Schmale Leiste über der Kopfzeile, z. B. für Versand, Aktionen oder Vertrauenspunkte. Bei rotate wechselt sie
         selbstständig zwischen den Hinweisen (blendet ein und aus); sonst stehen alle Hinweise nebeneinander.
    Wie: Das Wechseln pausiert beim Überfahren und bei Tastaturfokus, hat Knöpfe für zurück, Pause/Weiter und vor und
         startet bei "Bewegung reduzieren" gar nicht erst von selbst. Der Bildschirmleser liest nur mit, wenn pausiert ist.

    Props:
      items     Liste der Hinweise: [['text' => 'Versand ab 50 €', 'icon' => 'truck', 'href' => '/versand'], …]; icon und href sind optional
      rotate    true = wechselt zwischen den Hinweisen (Standard: true, gilt erst ab zwei Hinweisen); false = alle nebeneinander
      interval  Millisekunden, bis der nächste Hinweis erscheint (Standard: 5000)
      variant   ink | primary | subtle (Standard: ink = Textfarbe als Fläche)
      label     Zugänglicher Name der Leiste (Standard: Hinweise)
--}}
@props(['items' => [], 'rotate' => true, 'interval' => 5000, 'variant' => 'ink', 'label' => null])

@php
    $items = array_values((array) $items);
    $count = count($items);
    $variant = in_array($variant, ['ink', 'primary', 'subtle'], true) ? $variant : 'ink';
    $rotating = $rotate && $count > 1;
    $interval = max(1500, (int) $interval);
    $label ??= __('milled::milled.announcement.label');
@endphp

@if ($count > 0)
    <div
        role="region"
        aria-label="{{ $label }}"
        {{ $attributes->class(['milled-announcement', "milled-announcement--{$variant}", 'milled-announcement--rotating' => $rotating]) }}
        @if ($rotating)
            x-data="{
                i: 0,
                n: {{ $count }},
                hover: false,
                paused: false,
                timer: null,
                go(step) { this.i = (this.i + step + this.n) % this.n },
                init() {
                    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) { this.paused = true; return }
                    this.timer = setInterval(() => { if (! this.paused && ! this.hover) { this.go(1) } }, {{ $interval }})
                },
                destroy() { clearInterval(this.timer) },
            }"
            x-on:mouseenter="hover = true"
            x-on:mouseleave="hover = false"
            x-on:focusin="hover = true"
            x-on:focusout="hover = false"
        @endif
    >
        @if ($rotating)
            <span class="milled-announcement__spacer" aria-hidden="true"></span>
            <div class="milled-announcement__viewport" x-bind:aria-live="paused ? 'polite' : 'off'" aria-live="off">
                @foreach ($items as $nummer => $item)
                    <div
                        class="milled-announcement__item"
                        @if ($nummer > 0) x-cloak @endif
                        x-show="i === {{ $nummer }}"
                        x-transition:enter="milled-announcement__enter"
                        x-transition:enter-start="milled-announcement__enter-start"
                    >
                        @if (! empty($item['href']))
                            <a href="{{ $item['href'] }}" class="milled-announcement__link">
                                @if (! empty($item['icon']))<milled:icon :name="$item['icon']" class="milled-announcement__icon" />@endif
                                {{ $item['text'] }}
                            </a>
                        @else
                            <span class="milled-announcement__text">
                                @if (! empty($item['icon']))<milled:icon :name="$item['icon']" class="milled-announcement__icon" />@endif
                                {{ $item['text'] }}
                            </span>
                        @endif
                    </div>
                @endforeach
            </div>
            <div class="milled-announcement__controls">
                <button type="button" class="milled-announcement__btn" aria-label="{{ __('milled::milled.announcement.previous') }}" x-on:click="go(-1)"><milled:icon name="chevron-left" class="milled-announcement__icon" /></button>
                <button type="button" class="milled-announcement__btn" x-bind:aria-label="paused ? @js(__('milled::milled.announcement.resume')) : @js(__('milled::milled.announcement.pause'))" aria-label="{{ __('milled::milled.announcement.pause') }}" x-on:click="paused = ! paused">
                    <milled:icon name="pause" class="milled-announcement__icon" x-show="! paused" />
                    <milled:icon name="play" class="milled-announcement__icon" x-show="paused" x-cloak />
                </button>
                <button type="button" class="milled-announcement__btn" aria-label="{{ __('milled::milled.announcement.next') }}" x-on:click="go(1)"><milled:icon name="chevron-right" class="milled-announcement__icon" /></button>
            </div>
        @else
            <ul class="milled-announcement__list">
                @foreach ($items as $item)
                    <li class="milled-announcement__item">
                        @if (! empty($item['href']))
                            <a href="{{ $item['href'] }}" class="milled-announcement__link">
                                @if (! empty($item['icon']))<milled:icon :name="$item['icon']" class="milled-announcement__icon" />@endif
                                {{ $item['text'] }}
                            </a>
                        @else
                            <span class="milled-announcement__text">
                                @if (! empty($item['icon']))<milled:icon :name="$item['icon']" class="milled-announcement__icon" />@endif
                                {{ $item['text'] }}
                            </span>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
@endif

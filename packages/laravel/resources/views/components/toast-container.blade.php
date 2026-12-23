{{--
    Milled - Toast-Container (einmal im Layout einbauen, z. B. vor </body>)

    Meldung auslösen (JavaScript):  window.milledToast({ title: 'Gespeichert', message: '…', tone: 'success' })
    oder in Alpine:                 $dispatch('milled-toast', { title: 'Hallo' })
    Töne (tone): neutral | info | accent | success | warning | danger (variant gilt als alter Name weiter). Standard: 5 s sichtbar, danger bleibt stehen; mit timeout: 0 bleibt jede Meldung stehen.
    Maus darüber oder Fokus darin hält die Zeit an (WCAG 2.2.1). Angesagt wird jede Meldung genau einmal über zwei feste
    Live-Regionen des Containers (danger und warning sofort, alle anderen höflich).
    Aus Livewire:                   $this->dispatch('milled-toast', title: 'Gespeichert', tone: 'success');
    Aus PHP (Livewire-Aktion, Controller, vor einer Weiterleitung):
                                    \Milled\Milled::toast('Deine Änderungen wurden übernommen.', title: 'Gespeichert', tone: 'success');
                                    In einer Livewire-Aktion erscheint sie sofort, sonst beim nächsten Rendern dieses Containers (einmal).

    Props:
      position  bottom-right | bottom-left | top-right | top-left (Standard: bottom-right)
--}}
@props(['position' => 'bottom-right'])

@php
    $position = in_array($position, ['bottom-right', 'bottom-left', 'top-right', 'top-left'], true) ? $position : 'bottom-right';
    // Vom Server vorgemerkte Meldungen (Milled::toast() außerhalb von Livewire), werden hier einmal abgeholt
    // tone; alte Einträge mit variant (frühere Version) werden umgeschrieben
    $queued = array_map(fn (array $toast) => ['tone' => \Milled\Milled::messageTone(payload: $toast)] + array_diff_key($toast, ['variant' => true]), \Milled\Milled::pullToasts());
@endphp

{{-- data-milled-keep-active: ein offenes Modal setzt die Seite inert, die Meldungen und ihre Ansagen bleiben trotzdem erreichbar --}}
<div
    x-data
    @if ($queued !== []) x-init="@js($queued).forEach((toast) => $store.milledToast.push(toast))" @endif
    x-on:milled-toast.window="$store.milledToast.push($event.detail ?? {})"
    class="milled-toasts milled-toasts--{{ $position }}"
    data-milled-keep-active
    {{ $attributes }}
>
    <p class="milled-sr-only" role="status" aria-live="polite" aria-atomic="true" x-text="$store.milledToast.announcement.polite"></p>
    <p class="milled-sr-only" role="alert" aria-live="assertive" aria-atomic="true" x-text="$store.milledToast.announcement.assertive"></p>
    <template x-for="toast in $store.milledToast.items" x-bind:key="toast.id">
        <div
            class="milled-alert milled-alert--floating milled-toast"
            x-bind:class="'milled-alert--tone-' + toast.tone"
            x-on:mouseenter="$store.milledToast.pause(toast.id, 'hover')"
            x-on:mouseleave="$store.milledToast.resume(toast.id, 'hover')"
            x-on:focusin="$store.milledToast.pause(toast.id, 'focus')"
            x-on:focusout="$el.contains($event.relatedTarget) || $store.milledToast.resume(toast.id, 'focus')"
            x-transition:enter="milled-toast--enter"
            x-transition:enter-start="milled-toast--out"
            x-transition:enter-end="milled-toast--in"
            x-transition:leave="milled-toast--leave"
            x-transition:leave-start="milled-toast--in"
            x-transition:leave-end="milled-toast--gone"
        >
            <span class="milled-alert__icon" aria-hidden="true">
                <milled:icon name="information-circle" x-show="! ['success', 'warning', 'danger'].includes(toast.tone)" />
                <milled:icon name="check-circle" x-show="toast.tone === 'success'" x-cloak />
                <milled:icon name="exclamation-triangle" x-show="toast.tone === 'warning'" x-cloak />
                <milled:icon name="x-circle" x-show="toast.tone === 'danger'" x-cloak />
            </span>
            <div class="milled-alert__body">
                <p class="milled-alert__title" x-show="toast.title" x-text="toast.title"></p>
                <p class="milled-alert__text" x-show="toast.message" x-text="toast.message"></p>
            </div>
            <milled:close-button label="{{ __('milled::milled.common.dismiss_toast') }}" x-on:click="$store.milledToast.dismiss(toast.id)" />
        </div>
    </template>
</div>

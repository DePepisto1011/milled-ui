{{--
    Milled – Toast-Container (einmal im Layout einbauen, z. B. vor </body>)

    Meldung auslösen (JavaScript):  window.milledToast({ title: 'Gespeichert', message: '…', variant: 'success' })
    oder in Alpine:                 $dispatch('milled-toast', { title: 'Hallo' })
    Varianten: info | success | warning | danger. Mit timeout: 0 bleibt die Meldung stehen.
    Aus Livewire:                   $this->dispatch('milled-toast', title: 'Gespeichert', variant: 'success');
    Aus PHP (Livewire-Aktion, Controller, vor einer Weiterleitung):
                                    \Milled\Milled::toast('Deine Änderungen wurden übernommen.', title: 'Gespeichert', variant: 'success');
                                    In einer Livewire-Aktion erscheint sie sofort, sonst beim nächsten Rendern dieses Containers (einmal).

    Props:
      position  bottom-right | bottom-left | top-right | top-left (Standard: bottom-right)
--}}
@props(['position' => 'bottom-right'])

@php
    $position = in_array($position, ['bottom-right', 'bottom-left', 'top-right', 'top-left'], true) ? $position : 'bottom-right';
    // Vom Server vorgemerkte Meldungen (Milled::toast() außerhalb von Livewire), werden hier einmal abgeholt
    $queued = \Milled\Milled::pullToasts();
@endphp

<div
    x-data
    @if ($queued !== []) x-init="@js($queued).forEach((toast) => $store.milledToast.push(toast))" @endif
    x-on:milled-toast.window="$store.milledToast.push($event.detail ?? {})"
    class="milled-toasts milled-toasts--{{ $position }}"
    aria-live="polite"
    aria-atomic="false"
    {{ $attributes }}
>
    <template x-for="toast in $store.milledToast.items" x-bind:key="toast.id">
        <div
            class="milled-toast"
            x-bind:class="'milled-toast--' + toast.variant"
            role="status"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 translate-y-2"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
        >
            <div class="flex-1">
                <p class="font-semibold" x-show="toast.title" x-text="toast.title"></p>
                <p class="text-milled-muted" x-show="toast.message" x-text="toast.message"></p>
            </div>
            <button type="button" class="milled-btn milled-btn--ghost milled-btn--sm milled-btn--icon" aria-label="{{ __('milled::milled.common.dismiss_toast') }}" x-on:click="$store.milledToast.dismiss(toast.id)">
                <milled:icon name="x-mark" class="size-4" />
            </button>
        </div>
    </template>
</div>

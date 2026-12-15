{{--
    Milled – Chat Message Actions (Aktionen unter einer Nachricht)

    Was: Eine Reihe kleiner Symbol-Knöpfe: kopieren, neu generieren, hilfreich, nicht hilfreich, teilen.
    Warum: Kopieren erledigt Milled selbst (Text der Nachricht, dann kurz „Kopiert“). Alle anderen Knöpfe lösen das Ereignis
           milled-chat-action mit { action: 'retry' } aus: Livewire oder Alpine hören darauf, z. B.
           x-on:milled-chat-action.window="$event.detail.action === 'retry' && $wire.regenerate()".
           Hilfreich und nicht hilfreich sind Schalter (aria-pressed) und schließen sich gegenseitig aus.

    Props:
      actions  Liste der Knöpfe in dieser Reihenfolge (Standard: ['copy', 'retry', 'like', 'dislike']); möglich: copy, retry, like, dislike, share
      label    Zugänglicher Name der Gruppe (Standard: „Aktionen zur Nachricht“)
    Slots:
      default  eigene Knöpfe nach den eingebauten, z. B. <milled:button :icon="true" variant="ghost" size="xs" label="…">
--}}
@props(['actions' => ['copy', 'retry', 'like', 'dislike'], 'label' => null])

@php
    $buttons = [
        'copy' => ['icon' => 'clipboard-document', 'text' => __('milled::milled.ai.copy')],
        'retry' => ['icon' => 'arrow-path', 'text' => __('milled::milled.ai.retry')],
        'like' => ['icon' => 'hand-thumb-up', 'text' => __('milled::milled.ai.like')],
        'dislike' => ['icon' => 'hand-thumb-down', 'text' => __('milled::milled.ai.dislike')],
        'share' => ['icon' => 'share', 'text' => __('milled::milled.ai.share')],
    ];
@endphp

<div {{ $attributes->class('milled-chat-actions') }} role="group" aria-label="{{ $label ?? __('milled::milled.ai.actions') }}" x-data="{ copied: false, vote: null }">
    @foreach ($actions as $action)
        @continue(! isset($buttons[$action]))
        @php $button = $buttons[$action]; @endphp
        <milled:tooltip :text="$button['text']" placement="bottom">
            @if ($action === 'copy')
                <button
                    type="button"
                    class="milled-btn milled-btn--ghost milled-btn--xs milled-btn--icon"
                    aria-label="{{ $button['text'] }}"
                    x-on:click="navigator.clipboard?.writeText($el.closest('.milled-chat-message')?.querySelector('.milled-chat-message__content')?.innerText ?? ''); copied = true; setTimeout(() => copied = false, 1600); $dispatch('milled-chat-action', { action: 'copy' })"
                >
                    <milled:icon name="clipboard-document" class="size-4" x-show="!copied" />
                    <milled:icon name="check" class="size-4" x-show="copied" x-cloak />
                    <span class="milled-sr-only" role="status" x-text="copied ? @js(__('milled::milled.ai.copied')) : ''"></span>
                </button>
            @elseif (in_array($action, ['like', 'dislike'], true))
                <button
                    type="button"
                    class="milled-btn milled-btn--ghost milled-btn--xs milled-btn--icon"
                    aria-label="{{ $button['text'] }}"
                    aria-pressed="false"
                    x-bind:aria-pressed="vote === '{{ $action }}' ? 'true' : 'false'"
                    x-on:click="vote = vote === '{{ $action }}' ? null : '{{ $action }}'; $dispatch('milled-chat-action', { action: '{{ $action }}', active: vote === '{{ $action }}' })"
                >
                    <milled:icon :name="$button['icon']" class="size-4" />
                </button>
            @else
                <button
                    type="button"
                    class="milled-btn milled-btn--ghost milled-btn--xs milled-btn--icon"
                    aria-label="{{ $button['text'] }}"
                    x-on:click="$dispatch('milled-chat-action', { action: '{{ $action }}' })"
                >
                    <milled:icon :name="$button['icon']" class="size-4" />
                </button>
            @endif
        </milled:tooltip>
    @endforeach
    {{ $slot }}
</div>

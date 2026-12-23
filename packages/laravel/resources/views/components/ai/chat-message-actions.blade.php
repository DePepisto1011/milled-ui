{{--
    Milled – Chat Message Actions (Aktionen unter einer Nachricht)

    Was: Eine Reihe kleiner Symbol-Knöpfe: kopieren, neu generieren, hilfreich, nicht hilfreich, teilen.
    Warum: Kopieren erledigt Milled selbst (Text der Nachricht, dann kurz „Kopiert“, bei einem Fehler „Kopieren fehlgeschlagen“; die
           Meldung steht in einer eigenen Statusregion neben den Knöpfen). Alle anderen Knöpfe lösen das Ereignis milled-chat-action
           mit { action: 'retry' } aus: Livewire oder Alpine hören darauf, z. B.
           x-on:milled-chat-action.window="$event.detail.action === 'retry' && $wire.regenerate()".
           Hilfreich und nicht hilfreich sind Schalter (aria-pressed) und schließen sich gegenseitig aus; vote belegt sie vor.

    Props:
      actions  Liste der Knöpfe in dieser Reihenfolge (Standard: ['copy', 'retry', 'like', 'dislike']); möglich: copy, retry, like, dislike, share
      vote     like | dislike: schon abgegebene Bewertung, z. B. aus der Datenbank (Standard: keine)
      label    Zugänglicher Name der Gruppe (Standard: „Aktionen zur Nachricht“)
    Slots:
      default  eigene Knöpfe nach den eingebauten, z. B. <milled:button :icon="true" variant="ghost" size="xs" label="…">
--}}
@props(['actions' => ['copy', 'retry', 'like', 'dislike'], 'vote' => null, 'label' => null])

@php
    $buttons = [
        'copy' => ['icon' => 'clipboard-document', 'text' => __('milled::milled.ai.copy')],
        'retry' => ['icon' => 'arrow-path', 'text' => __('milled::milled.ai.retry')],
        'like' => ['icon' => 'hand-thumb-up', 'text' => __('milled::milled.ai.like')],
        'dislike' => ['icon' => 'hand-thumb-down', 'text' => __('milled::milled.ai.dislike')],
        'share' => ['icon' => 'share', 'text' => __('milled::milled.ai.share')],
    ];
    $vote = in_array($vote, ['like', 'dislike'], true) ? $vote : null;
    $hasCopy = in_array('copy', (array) $actions, true);
@endphp

<div {{ $attributes->class('milled-chat-actions') }} role="group" aria-label="{{ $label ?? __('milled::milled.ai.actions') }}" x-data="{ copied: null, vote: @js($vote), timer: null, copy(button) { const text = button.closest('.milled-chat-message')?.querySelector('.milled-chat-message__content')?.innerText ?? ''; const done = (ok) => { this.copied = ok; clearTimeout(this.timer); this.timer = setTimeout(() => this.copied = null, 1600); }; if (! navigator.clipboard?.writeText) { done(false); return; } navigator.clipboard.writeText(text).then(() => { done(true); this.$dispatch('milled-chat-action', { action: 'copy' }); }, () => done(false)); }, destroy() { clearTimeout(this.timer); } }">
    @foreach ($actions as $action)
        @continue(! isset($buttons[$action]))
        @php $button = $buttons[$action]; @endphp
        {{-- Der Knopf trägt denselben Text schon als aria-label: die Blase ist nur sichtbar, keine zweite Ansage (Befund C6-22) --}}
        <milled:tooltip :text="$button['text']" placement="bottom" :describe="false">
            @if ($action === 'copy')
                <button
                    type="button"
                    class="milled-btn milled-btn--ghost milled-btn--xs milled-btn--icon"
                    aria-label="{{ $button['text'] }}"
                    x-on:click="copy($el)"
                >
                    <milled:icon name="clipboard-document" x-show="copied !== true" />
                    <milled:icon name="check" x-show="copied === true" x-cloak />
                </button>
            @elseif (in_array($action, ['like', 'dislike'], true))
                <button
                    type="button"
                    class="milled-btn milled-btn--ghost milled-btn--xs milled-btn--icon"
                    aria-label="{{ $button['text'] }}"
                    aria-pressed="{{ $vote === $action ? 'true' : 'false' }}"
                    x-bind:aria-pressed="vote === '{{ $action }}' ? 'true' : 'false'"
                    x-on:click="vote = vote === '{{ $action }}' ? null : '{{ $action }}'; $dispatch('milled-chat-action', { action: '{{ $action }}', active: vote === '{{ $action }}' })"
                >
                    <milled:icon :name="$button['icon']" />
                </button>
            @else
                <button
                    type="button"
                    class="milled-btn milled-btn--ghost milled-btn--xs milled-btn--icon"
                    aria-label="{{ $button['text'] }}"
                    x-on:click="$dispatch('milled-chat-action', { action: '{{ $action }}' })"
                >
                    <milled:icon :name="$button['icon']" />
                </button>
            @endif
        </milled:tooltip>
    @endforeach
    {{ $slot }}
    @if ($hasCopy)
        <span class="milled-sr-only" role="status" x-text="copied === true ? @js(__('milled::milled.ai.copied')) : (copied === false ? @js(__('milled::milled.ai.copy_failed')) : '')"></span>
    @endif
</div>

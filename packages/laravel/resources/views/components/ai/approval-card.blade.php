{{--
    Milled – Approval Card (Rückfragen und Freigaben eines Agenten, eine nach der anderen)

    Was: Eine Karte, auf der der Assistent vor einer Aktion Fragen stellt: je Frage Optionen (eine oder mehrere) und optional ein
         eigener Text. Unten stehen „Überspringen“ und „Weiter“ (bei der letzten Frage „Fertig“) und, ab zwei Fragen, der Fortschritt.
         Eine Frage ohne Optionen ist eine einfache Freigabe: Titel und Beschreibung; mit continue-label="Genehmigen" und skip-label="Ablehnen"
         passen die Knöpfe dazu (Weiter beantwortet mit leerer Auswahl, Überspringen lehnt ab).
    Warum: Nach der letzten Frage meldet das Ereignis milled-approval { answers: { id: { selected: [...], custom: '…'|null } }, skipped: [ids] };
           der Schließen-Knopf meldet milled-approval-dismiss. Livewire oder Alpine hören darauf, z. B.
           x-on:milled-approval="$wire.answer($event.detail)". Eine Frage mit 'skippable' => false blendet Überspringen aus. Weiter ist erst möglich, wenn die Frage beantwortet ist (eine Freigabe ohne
           Optionen immer); Überspringen lässt sie unbeantwortet. Bei der letzten Frage nennt die Fußzeile, wie viele andere unbeantwortet
           blieben. Tastatur: 1 bis 9 wählt eine Option, Enter (auf einer Option oder im Textfeld) und Strg/Cmd+Enter sind "Weiter";
           nach dem Weiterblättern springt der Fokus zur nächsten Frage. Die Karte nimmt sich selbst nie den Fokus.

    Props:
      questions       Liste der Fragen: [['id' => 'db', 'title' => 'Welche Datenbank?', 'description' => '…', 'multiple' => false, 'custom' => true,
                 'options' => [['value' => 'mysql', 'label' => 'MySQL', 'description' => '…'], …]], …]
      dismissible     true = Schließen-Knopf oben rechts
      continue-label  Text des Weiter-Knopfs (Standard: „Weiter“, bei der letzten Frage „Fertig“)
      skip-label      Text des Überspringen-Knopfs (Standard: „Überspringen“)
      label           Zugänglicher Name der Karte (Standard: „Rückfrage des Assistenten“)
--}}
@props(['questions' => [], 'dismissible' => false, 'continueLabel' => null, 'skipLabel' => null, 'label' => null])

@php
    $questions = collect($questions)->values()->map(fn ($q, $i) => [
        'id' => (string) ($q['id'] ?? 'q'.($i + 1)),
        'title' => (string) ($q['title'] ?? ''),
        'description' => $q['description'] ?? null,
        'multiple' => (bool) ($q['multiple'] ?? false),
        'custom' => (bool) ($q['custom'] ?? false),
        'skippable' => (bool) ($q['skippable'] ?? true),
        'options' => array_values($q['options'] ?? []),
    ])->all();
    $total = count($questions);
    $uid = 'milled-approval-'.substr(md5(uniqid('', true)), 0, 8);
@endphp

@if ($total > 0)
    <section {{ $attributes->class('milled-approval') }} aria-label="{{ $label ?? __('milled::milled.ai.approval_label') }}" x-data="milledApproval(@js(array_map(fn ($q) => ['id' => $q['id'], 'multiple' => $q['multiple'], 'skippable' => $q['skippable'], 'choices' => count($q['options']) > 0 || $q['custom'], 'options' => array_map(fn ($o, $n) => (string) ($o['value'] ?? $n), $q['options'], array_keys($q['options']))], $questions)))" x-show="!dismissed" x-on:keydown="onKey($event)">
        <div x-show="!done" class="grid gap-3.5">
            @foreach ($questions as $i => $q)
                <div class="grid gap-3.5" data-question="{{ $i }}" x-show="index === {{ $i }}" @if ($i > 0) style="display: none" @endif>
                    <header class="milled-approval__header">
                        <div>
                            <h3 class="milled-approval__title">{{ $q['title'] }}</h3>
                            @if ($q['description'])<p class="milled-approval__description">{{ $q['description'] }}</p>@endif
                        </div>
                        @if ($dismissible && $i === 0)
                            <button type="button" class="milled-btn milled-btn--ghost milled-btn--xs milled-btn--icon" aria-label="{{ __('milled::milled.common.close') }}" x-on:click="dismiss()">
                                <milled:icon name="x-mark" class="size-4" />
                            </button>
                        @endif
                    </header>

                    @if (count($q['options']) > 0)
                        <fieldset class="milled-approval__options">
                            <legend class="milled-sr-only">{{ $q['title'] }}</legend>
                            @foreach ($q['options'] as $o => $option)
                                <label class="milled-approval__option">
                                    <input
                                        type="{{ $q['multiple'] ? 'checkbox' : 'radio' }}"
                                        name="{{ $uid }}-{{ $q['id'] }}"
                                        value="{{ $option['value'] ?? $o }}"
                                        x-model="answers['{{ $q['id'] }}']"
                                    >
                                    <span class="milled-approval__option-label">
                                        <span>{{ $option['label'] ?? $option['value'] ?? '' }}</span>
                                        @if (! empty($option['description']))<small>{{ $option['description'] }}</small>@endif
                                    </span>
                                </label>
                            @endforeach
                        </fieldset>
                    @endif

                    @if ($q['custom'])
                        <milled:input :id="$uid.'-custom-'.$i" :aria-label="__('milled::milled.ai.approval_custom')" :placeholder="__('milled::milled.ai.approval_custom').' …'" x-model="custom['{{ $q['id'] }}']" autocomplete="off" />
                    @endif
                </div>
            @endforeach

            <footer class="milled-approval__footer">
                @if ($total > 1)
                    <div class="milled-approval__steps" aria-live="polite">
                        <span class="milled-approval__dots" aria-hidden="true">
                            @for ($i = 0; $i < $total; $i++)<span class="milled-approval__dot" x-bind:data-active="index === {{ $i }}"></span>@endfor
                        </span>
                        <span x-text="@js(__('milled::milled.ai.approval_step', ['current' => ':c', 'total' => $total])).replace(':c', index + 1)">{{ __('milled::milled.ai.approval_step', ['current' => 1, 'total' => $total]) }}</span>
                    </div>
                @endif
                <div class="milled-approval__actions">
                    <span class="milled-approval__skipped" x-show="last && skippedCount > 0" x-cloak style="display: none" x-text="@js(__('milled::milled.ai.approval_skipped')).replace(':count', skippedCount)"></span>
                    <milled:button variant="ghost" size="sm" x-show="skippable" x-on:click="advance(true)">{{ $skipLabel ?? __('milled::milled.ai.approval_skip') }}</milled:button>
                    <milled:button size="sm" x-bind:disabled="!canContinue" x-on:click="advance(false)">
                        <span x-text="last ? @js($continueLabel ?? __('milled::milled.ai.approval_finish')) : @js($continueLabel ?? __('milled::milled.ai.approval_continue'))">{{ $continueLabel ?? ($total > 1 ? __('milled::milled.ai.approval_continue') : __('milled::milled.ai.approval_finish')) }}</span>
                    </milled:button>
                </div>
            </footer>
        </div>
        <div x-show="done" x-cloak style="display: none" class="milled-approval__done" role="status">
            <milled:icon name="check-circle" variant="mini" class="size-5" />
            <span>{{ __('milled::milled.ai.approval_done') }}</span>
        </div>
    </section>
@endif

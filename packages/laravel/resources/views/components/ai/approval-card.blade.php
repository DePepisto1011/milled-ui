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
           nach dem Weiterblättern springt der Fokus zur nächsten Frage, nach "Fertig" auf die Bestätigung, nach dem Schließen dorthin,
           woher er kam. Der Fortschritt ("2 von 3") wird mit der Frage vorgelesen. Die Karte nimmt sich nie von selbst den Fokus.

    Props:
      questions       Liste der Fragen: [['id' => 'db', 'title' => 'Welche Datenbank?', 'description' => '…', 'multiple' => false, 'custom' => true,
                 'options' => [['value' => 'mysql', 'label' => 'MySQL', 'description' => '…'], …]], …]
      dismissible     true = Schließen-Knopf oben rechts (bei jeder Frage)
      continue-label  Text des Weiter-Knopfs (Standard: „Weiter“, bei der letzten Frage „Fertig“)
      skip-label      Text des Überspringen-Knopfs (Standard: „Überspringen“)
      label           Zugänglicher Name der Karte (Standard: „Rückfrage des Assistenten“)
      level           Überschriften-Ebene der Fragetitel, 1 bis 6 (Standard: 3)
--}}
@props(['questions' => [], 'dismissible' => false, 'continueLabel' => null, 'skipLabel' => null, 'label' => null, 'level' => 3])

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
    $dismissible = \Milled\Props::bool($dismissible);
    $heading = 'h'.max(1, min(6, (int) $level));
    $uid = \Milled\Milled::id('approval', $attributes);
@endphp

@if ($total > 0)
    <section {{ $attributes->class(['milled-approval', 'milled-approval--dismissible' => $dismissible]) }} aria-label="{{ $label ?? __('milled::milled.ai.approval_label') }}" x-data="milledApproval(@js(array_map(fn ($q) => ['id' => $q['id'], 'multiple' => $q['multiple'], 'skippable' => $q['skippable'], 'choices' => count($q['options']) > 0 || $q['custom'], 'options' => array_map(fn ($o, $n) => (string) ($o['value'] ?? $n), $q['options'], array_keys($q['options']))], $questions)))" x-show="!dismissed" x-on:keydown="onKey($event)" x-on:focusin="onFocusIn($event)">
        @if ($dismissible)
            <button type="button" class="milled-btn milled-btn--ghost milled-btn--xs milled-btn--icon milled-approval__close" aria-label="{{ __('milled::milled.common.close') }}" x-on:click="dismiss()">
                <milled:icon name="x-mark" />
            </button>
        @endif
        <div class="milled-approval__body" x-show="!done">
            @foreach ($questions as $i => $q)
                <div class="milled-approval__question" data-question="{{ $i }}" x-bind:hidden="index !== {{ $i }}" @if ($i > 0) hidden @endif>
                    <header class="milled-approval__header">
                        <{{ $heading }} class="milled-approval__title" id="{{ $uid }}-title-{{ $i }}">{{ $q['title'] }}</{{ $heading }}>
                        @if ($q['description'])<p class="milled-approval__description">{{ $q['description'] }}</p>@endif
                    </header>

                    @if (count($q['options']) > 0)
                        <fieldset class="milled-approval__options" @if ($total > 1) aria-describedby="{{ $uid }}-step" @endif>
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
                    <div class="milled-approval__steps">
                        <span class="milled-approval__dots" aria-hidden="true">
                            @for ($i = 0; $i < $total; $i++)<span class="milled-approval__dot" data-active="{{ $i === 0 ? 'true' : 'false' }}" x-bind:data-active="index === {{ $i }} ? 'true' : 'false'"></span>@endfor
                        </span>
                        <span id="{{ $uid }}-step" x-text="@js(__('milled::milled.ai.approval_step', ['current' => ':c', 'total' => $total])).replace(':c', index + 1)">{{ __('milled::milled.ai.approval_step', ['current' => 1, 'total' => $total]) }}</span>
                    </div>
                @endif
                <div class="milled-approval__actions">
                    <span class="milled-approval__skipped" x-cloak x-show="last && skippedCount > 0" x-text="@js(__('milled::milled.ai.approval_skipped')).replace(':count', skippedCount)"></span>
                    <milled:button variant="ghost" size="sm" x-show="skippable" x-on:click="advance(true)">{{ $skipLabel ?? __('milled::milled.ai.approval_skip') }}</milled:button>
                    <milled:button size="sm" x-bind:disabled="!canContinue" x-on:click="advance(false)">
                        <span x-text="last ? @js($continueLabel ?? __('milled::milled.ai.approval_finish')) : @js($continueLabel ?? __('milled::milled.ai.approval_continue'))">{{ $continueLabel ?? ($total > 1 ? __('milled::milled.ai.approval_continue') : __('milled::milled.ai.approval_finish')) }}</span>
                    </milled:button>
                </div>
            </footer>
        </div>
        <div class="milled-approval__done" x-ref="done" tabindex="-1" x-cloak x-show="done">
            <milled:icon name="check-circle" variant="mini" />
            <span>{{ __('milled::milled.ai.approval_done') }}</span>
        </div>
    </section>
@endif

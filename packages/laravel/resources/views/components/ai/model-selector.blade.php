{{--
    Milled – Model Selector (Modellwähler für KI-Eingabefelder)

    Was: Ein kleiner Knopf zeigt das gewählte Modell und seinen Aufwand; er öffnet eine Liste der Modelle, nach Anbieter gruppiert und
         durchsuchbar. Darunter stellt ein Regler den Aufwand des Modells ein („Schneller“ bis „Schlauer“).
    Warum: Wechselt man das Modell, gilt dessen Standard-Aufwand; kehrt man zurück, kommt die frühere Wahl wieder. Modelle mit weniger als
           zwei Stufen zeigen keinen Regler. Die Wahl steht in zwei versteckten Feldern (für Formulare), wire:model gehört dem Modell-Feld.
           Das Ereignis milled-model-change { model, effort } meldet jede Änderung. Gedacht für den Slot actions von <milled:prompt-input>.

    Props:
      models     Liste der Modelle: [['id' => 'aurora-pro', 'name' => 'Aurora Pro', 'provider' => 'Aurora', 'description' => 'Für schwierige Aufgaben',
                 'badge' => '€€€', 'efforts' => ['Niedrig', 'Mittel', 'Hoch'], 'defaultEffort' => 'Mittel'], …]
                 Mit 'disabled' => true ist ein Modell sichtbar, aber nicht wählbar; die Pfeiltasten überspringen es.
                 Ohne Modelle bleibt die Komponente leer; mit wire:model stehen dann nur die versteckten Felder da.
      value      id des gewählten Modells (Standard: das erste)
      effort     gewählte Stufe des Modells (Standard: defaultEffort)
      name       Name der versteckten Felder: name (Modell) und name_effort (Aufwand) (Standard: model)
      search     false = ohne Suchfeld (Standard: true)
      placement  top | bottom: wohin die Liste aufklappt; top passt unter ein Eingabefeld (Standard: top)
      align      start | end: an welcher Kante die Liste ausgerichtet ist (Standard: start)
      label      Zugänglicher Name des Knopfs (Standard: „Modell“)
--}}
@props(['models' => [], 'value' => null, 'effort' => null, 'name' => 'model', 'search' => true, 'placement' => 'top', 'align' => 'start', 'label' => null])

@php
    $models = collect($models)->values()->map(fn ($m) => [
        'id' => (string) ($m['id'] ?? $m['name'] ?? ''),
        'name' => (string) ($m['name'] ?? $m['id'] ?? ''),
        'provider' => (string) ($m['provider'] ?? ''),
        'description' => $m['description'] ?? null,
        'badge' => $m['badge'] ?? null,
        'disabled' => (bool) ($m['disabled'] ?? false),
        'efforts' => array_values($m['efforts'] ?? []),
        'defaultEffort' => $m['defaultEffort'] ?? null,
    ])->all();
    $selectedId = (string) ($value ?? ($models[0]['id'] ?? ''));
    $selected = collect($models)->firstWhere('id', $selectedId) ?? ($models[0] ?? null);
    $selectedEffort = $effort ?? ($selected['defaultEffort'] ?? null);
    $groups = collect($models)->groupBy('provider');
    // Ein eigenes id-Attribut gehört der Wurzel; die Liste bekommt eine davon abgeleitete, stabile ID
    $uid = \Milled\Milled::id('model', $attributes).'-list';
    // Mit wire:model bleibt das Feld auch ohne Modelle im HTML, sonst ginge die Bindung verloren
    $hasBinding = $attributes->whereStartsWith('wire:model')->getAttributes() !== [];
    $js = array_map(fn ($m) => collect($m)->only(['id', 'name', 'provider', 'efforts', 'defaultEffort', 'disabled'])->all(), $models);
@endphp

@if (count($models) > 0 || $hasBinding)
    <div {{ $attributes->whereDoesntStartWith('wire:model')->class('milled-model') }} x-data="milledModelSelector(@js(['models' => $js, 'value' => $selectedId, 'effort' => $selectedEffort]))" x-on:keydown.escape.window="open && close(true)" x-on:click.outside="open && close()">
        <input type="hidden" name="{{ $name }}" value="{{ $selectedId }}" x-ref="modelInput" x-bind:value="selected" {{ $attributes->whereStartsWith('wire:model') }}>
        <input type="hidden" name="{{ $name }}_effort" value="{{ $selectedEffort }}" x-ref="effortInput" x-bind:value="effortName">
        @if (count($models) > 0)

        <button type="button" x-ref="trigger" class="milled-model__trigger" aria-haspopup="listbox" aria-expanded="false" x-bind:aria-expanded="open ? 'true' : 'false'" aria-controls="{{ $uid }}" aria-label="{{ $label ?? __('milled::milled.ai.model_label') }}" x-on:click="toggle()">
            <milled:icon name="cpu-chip" class="size-4 shrink-0" />
            <span class="milled-model__trigger-text" x-text="current?.name">{{ $selected['name'] ?? '' }}</span>
            <span class="milled-model__effort-tag" x-show="effortName" x-text="effortName">{{ count($selected['efforts'] ?? []) > 1 ? $selectedEffort : '' }}</span>
            <milled:icon name="chevron-up-down" class="size-4 shrink-0" />
        </button>

        <div id="{{ $uid }}" class="milled-panel milled-model__panel milled-model__panel--{{ $placement === 'bottom' ? 'bottom' : 'top' }} {{ $align === 'end' ? 'milled-model__panel--end' : '' }}" x-show="open" x-cloak style="display: none" x-transition.opacity.duration.100ms x-on:keydown.arrow-down.prevent="move(1)" x-on:keydown.arrow-up.prevent="move(-1)">
            @if ($search)
                <div class="milled-model__search">
                    <milled:input type="search" size="sm" x-ref="search" x-model="query" :placeholder="__('milled::milled.ai.model_search')" :aria-label="__('milled::milled.ai.model_search')" autocomplete="off" x-on:keydown.enter.prevent="pickFirst()" />
                </div>
            @endif

            <div x-ref="list" class="milled-model__list milled-scrollbar" role="listbox" aria-label="{{ $label ?? __('milled::milled.ai.model_label') }}">
                @foreach ($groups as $provider => $items)
                    <div x-show="groupHasMatches(@js($provider))">
                        @if ($provider !== '')<div class="milled-model__group-title">{{ $provider }}</div>@endif
                        @foreach ($items as $model)
                            <button type="button" role="option" class="milled-model__option" tabindex="-1" data-id="{{ $model['id'] }}" @disabled($model['disabled']) @if ($model['disabled']) aria-disabled="true" @endif aria-selected="{{ $model['id'] === $selectedId ? 'true' : 'false' }}" x-bind:aria-selected="selected === @js($model['id']) ? 'true' : 'false'" x-show="matches(@js($model['id']))" x-on:click="select(@js($model['id']))">
                                <span class="milled-model__option-text">
                                    <span>{{ $model['name'] }}</span>
                                    @if ($model['description'])<small>{{ $model['description'] }}</small>@endif
                                </span>
                                @if ($model['badge'])<span class="milled-model__badge">{{ $model['badge'] }}</span>@endif
                            </button>
                        @endforeach
                    </div>
                @endforeach
                <p class="milled-model__empty" x-show="noMatches" x-cloak style="display: none">{{ __('milled::milled.ai.model_none') }}</p>
            </div>

            <div class="milled-model__effort" x-show="efforts.length > 1" @if (count($selected['efforts'] ?? []) < 2) style="display: none" @endif>
                <div class="milled-model__effort-head">
                    <label for="{{ $uid }}-effort">{{ __('milled::milled.ai.effort_label') }}</label>
                    <output for="{{ $uid }}-effort" x-text="effortName">{{ $selectedEffort }}</output>
                </div>
                <input id="{{ $uid }}-effort" type="range" min="0" x-bind:max="efforts.length - 1" step="1" x-bind:value="level" x-bind:aria-valuetext="effortName" x-on:input="setEffort(parseInt($event.target.value, 10))">
                <div class="milled-model__effort-captions"><span>{{ __('milled::milled.ai.effort_faster') }}</span><span>{{ __('milled::milled.ai.effort_smarter') }}</span></div>
            </div>
        </div>
        @endif
    </div>
@endif

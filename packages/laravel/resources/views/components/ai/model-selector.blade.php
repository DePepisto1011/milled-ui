{{--
    Milled – Model Selector (Modellwähler für KI-Eingabefelder)

    Was: Ein kleiner Knopf zeigt das gewählte Modell und seinen Aufwand; er öffnet ein Panel mit den Modellen, nach Anbieter gruppiert und
         durchsuchbar. Darunter stellt ein Regler den Aufwand des Modells ein („Schneller“ bis „Schlauer“).
    Warum: Wechselt man das Modell, gilt dessen Standard-Aufwand; kehrt man zurück, kommt die frühere Wahl wieder. Modelle mit weniger als
           zwei Stufen zeigen keinen Regler. Die Wahl steht in zwei versteckten Feldern (für Formulare), wire:model gehört dem Modell-Feld,
           mit effort-model ist auch der Aufwand bindbar. Das Ereignis milled-model-change { model, effort } meldet jede Änderung.
           Gedacht für den Slot actions von <milled:prompt-input>. Der Knopf heißt für Screenreader „Modell: Aurora Pro, Hoch“
           (sichtbarer Text im Namen). Tastatur in der Liste: Pfeile, Pos1/Ende, Buchstaben springen; Esc und Tab schließen.

    Props:
      models     Liste der Modelle: [['id' => 'aurora-pro', 'name' => 'Aurora Pro', 'provider' => 'Aurora', 'description' => 'Für schwierige Aufgaben',
                 'badge' => '€€€', 'efforts' => ['Niedrig', 'Mittel', 'Hoch'], 'defaultEffort' => 'Mittel'], …]
                 Mit 'disabled' => true ist ein Modell sichtbar, aber nicht wählbar; die Pfeiltasten überspringen es.
                 Ohne Modelle bleibt die Komponente leer; mit wire:model stehen dann nur die versteckten Felder da.
      value      id des gewählten Modells (Standard: das erste)
      effort     gewählte Stufe des Modells (Standard: defaultEffort)
      name       Name der versteckten Felder: name (Modell) und name_effort (Aufwand) (Standard: model)
      effort-model  Livewire-Eigenschaft für den Aufwand (wire:model am Aufwand-Feld), z. B. effort
      search     false = ohne Suchfeld (Standard: true)
      placement  top | bottom: wohin das Panel aufklappt; top passt unter ein Eingabefeld (Standard: top)
      align      start | end: an welcher Kante das Panel ausgerichtet ist (Standard: start)
      label      Zugänglicher Name des Knopfs vor dem gewählten Modell (Standard: „Modell“)
--}}
@props(['models' => [], 'value' => null, 'effort' => null, 'name' => 'model', 'effortModel' => null, 'search' => true, 'placement' => 'top', 'align' => 'start', 'label' => null])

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
    $groups = collect($models)->groupBy('provider')->values();
    // Ein eigenes id-Attribut gehört der Wurzel; die Liste bekommt eine davon abgeleitete, stabile ID
    $uid = \Milled\Milled::id('model', $attributes).'-list';
    // Mit wire:model bleibt das Feld auch ohne Modelle im HTML, sonst ginge die Bindung verloren
    $hasBinding = $attributes->whereStartsWith('wire:model')->getAttributes() !== [] || $effortModel !== null;
    $js = array_map(fn ($m) => collect($m)->only(['id', 'name', 'provider', 'efforts', 'defaultEffort', 'disabled'])->all(), $models);
    $modelLabel = $label ?? __('milled::milled.ai.model_label');
    $search = \Milled\Props::bool($search);
@endphp

@if (count($models) > 0 || $hasBinding)
    <div {{ $attributes->whereDoesntStartWith('wire:model')->class('milled-model') }} x-data="milledModelSelector(@js(['models' => $js, 'value' => $selectedId, 'effort' => $selectedEffort]))" x-on:keydown.escape.window="open && close(true)" x-on:click.outside="open && close()" x-on:focusout="onFocusOut($event)">
        <input type="hidden" name="{{ $name }}" value="{{ $selectedId }}" x-ref="modelInput" x-bind:value="selected" {{ $attributes->whereStartsWith('wire:model') }}>
        <input type="hidden" name="{{ $name }}_effort" value="{{ $selectedEffort }}" x-ref="effortInput" x-bind:value="effortName" @if ($effortModel) wire:model="{{ $effortModel }}" @endif>
        @if (count($models) > 0)

        <button type="button" x-ref="trigger" class="milled-model__trigger" aria-haspopup="dialog" aria-expanded="false" x-bind:aria-expanded="open ? 'true' : 'false'" aria-controls="{{ $uid }}" aria-labelledby="{{ $uid }}-label {{ $uid }}-value" x-on:click="toggle()">
            <span class="milled-sr-only" id="{{ $uid }}-label">{{ $modelLabel }}:</span>
            <milled:icon name="cpu-chip" class="milled-model__icon" />
            <span class="milled-model__value" id="{{ $uid }}-value">
                <span class="milled-model__trigger-text" x-text="current?.name">{{ $selected['name'] ?? '' }}</span>
                <span class="milled-model__effort-tag" x-show="effortName" x-text="effortName">{{ count($selected['efforts'] ?? []) > 1 ? $selectedEffort : '' }}</span>
            </span>
            <milled:icon name="chevron-up-down" class="milled-model__icon" />
        </button>

        <div id="{{ $uid }}" role="dialog" aria-label="{{ $modelLabel }}" class="milled-panel milled-model__panel milled-model__panel--{{ $placement === 'bottom' ? 'bottom' : 'top' }} {{ $align === 'end' ? 'milled-model__panel--end' : '' }}" x-cloak x-show="open" x-on:keydown.arrow-down.prevent="move(1)" x-on:keydown.arrow-up.prevent="move(-1)" x-on:keydown.home="$event.target.tagName !== 'INPUT' && ($event.preventDefault(), edge(false))" x-on:keydown.end="$event.target.tagName !== 'INPUT' && ($event.preventDefault(), edge(true))" x-on:keydown="jumpTo($event)">
            @if ($search)
                <div class="milled-model__search">
                    <milled:input type="search" size="sm" x-ref="search" x-model="query" :placeholder="__('milled::milled.ai.model_search')" :aria-label="__('milled::milled.ai.model_search')" autocomplete="off" x-on:keydown.enter.prevent="pickFirst()" />
                </div>
            @endif

            <div x-ref="list" class="milled-model__list milled-scrollbar" role="listbox" aria-label="{{ $modelLabel }}">
                @foreach ($groups as $g => $items)
                    @php $provider = (string) ($items[0]['provider'] ?? ''); @endphp
                    <div @if ($provider !== '') role="group" aria-labelledby="{{ $uid }}-group-{{ $g }}" @else role="presentation" @endif class="milled-model__group" x-show="groupHasMatches(@js($provider))">
                        @if ($provider !== '')<div class="milled-model__group-title" id="{{ $uid }}-group-{{ $g }}" role="presentation">{{ $provider }}</div>@endif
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
                <p class="milled-model__empty" role="presentation" x-cloak x-show="noMatches">{{ __('milled::milled.ai.model_none') }}</p>
            </div>

            <div class="milled-model__effort" x-bind:hidden="efforts.length < 2" @if (count($selected['efforts'] ?? []) < 2) hidden @endif>
                <div class="milled-model__effort-head">
                    <label for="{{ $uid }}-effort">{{ __('milled::milled.ai.effort_label') }}</label>
                    <output for="{{ $uid }}-effort" x-text="effortName">{{ $selectedEffort }}</output>
                </div>
                <input id="{{ $uid }}-effort" type="range" min="0" x-bind:max="efforts.length - 1" step="1" x-bind:value="level" x-bind:aria-valuetext="effortName" x-on:input="setEffort(parseInt($event.target.value, 10))">
                <div class="milled-model__effort-captions" aria-hidden="true"><span>{{ __('milled::milled.ai.effort_faster') }}</span><span>{{ __('milled::milled.ai.effort_smarter') }}</span></div>
            </div>
        </div>
        @endif
    </div>
@endif

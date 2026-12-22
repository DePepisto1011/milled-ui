{{--
    Milled - Tabs

    Aufbau:
      <milled:tabs default="a">
          <x-slot:list>
              <milled:tab name="a">Erster</milled:tab>
              <milled:tab name="b">Zweiter</milled:tab>
          </x-slot:list>
          <milled:tab-panel name="a">…</milled:tab-panel>
          <milled:tab-panel name="b">…</milled:tab-panel>
      </milled:tabs>

    IDs: Jede Reiterleiste hat eine eigene Instanz-ID ({id}-tab-{name}, {id}-panel-{name}), damit zwei Leisten mit gleichen
    Namen (z. B. "code"/"preview") sich nicht in die Quere kommen. Ohne id kommt sie aus wire:key oder einem Zähler pro Request
    (milled-tabs-1, -2, …); in Livewire-Komponenten am besten id oder wire:key setzen, dann bleibt sie bei jedem Render gleich.
    Startzustand: Der Startreiter (default, sonst der erste bedienbare) ist schon im Server-HTML gewählt (aria-selected,
    tabindex 0) und sein Inhalt sichtbar; vor dem Start von Alpine ist die Leiste also per Tab-Taste erreichbar.
    Livewire: wire:model="tab" (oder x-model) am Element bindet den aktiven Reiter; bei jedem Wechsel feuert
    milled-tabs-change mit { name }.

    Props:
      default      Name des zuerst aktiven Reiters (Standard: der erste bedienbare)
      variant      line | pills (Standard: line)
      orientation  horizontal | vertical: Pfeiltasten ←/→ bzw. ↑/↓, Reiter nebeneinander bzw. untereinander (Standard: horizontal)
      activation   auto | manual: Auswahl schon beim Wechsel mit den Pfeiltasten oder erst mit Enter/Leertaste
                   (manual z. B. bei teuren Inhalten, die per Livewire nachladen; Standard: auto)
      label        Zugänglicher Name der Reiterleiste (aria-label), z. B. Ansicht wählen
      id           Instanz-ID (Standard: aus wire:key, sonst milled-tabs-{n})

    Slots:
      list  Die Reiter (tab)
      default  Die Inhalte (tab-panel)
--}}
@props(['default' => '', 'variant' => 'line', 'orientation' => 'horizontal', 'activation' => 'auto', 'label' => null, 'id' => null])

@php
    $variant = $variant === 'pills' ? 'pills' : 'line';
    $orientation = $orientation === 'vertical' ? 'vertical' : 'horizontal';
    $activation = $activation === 'manual' ? 'manual' : 'auto';

    // Instanz-ID (deterministisch, nie uniqid): id, dann wire:key, dann ein Zähler pro Request
    // (Milled::id: gleiche IDs nach einem Livewire-Update, der Zähler läuft pro Livewire-Komponente)
    $tabsId = \Milled\Milled::id('tabs', $attributes, filled($id) ? (string) $id : null);

    // Reiter und Inhalte werden als Slots vor dieser Datei gerendert und kennen die ID noch nicht; sie schreiben einen
    // Platzhalter, der hier durch die ID ersetzt wird
    $placeholder = '__milled-tabs-id__';
    $listSource = (string) $list;
    $panelsSource = (string) $slot;

    // Startreiter: default, sonst der erste Reiter ohne disabled (Befund C4-07)
    $active = (string) $default;
    if ($active === '' && preg_match_all('/<button\b[^>]*>/', $listSource, $buttons)) {
        foreach ($buttons[0] as $button) {
            if (preg_match('/data-milled-tab="([^"]*)"/', $button, $match) && ! preg_match('/\sdisabled(\s|=|>)/', $button)) {
                $active = html_entity_decode($match[1], ENT_QUOTES);
                break;
            }
        }
    }

    // Startzustand ins Server-HTML (Befund C4-08): gewählter Reiter und sichtbares Panel, die übrigen bleiben wie gerendert
    if ($active !== '') {
        $activeName = e($active);
        $listSource = str_replace(
            'aria-controls="'.$placeholder.'-panel-'.$activeName.'" aria-selected="false" tabindex="-1"',
            'aria-controls="'.$placeholder.'-panel-'.$activeName.'" aria-selected="true" tabindex="0"',
            $listSource,
        );
        $panelsSource = str_replace(
            'aria-labelledby="'.$placeholder.'-tab-'.$activeName.'" x-cloak',
            'aria-labelledby="'.$placeholder.'-tab-'.$activeName.'"',
            $panelsSource,
        );
    }

    $listHtml = str_replace($placeholder, e($tabsId), $listSource);
    $panelsHtml = str_replace($placeholder, e($tabsId), $panelsSource);
@endphp

<div
    x-data="milledTabs({ active: @js($active), orientation: @js($orientation), activation: @js($activation) })"
    x-modelable="active"
    id="{{ $tabsId }}"
    {{ $attributes->class(['milled-tabs', 'milled-tabs--vertical' => $orientation === 'vertical']) }}
>
    <div x-ref="list" role="tablist" @if ($label) aria-label="{{ $label }}" @endif @if ($orientation === 'vertical') aria-orientation="vertical" @endif class="milled-tablist milled-tablist--{{ $variant }}" x-on:keydown="onKey($event)">{!! $listHtml !!}</div>
    {!! $panelsHtml !!}
</div>

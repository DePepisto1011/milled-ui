{{--
    Milled - Tabs

    Aufbau:
      <milled:tabs default="a">
          <x-slot:list>
              <milled:tab name="a">Erster</milled:tab>
              <milled:tab name="b">Zweiter</milled:tab>
          </x-slot:list>
          <milled:tab-panel name="a">.</milled:tab-panel>
          <milled:tab-panel name="b">.</milled:tab-panel>
      </milled:tabs>

    IDs: Jede Reiterleiste hat eine eigene Instanz-ID ({id}-tab-{name}, {id}-panel-{name}), damit zwei Leisten mit gleichen
    Namen (z. B. "code"/"preview") sich nicht in die Quere kommen. Ohne id kommt sie aus wire:key oder einem Zähler pro Request
    (milled-tabs-1, -2, .); in Livewire-Komponenten am besten id oder wire:key setzen, dann bleibt sie bei jedem Render gleich.

    Props:
      default  Name des zuerst aktiven Reiters
      variant  line | pills (Standard: line)
      label    Zugänglicher Name der Reiterleiste (aria-label), z. B. Ansicht wählen
      id       Instanz-ID (Standard: aus wire:key, sonst milled-tabs-{n})

    Slots:
      list  Die Reiter (tab)
      default  Die Inhalte (tab-panel)
--}}
@props(['default' => '', 'variant' => 'line', 'label' => null, 'id' => null])

@php
    $variant = $variant === 'pills' ? 'pills' : 'line';

    // Instanz-ID (deterministisch, nie uniqid): id, dann wire:key, dann ein Zähler pro Request
    $wireKey = preg_replace('/[^A-Za-z0-9_-]+/', '-', (string) $attributes->get('wire:key', ''));
    if (filled($id)) {
        $tabsId = (string) $id;
    } elseif (trim($wireKey, '-') !== '') {
        $tabsId = 'milled-tabs-'.trim($wireKey, '-');
    } else {
        $tabsCount = (int) request()->attributes->get('milled.tabs.count', 0) + 1;
        request()->attributes->set('milled.tabs.count', $tabsCount);
        $tabsId = 'milled-tabs-'.$tabsCount;
    }

    // Reiter und Inhalte werden als Slots vor dieser Datei gerendert und kennen die ID noch nicht (@aware sieht nur
    // übergebene Werte, keine hier berechneten); sie schreiben einen Platzhalter, der hier durch die ID ersetzt wird
    $placeholder = '__milled-tabs-id__';
    $listHtml = str_replace($placeholder, e($tabsId), (string) $list);
    $panelsHtml = str_replace($placeholder, e($tabsId), (string) $slot);
@endphp

<div x-data="milledTabs({ active: @js($default) })" id="{{ $tabsId }}" {{ $attributes }}>
    <div x-ref="list" role="tablist" @if ($label) aria-label="{{ $label }}" @endif class="milled-tablist milled-tablist--{{ $variant }}" x-on:keydown="onKey($event)">{!! $listHtml !!}</div>
    {!! $panelsHtml !!}
</div>

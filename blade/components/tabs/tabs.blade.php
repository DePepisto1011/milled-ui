{{--
    Milled – Tabs

    Aufbau:
      <milled:tabs default="a">
          <x-slot:list>
              <milled:tab name="a">Erster</milled:tab>
              <milled:tab name="b">Zweiter</milled:tab>
          </x-slot:list>
          <milled:tab-panel name="a">…</milled:tab-panel>
          <milled:tab-panel name="b">…</milled:tab-panel>
      </milled:tabs>

    Props:
      default  Name des zuerst aktiven Reiters
      variant  line | pills (Standard: line)
      label    Zugänglicher Name der Reiterleiste (aria-label), z. B. Ansicht wählen

    Slots:
      list  Die Reiter (tab)
      default  Die Inhalte (tab-panel)
--}}
@props(['default' => '', 'variant' => 'line', 'label' => null])

@php
    $variant = $variant === 'pills' ? 'pills' : 'line';
@endphp

<div x-data="milledTabs({ active: @js($default) })" {{ $attributes }}>
    <div x-ref="list" role="tablist" @if ($label) aria-label="{{ $label }}" @endif class="milled-tablist milled-tablist--{{ $variant }}" x-on:keydown="onKey($event)">{{ $list }}</div>
    {{ $slot }}
</div>

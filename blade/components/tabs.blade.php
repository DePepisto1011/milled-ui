{{--
    Milled – Tabs

    Aufbau:
      <x-milled::tabs default="a">
          <x-slot:list>
              <x-milled::tab name="a">Erster</x-milled::tab>
              <x-milled::tab name="b">Zweiter</x-milled::tab>
          </x-slot:list>
          <x-milled::tab-panel name="a">…</x-milled::tab-panel>
          <x-milled::tab-panel name="b">…</x-milled::tab-panel>
      </x-milled::tabs>

    Props:
      default  Name des zuerst aktiven Reiters
      variant  line | pills (Standard: line)
--}}
@props(['default' => '', 'variant' => 'line'])

@php
    $variant = $variant === 'pills' ? 'pills' : 'line';
@endphp

<div x-data="milledTabs({ active: @js($default) })" {{ $attributes }}>
    <div x-ref="list" role="tablist" class="milled-tablist milled-tablist--{{ $variant }}" x-on:keydown="onKey($event)">{{ $list }}</div>
    {{ $slot }}
</div>

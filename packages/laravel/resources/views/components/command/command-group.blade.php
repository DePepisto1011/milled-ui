{{--
    Milled - Gruppe in der Command-Palette

    Die sichtbare Überschrift benennt die Gruppe (aria-labelledby), damit sichtbarer und zugänglicher Name nie auseinanderlaufen.

    Props:
      label  Überschrift der Gruppe
    Slots:
      default  Einträge (command-item)
--}}
@props(['label' => null])

@php
    $labelId = filled($label) ? ($attributes->get('id') ?: \Milled\Milled::id('command-group', $attributes)).'-label' : null;
@endphp

<div data-milled-command-group role="group" @if ($labelId) aria-labelledby="{{ $labelId }}" @endif {{ $attributes }}>
    @if ($labelId)
        <div id="{{ $labelId }}" class="milled-menu-label" role="presentation">{{ $label }}</div>
    @endif
    {{ $slot }}
</div>

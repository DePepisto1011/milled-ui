{{--
    Milled – Gruppe in der Sidebar

    Mit expandable lässt sich die Gruppe über ihre Überschrift ein- und ausklappen.

    Props:
      label       Kleine Überschrift der Gruppe
      expandable  true = Gruppe ist ein- und ausklappbar (braucht label)
      expanded    true = bei expandable beim Laden geöffnet (Standard: true)
    Slots:
      default  Einträge (nav-item)
--}}
@props(['label' => null, 'expandable' => false, 'expanded' => true])

@if ($expandable && $label)
    @php
        $bodyId = $attributes->get('id') ? $attributes->get('id').'-body' : \Milled\Milled::id('group', $attributes);
    @endphp
    <div class="milled-sidebar__group" x-data="{ open: @js(\Milled\Props::bool($expanded)) }" {{ $attributes }}>
        <button type="button" class="milled-sidebar__group-toggle" aria-controls="{{ $bodyId }}" aria-expanded="{{ $expanded ? 'true' : 'false' }}" x-bind:aria-expanded="open ? 'true' : 'false'" x-on:click="open = !open">
            {{-- Eingeklappte Sidebar: Text nur für Screenreader, sichtbar bleibt der Pfeil (Befund C4-23) --}}
            <span class="milled-collapse-hide">{{ $label }}</span>
            <milled:icon name="chevron-down" class="milled-sidebar__group-caret" x-bind:data-open="open ? 'true' : 'false'" />
        </button>
        <div id="{{ $bodyId }}" class="milled-sidebar__group-body" x-show="open" @unless ($expanded) x-cloak @endunless>
            {{ $slot }}
        </div>
    </div>
@else
    <div class="milled-sidebar__group" {{ $attributes }}>
        @if ($label)
            <div class="milled-sidebar__group-label">{{ $label }}</div>
        @endif
        {{ $slot }}
    </div>
@endif
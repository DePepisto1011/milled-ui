{{--
    Milled – Topbar (Leiste über dem Hauptbereich)

    Was: Schmale Leiste oben im Hauptbereich eines <milled:layout>: links der Sidebar-Knopf, ein Trennstrich und z. B.
         Brotkrumen, rechts Aktionen oder ein Status. Gehört in den Slot "topbar" des Layouts.
    Warum: Der Knopf klappt die Sidebar am Desktop ein und aus (bei collapsible) und öffnet auf kleinen Bildschirmen
           das Mobil-Menü; die eigene Leiste für Mobilgeräte entfällt dann.

    Props:
      label   Zugänglicher Name des Sidebar-Knopfs (Standard: Sidebar ein-/ausklappen)
      toggle  false = ohne Sidebar-Knopf (z. B. Layout ohne Sidebar)
      sticky  false = scrollt mit (Standard: bleibt oben stehen)
      tag     header | div: Element der Leiste (Standard: header); div, wenn darüber schon eine Kopfzeile (banner) steht
    Slots:
      default  Links neben dem Knopf, z. B. <milled:breadcrumbs>
      actions  Rechts, z. B. Status, Suche oder Benutzermenü
--}}
@props(['label' => __('milled::milled.common.toggle_sidebar'), 'toggle' => true, 'sticky' => true, 'tag' => 'header'])

@php $tag = $tag === 'div' ? 'div' : 'header'; @endphp

<{{ $tag }} {{ $attributes->class(['milled-topbar', 'milled-topbar--sticky' => $sticky]) }}>
    @if ($toggle)
        <button
            type="button"
            class="milled-topbar__toggle"
            aria-label="{{ $label }}"
            title="{{ $label }}"
            {{-- Desktop: ist die Sidebar ausgeklappt? Unter 64rem: ist das Off-Canvas offen? --}}
            x-bind:aria-expanded="typeof collapsed === 'undefined' ? null : (typeof compact !== 'undefined' && compact ? (menuOpen ? 'true' : 'false') : (collapsed ? 'false' : 'true'))"
            x-bind:aria-controls="typeof sidebarId === 'undefined' ? null : sidebarId"
            x-on:click="typeof toggleSidebar === 'function' ? toggleSidebar() : $dispatch('milled-sidebar-collapse')"
        >
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="3" y="4" width="18" height="16" rx="2.5" />
                <path d="M9 4v16" />
            </svg>
        </button>
        <span class="milled-topbar__separator" aria-hidden="true"></span>
    @endif
    <div class="milled-topbar__start">{{ $slot }}</div>
    @isset($actions)<div class="milled-topbar__end">{{ $actions }}</div>@endisset
</{{ $tag }}>

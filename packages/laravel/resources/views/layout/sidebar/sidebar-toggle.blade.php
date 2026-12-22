{{--
    Milled – Sidebar-Knopf zum Einklappen

    Klappt die Sidebar eines <milled:layout collapsible> am Desktop zu einer schmalen Leiste ein und wieder aus.
    Gehört in den Kopf der Sidebar. Auf kleinen Bildschirmen ist er ausgeblendet (dort gibt es das Mobil-Menü).
    Das Symbol zeigt eine Seitenleiste mit Pfeil: nach links = einklappen, nach rechts = ausklappen.

    Props:
      label  Zugänglicher Name (Standard: Sidebar ein-/ausklappen)
--}}
@props(['label' => __('milled::milled.common.toggle_sidebar')])

<button type="button" aria-label="{{ $label }}" title="{{ $label }}" x-data x-bind:aria-expanded="typeof collapsed === 'undefined' ? null : (collapsed ? 'false' : 'true')" x-bind:aria-controls="typeof sidebarId === 'undefined' ? null : sidebarId" x-on:click="$dispatch('milled-sidebar-collapse')" {{ $attributes->class('milled-sidebar-toggle') }}>
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <rect x="3" y="4" width="18" height="16" rx="2.5" />
        <path d="M9 4v16" />
        <path class="milled-sidebar-toggle__arrow" d="M15.5 10 13.5 12l2 2" />
    </svg>
</button>
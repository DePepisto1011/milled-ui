{{--
    Milled – Sidebar-Knopf zum Einklappen

    Klappt die Sidebar eines <x-milled::layout collapsible> am Desktop zu einer schmalen Leiste ein und wieder aus.
    Gehört in den Kopf der Sidebar. Auf kleinen Bildschirmen ist er ausgeblendet (dort gibt es das Mobil-Menü).

    Props:
      label  Zugänglicher Name (Standard: Sidebar ein-/ausklappen)
--}}
@props(['label' => 'Sidebar ein-/ausklappen'])

<button type="button" aria-label="{{ $label }}" title="{{ $label }}" x-data x-on:click="$dispatch('milled-sidebar-collapse')" {{ $attributes->class('milled-sidebar-toggle') }}>
    <x-milled::icon name="bars-3" class="size-5" />
</button>
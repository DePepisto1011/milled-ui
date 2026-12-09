{{--
    Milled – Sidebar

    Slots: "brand" (Logo/Name oben), Standard = Navigation (sidebar-group / sidebar-item), "footer" (z. B. Benutzermenü).
--}}
<aside {{ $attributes->class('milled-sidebar') }}>
    @isset($brand)
        <div class="milled-sidebar__brand">{{ $brand }}</div>
    @endisset
    <nav class="milled-sidebar__nav" aria-label="Hauptnavigation">{{ $slot }}</nav>
    @isset($footer)
        <div class="milled-sidebar__footer">{{ $footer }}</div>
    @endisset
</aside>

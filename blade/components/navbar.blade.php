{{--
    Milled – Navbar (horizontale Leiste)

    Slots: "brand" (Logo/Name), Standard = Einträge (nav-item), "actions" (rechts, z. B. Buttons).
--}}
<header {{ $attributes->class('milled-navbar') }}>
    @isset($brand)
        <div class="milled-navbar__brand">{{ $brand }}</div>
    @endisset
    <nav class="milled-navbar__nav" aria-label="Hauptnavigation">{{ $slot }}</nav>
    @isset($actions)
        <div class="milled-navbar__actions">{{ $actions }}</div>
    @endisset
</header>

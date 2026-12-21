{{--
    Milled – Sidebar

    Props:
      label  Zugänglicher Name der Navigation (Standard: Hauptnavigation); wichtig, wenn mehrere Navigationen auf einer Seite stehen
    Slots: "brand" (Logo/Name oben), Standard = Navigation (sidebar-group / sidebar-item), "footer" (z. B. Benutzermenü).

    Props:
      label  Zugänglicher Name der Navigation (Standard: Hauptnavigation); wichtig, wenn mehrere Navigationen auf einer Seite stehen
    Slots:
      brand  Logo oder Name oben
      default  Navigation (sidebar-group, nav-item)
      footer  Bereich unten, z. B. Einstellungen
--}}
@props(['label' => __('milled::milled.common.main_navigation')])

<aside {{ $attributes->class('milled-sidebar') }}>
    @isset($brand)
        <div class="milled-sidebar__brand">{{ $brand }}</div>
    @endisset
    {{-- Nur die Navigation scrollt (Marke oben und Fußbereich bleiben stehen): die Scroll-Area von Milled selbst, mit weichen Rändern --}}
    <milled:scroll-area variant="hover" size="sm" :shadow="true" class="milled-sidebar__scroll">
        <nav class="milled-sidebar__nav" aria-label="{{ $label }}">{{ $slot }}</nav>
    </milled:scroll-area>
    @isset($footer)
        <div class="milled-sidebar__footer">{{ $footer }}</div>
    @endisset
</aside>

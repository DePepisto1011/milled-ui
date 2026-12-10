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
    <nav class="milled-sidebar__nav" aria-label="{{ $label }}">{{ $slot }}</nav>
    @isset($footer)
        <div class="milled-sidebar__footer">{{ $footer }}</div>
    @endisset
</aside>

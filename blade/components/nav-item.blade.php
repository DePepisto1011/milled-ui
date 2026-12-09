{{--
    Milled – Navigationseintrag (für Sidebar und Navbar)

    Props:
      href    Ziel
      icon    Icon-Name (optional)
      active  true = aktuelle Seite (weiße Pille, aria-current)
      badge   kleine Zahl/Text rechts (optional)
--}}
@props(['href' => '#', 'icon' => null, 'active' => false, 'badge' => null])

<a href="{{ $href }}" {{ $attributes->class('milled-nav-item')->merge(['aria-current' => $active ? 'page' : null]) }}>
    @if ($icon)<x-milled::icon :name="$icon" class="milled-nav-item__icon" />@endif
    <span>{{ $slot }}</span>
    @if ($badge !== null)<span class="milled-nav-item__badge">{{ $badge }}</span>@endif
</a>

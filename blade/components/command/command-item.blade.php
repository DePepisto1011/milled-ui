{{--
    Milled – Eintrag in der Command-Palette

    Props:
      href      Link-Ziel (sonst Button; Aktion per x-on:click oder wire:click)
      icon      Name eines Icons (z. B. "home")
      keywords  zusätzliche Suchbegriffe, die nicht sichtbar sind
      hint      Kurzbefehl rechts
--}}
@props(['href' => null, 'icon' => null, 'keywords' => '', 'hint' => null])

@if ($href)
    <a href="{{ $href }}" role="option" data-milled-command-item data-keywords="{{ $keywords }}" {{ $attributes->class('milled-menu-item') }}>@if ($icon)<x-milled::icon :name="$icon" class="milled-menu-item__icon" />@endif<span>{{ $slot }}</span>@if ($hint)<span class="milled-menu-item__hint">{{ $hint }}</span>@endif</a>
@else
    <button type="button" role="option" data-milled-command-item data-keywords="{{ $keywords }}" {{ $attributes->class('milled-menu-item') }}>@if ($icon)<x-milled::icon :name="$icon" class="milled-menu-item__icon" />@endif<span>{{ $slot }}</span>@if ($hint)<span class="milled-menu-item__hint">{{ $hint }}</span>@endif</button>
@endif

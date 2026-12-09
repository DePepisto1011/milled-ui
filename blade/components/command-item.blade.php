{{--
    Milled – Eintrag in der Command-Palette

    Props:
      href      Link-Ziel (sonst Button; Aktion per x-on:click oder wire:click)
      keywords  zusätzliche Suchbegriffe, die nicht sichtbar sind
      hint      Kurzbefehl rechts
--}}
@props(['href' => null, 'keywords' => '', 'hint' => null])

@if ($href)
    <a href="{{ $href }}" role="option" data-milled-command-item data-keywords="{{ $keywords }}" {{ $attributes->class('milled-menu-item') }}>{{ $slot }}@if ($hint)<span class="milled-menu-item__hint">{{ $hint }}</span>@endif</a>
@else
    <button type="button" role="option" data-milled-command-item data-keywords="{{ $keywords }}" {{ $attributes->class('milled-menu-item') }}>{{ $slot }}@if ($hint)<span class="milled-menu-item__hint">{{ $hint }}</span>@endif</button>
@endif

{{--
    Milled – Button-Gruppe (Blade-Komponente)

    Was: Fasst mehrere <x-milled::button> zu einer verbundenen Einheit zusammen.
    Warum: role="group" macht die Zusammengehörigkeit für Screenreader klar.
--}}
<div role="group" {{ $attributes->class('milled-btn-group') }}>{{ $slot }}</div>

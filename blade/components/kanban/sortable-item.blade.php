{{--
    Milled – Eintrag in der sortierbaren Liste

    Props:
      id  Eindeutige Kennung
    Slots:
      default  Inhalt des Eintrags
--}}
@props(['id'])

<li draggable="true" tabindex="0" data-milled-card data-id="{{ $id }}" aria-roledescription="verschiebbarer Eintrag" {{ $attributes->class('milled-card-item') }}>
    <x-milled::icon name="bars-3" class="milled-card-item__grip" />
    <span>{{ $slot }}</span>
</li>

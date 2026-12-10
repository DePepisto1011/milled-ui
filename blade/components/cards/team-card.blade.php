{{--
    Milled – Team-Karte

    Props:
      name  Name der Person
      role  Rolle oder Position
      avatar  Bild-Adresse (sonst Initialen)
    Slots:
      default  Links oder Icon-Buttons unter dem Namen
--}}
@props(['name', 'role' => null, 'avatar' => null])

<div {{ $attributes->class('milled-team') }}>
    <x-milled::avatar :name="$name" :src="$avatar" size="xl" />
    <h3 class="milled-team__name">{{ $name }}</h3>
    @if ($role)<p class="milled-team__role">{{ $role }}</p>@endif
    @if ($slot->isNotEmpty())<div class="milled-team__links">{{ $slot }}</div>@endif
</div>

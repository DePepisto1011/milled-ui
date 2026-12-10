{{--
    Milled – Hero (großer Seitenanfang)

    Props:
      eyebrow      kleine Zeile über dem Titel (z. B. "Neu in Version 2")
      title        Überschrift
      description  Text darunter
      align        center | left (Standard: center)
    Slots: "actions" (Buttons), "media" (Bild/Vorschau; macht das Hero zweispaltig)

    Slots:
      actions  Buttons unter dem Text
      media  Bild oder Vorschau; macht das Hero zweispaltig
--}}
@props(['eyebrow' => null, 'title', 'description' => null, 'align' => 'center'])

@php
    $split = isset($media);
@endphp

<section {{ $attributes->class(['milled-hero', 'milled-hero--left' => $align === 'left' && ! $split, 'milled-hero--split' => $split]) }}>
    @if ($split)<div class="milled-hero__body">@endif
        @if ($eyebrow)<x-milled::badge variant="accent">{{ $eyebrow }}</x-milled::badge>@endif
        <h1 class="milled-hero__title">{{ $title }}</h1>
        @if ($description)<p class="milled-hero__description">{{ $description }}</p>@endif
        @isset($actions)<div class="milled-hero__actions">{{ $actions }}</div>@endisset
    @if ($split)</div>@endif
    @if ($split)<div class="milled-hero__media">{{ $media }}</div>@endif
</section>

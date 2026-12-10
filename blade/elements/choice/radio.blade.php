{{--
    Milled – Radio-Button

    Radios mit gleichem name bilden eine Gruppe. In einer <x-milled::radio-group> bestimmt die Gruppe das Aussehen
    (Liste, Karten, Pills, Buttons, Kacheln). Weitere Attribute (name, value, checked, wire:model) landen auf dem input.

    Props:
      label        Beschriftung (alternativ der Slot)
      description  Kleiner Hilfetext unter dem Label
      icon         Icon-Name vor dem Text (in Karten und Buttons)
      eyebrow      kleine Zeile über dem Label (z. B. "Ich möchte")
      image        Bild-Adresse; erscheint in Kacheln (variant="tiles") oben
    Slots:
      default  Beschriftung statt label
      media    eigener Bildbereich für Kacheln statt image (z. B. eine Illustration)
--}}
@props(['label' => null, 'description' => null, 'icon' => null, 'eyebrow' => null, 'image' => null])

<label class="milled-check">
    <input type="radio" {{ $attributes->class('milled-radio') }} />
    @if (isset($media) || $image)
        <span class="milled-check__media" aria-hidden="true">@isset($media){{ $media }}@else<img src="{{ $image }}" alt="" loading="lazy" />@endisset</span>
    @endif
    @if ($icon)
        <span class="milled-check__icon" aria-hidden="true"><x-milled::icon :name="$icon" class="size-5" /></span>
    @endif
    @if ($label || $description || $eyebrow || $slot->isNotEmpty())
        <span class="milled-check__text">
            @if ($eyebrow)<span class="milled-check__eyebrow">{{ $eyebrow }}</span>@endif
            <span class="milled-check__label">{{ $label ?? $slot }}</span>
            @if ($description)<span class="milled-description">{{ $description }}</span>@endif
        </span>
    @endif
</label>

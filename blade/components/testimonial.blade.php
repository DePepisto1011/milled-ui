{{--
    Milled – Testimonial (Kundenstimme)

    Props:
      name  Name der Person
      role  Rolle, z. B. "CTO, Beispiel GmbH"
      avatar  Bild-Adresse (sonst Initialen)
    Slots:
      default  Das Zitat
--}}
@props(['name', 'role' => null, 'avatar' => null])

<figure {{ $attributes->class('milled-testimonial') }}>
    <blockquote class="milled-testimonial__quote">„{{ $slot }}“</blockquote>
    <figcaption class="milled-testimonial__author">
        <x-milled::avatar :name="$name" :src="$avatar" />
        <div>
            <div class="milled-testimonial__name">{{ $name }}</div>
            @if ($role)<div class="milled-testimonial__role">{{ $role }}</div>@endif
        </div>
    </figcaption>
</figure>

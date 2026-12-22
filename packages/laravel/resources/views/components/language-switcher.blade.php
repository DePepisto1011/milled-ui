{{--
    Milled - Sprachwechsler mit Flaggen

    Zeigt die Sprachen der App (Standard: Deutsch und Englisch) mit Flagge und Name, entweder als Menü (Dropdown) oder als Knopfgruppe.
    Eine Wahl wird per POST an die Route geschickt (Route::milledLocale('/sprache')), die sie in einem Cookie merkt; die Middleware
    Milled\Http\Middleware\SetLocale setzt daraus die Sprache der App. Es braucht kein JavaScript außer dem des Menüs; die Knopfgruppe geht
    ganz ohne. Die aktuelle Sprache ist mit aria-current bzw. aria-pressed gekennzeichnet, jede Option trägt ihr lang-Attribut.
    Hinweis: Der Wechsler ändert die Sprache der App; die Texte der App selbst müssen in beiden Sprachen vorliegen (lang/), die Texte
    von Milled sind in Deutsch und Englisch mitgeliefert.

    Props:
      languages  Sprachen als Liste Code => Name, z. B. ['de' => 'Deutsch', 'en' => 'English'] (Standard: config milled.locales mit den Namen aus config milled.locale_labels)
      current    aktuelle Sprache (Standard: Sprache der App)
      action     Adresse, an die die Wahl geschickt wird (Standard: Route milled.locale, sonst /sprache)
      variant    menu | buttons (Standard: menu)
      flags      Land der Flagge je Sprache, z. B. ['en' => 'us'] (Standard: de = DE, en = GB, fr = FR …); false = ohne Flaggen
      label      Zugänglicher Name des Wechslers (Standard: Sprache wählen)
--}}
@props(['languages' => null, 'current' => null, 'action' => null, 'variant' => 'menu', 'flags' => [], 'label' => null])

@php
    $languages = $languages ?? \Milled\Locale::languages();
    $current = array_key_exists((string) $current, $languages) ? $current : (array_key_exists(app()->getLocale(), $languages) ? app()->getLocale() : array_key_first($languages));
    $action = $action ?? (\Illuminate\Support\Facades\Route::has('milled.locale') ? route('milled.locale') : url('/sprache'));
    $variant = $variant === 'buttons' ? 'buttons' : 'menu';
    $name = $label ?? __('milled::milled.common.choose_language');
    $flagFor = fn (string $code): ?string => $flags === false ? null : (((array) $flags)[$code] ?? \Milled\Locale::FLAGS[$code] ?? null);
@endphp

@if (count($languages) > 1)
    <form method="POST" action="{{ $action }}" {{ $attributes->class('milled-language') }}>
        @csrf
        @if ($variant === 'buttons')
            <div role="group" aria-label="{{ $name }}" class="milled-language__buttons">
                @foreach ($languages as $code => $language)
                    <milled:button type="submit" name="locale" :value="$code" :lang="$code" :variant="$code === $current ? 'secondary' : 'ghost'" size="sm" :aria-pressed="$code === $current ? 'true' : 'false'">
                        @if ($flagFor($code))<milled:flag :country="$flagFor($code)" size="xs" />@endif
                        <span>{{ $language }}</span>
                    </milled:button>
                @endforeach
            </div>
        @else
            <milled:dropdown placement="bottom-end">
                <x-slot:trigger>
                    <milled:button type="button" variant="ghost" size="sm" :label="$name.': '.$languages[$current]" aria-haspopup="menu">
                        @if ($flagFor($current))<milled:flag :country="$flagFor($current)" size="xs" />@endif
                        <span aria-hidden="true">{{ strtoupper($current) }}</span>
                        <milled:icon name="chevron-down" class="milled-language__chevron" />
                    </milled:button>
                </x-slot:trigger>
                @foreach ($languages as $code => $language)
                    <milled:menu-item type="submit" name="locale" :value="$code" :lang="$code" :aria-current="$code === $current ? 'true' : null" :hint="$code === $current ? '✓' : null">
                        @if ($flagFor($code))<milled:flag :country="$flagFor($code)" size="xs" />@endif
                        {{ $language }}
                    </milled:menu-item>
                @endforeach
            </milled:dropdown>
        @endif
    </form>
@endif

{{--
    Milled – Alert (Hinweisbox: Box, Balken oder Karte)

    Eine Komponente für alle Hinweise im Text und in der Oberfläche. Callout (Balken) und Alert-Card (Karte) sind Darstellungen
    dieser Komponente (appearance), kein eigenes Bauteil mehr. Der Toast (kurze Meldung) hat dieselbe Optik.

    Props:
      variant      info | accent | success | warning | danger (Standard: info; accent = Akzentfarbe, z. B. für "Neu" oder eine Aktion).
                   Aliase: note = info, tip = success (mit Funken-Symbol im Balken)
      title        Überschrift
      appearance   box | bar | card (Standard: box)
                   box = getönte Box mit Rand (Meldungen in der Oberfläche)
                   bar = Balken links, ohne Kasten (Hinweise in Texten und Dokumentation, ohne Live-Region)
                   card = Karte mit Schatten und rundem Symbol (Hinweis mit Aktionen, z. B. im Dashboard)
      dismissible  true = mit Schließen-Knopf (nicht bei bar)
      icon         Name eines anderen Symbols; false = ohne Symbol
    Slots:
      default  Der Text; darin <milled:alert-actions> für Knöpfe unter dem Text
--}}
@props(['variant' => 'info', 'title' => null, 'appearance' => 'box', 'dismissible' => false, 'icon' => null])

@php
    $given = (string) $variant;
    // Aliase aus dem alten Callout: note = info, tip = success
    $variant = ['note' => 'info', 'tip' => 'success'][$given] ?? $given;
    $variant = in_array($variant, ['info', 'accent', 'success', 'warning', 'danger'], true) ? $variant : 'info';
    $appearance = in_array($appearance, ['box', 'bar', 'card'], true) ? $appearance : 'box';
    $icons = [
        'box' => ['info' => 'information-circle', 'accent' => 'sparkles', 'success' => 'check-circle', 'warning' => 'exclamation-triangle', 'danger' => 'x-circle'],
        'bar' => ['info' => 'information-circle', 'accent' => 'megaphone', 'success' => 'check-circle', 'warning' => 'exclamation-triangle', 'danger' => 'exclamation-circle'],
        'card' => ['info' => 'information-circle', 'accent' => 'sparkles', 'success' => 'check', 'warning' => 'exclamation-triangle', 'danger' => 'x-mark'],
    ];
    $iconName = $icon === false || $icon === 'false' ? null : ($icon ?: ($given === 'tip' ? 'sparkles' : $icons[$appearance][$variant]));
    $urgent = in_array($variant, ['warning', 'danger'], true);
    $dismissible = filter_var($dismissible, FILTER_VALIDATE_BOOLEAN) && $appearance !== 'bar';
    $tag = $appearance === 'bar' ? 'aside' : 'div';

    // Karte: die Aktionen wandern aus dem Text in den Fuß der Karte (volle Breite)
    $body = (string) $slot;
    $footer = '';
    if ($appearance === 'card' && preg_match('/<!--milled-alert-actions-->.*?<!--\/milled-alert-actions-->/s', $body, $found)) {
        $footer = $found[0];
        $body = str_replace($found[0], '', $body);
    }
@endphp

<{{ $tag }}
    @if ($dismissible) x-data="{ shown: true }" x-show="shown" @endif
    @if ($appearance !== 'bar') role="{{ $urgent ? 'alert' : 'status' }}" @endif
    {{ $attributes->class(['milled-alert', "milled-alert--{$variant}", "milled-alert--{$appearance}" => $appearance !== 'box']) }}
>
    @if ($iconName)
        @if ($appearance === 'card')
            <span class="milled-alert__icon"><milled:icon :name="$iconName" class="size-5" /></span>
        @else
            <milled:icon :name="$iconName" class="milled-alert__icon" />
        @endif
    @endif
    <div class="milled-alert__body">
        @if ($title)<p class="milled-alert__title">{{ $title }}</p>@endif
        @if (trim($body) !== '')<div class="milled-alert__text">{!! $body !!}</div>@endif
    </div>
    @if ($dismissible)
        <milled:close-button label="{{ __('milled::milled.common.dismiss_alert') }}" x-on:click="shown = false" />
    @endif
    @if ($footer !== '')
        {!! $footer !!}
    @endif
</{{ $tag }}>

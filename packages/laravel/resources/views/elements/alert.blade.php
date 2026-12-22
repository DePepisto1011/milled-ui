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
      dismissible  true = mit Schließen-Knopf (nicht bei bar); nach dem Schließen springt der Fokus zum nächsten Bedienelement
      icon         Name eines anderen Symbols; false = ohne Symbol
      live         off | polite | assertive | auto: Live-Region für Meldungen, die nachträglich erscheinen (Standard: off).
                   polite = role="status", assertive = role="alert", auto = alert bei warning/danger, sonst status.
                   Ein Hinweis, der schon beim Laden der Seite dasteht, braucht keine Live-Region (nicht bei bar).
    Slots:
      default  Der Text; darin <milled:alert-actions> für Knöpfe unter dem Text
--}}
@props(['variant' => 'info', 'title' => null, 'appearance' => 'box', 'dismissible' => false, 'icon' => null, 'live' => 'off'])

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
    $dismissible = \Milled\Props::bool($dismissible) && $appearance !== 'bar';
    $tag = $appearance === 'bar' ? 'aside' : 'div';
    $live = in_array($live, ['off', 'polite', 'assertive', 'auto'], true) ? $live : 'off';
    $role = match (true) {
        $appearance === 'bar', $live === 'off' => null,
        $live === 'assertive', $live === 'auto' && $urgent => 'alert',
        default => 'status',
    };

    // Karte: alle Aktionen wandern aus dem Text in den Fuß der Karte (volle Breite); in Box und Balken bleiben sie im Text,
    // nur die Marker-Kommentare fallen weg (Befund C1-20)
    $body = (string) $slot;
    $footer = '';
    $marker = '/<!--milled-alert-actions-->(.*?)<!--\/milled-alert-actions-->/s';
    if ($appearance === 'card' && preg_match_all($marker, $body, $found)) {
        $footer = implode('', $found[1]);
        $body = preg_replace($marker, '', $body);
    } else {
        $body = preg_replace($marker, '$1', $body);
    }
@endphp

<{{ $tag }}
    @if ($dismissible)
        {{-- Vor dem Ausblenden geht der Fokus zum nächsten Bedienelement nach dem Hinweis (sonst zum vorherigen), nicht auf body (Befund C1-14) --}}
        x-data="{
            shown: true,
            dismiss() {
                const items = [...document.querySelectorAll('a[href], button, input, select, textarea, [tabindex]')]
                    .filter((item) => ! this.$root.contains(item) && item.tabIndex >= 0 && ! item.disabled && item.getClientRects().length);
                const next = items.find((item) => this.$root.compareDocumentPosition(item) & Node.DOCUMENT_POSITION_FOLLOWING)
                    ?? items.findLast((item) => this.$root.compareDocumentPosition(item) & Node.DOCUMENT_POSITION_PRECEDING);
                this.shown = false;
                next?.focus();
            },
        }"
        x-show="shown"
    @endif
    @if ($role) role="{{ $role }}" @endif
    {{ $attributes->class(['milled-alert', "milled-alert--{$variant}", "milled-alert--{$appearance}" => $appearance !== 'box']) }}
>
    @if ($iconName)
        @if ($appearance === 'card')
            <span class="milled-alert__icon"><milled:icon :name="$iconName" /></span>
        @else
            <milled:icon :name="$iconName" class="milled-alert__icon" />
        @endif
    @endif
    <div class="milled-alert__body">
        @if ($title)<p class="milled-alert__title">{{ $title }}</p>@endif
        @if (trim($body) !== '')<div class="milled-alert__text">{!! $body !!}</div>@endif
    </div>
    @if ($dismissible)
        <milled:close-button label="{{ __('milled::milled.common.dismiss_alert') }}" x-on:click="dismiss()" />
    @endif
    @if ($footer !== '')
        {!! $footer !!}
    @endif
</{{ $tag }}>

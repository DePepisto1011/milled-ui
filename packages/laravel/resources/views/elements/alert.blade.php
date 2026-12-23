{{--
    Milled – Alert (Hinweisbox: Box, Balken oder Karte)

    Eine Komponente für alle Hinweise im Text und in der Oberfläche. Callout (Balken) und Alert-Card (Karte) sind Darstellungen
    dieser Komponente (variant), kein eigenes Bauteil mehr. Der Toast (kurze Meldung) hat dieselbe Optik.

    Props:
      tone         neutral | info | accent | success | warning | danger (Standard: info; accent = Akzentfarbe, z. B. für "Neu" oder eine Aktion;
                   neutral = ohne Statusfarbe, für sachliche Hinweise).
                   Aliase: note = info, tip = success (mit Funken-Symbol im Balken)
      title        Überschrift
      variant      box | bar | card (Standard: box)
                   box = getönte Box mit Rand (Meldungen in der Oberfläche)
                   bar = Balken links, ohne Kasten (Hinweise in Texten und Dokumentation, ohne Live-Region)
                   card = Karte mit Schatten und rundem Symbol (Hinweis mit Aktionen, z. B. im Dashboard)
                   Veraltet: ein Ton in variant (variant="warning") gilt noch eine Minor-Version als tone
      appearance   veraltet, alter Name für variant (gilt noch eine Minor-Version)
      dismissible  true = mit Schließen-Knopf (nicht bei bar); nach dem Schließen springt der Fokus zum nächsten Bedienelement,
                   und der Hinweis löst das Ereignis milled-alert-dismissed aus (bubbelt; z. B. um das Schließen zu merken)
      icon         Name eines anderen Symbols; false = ohne Symbol
      live         off | polite | assertive | auto: Live-Region für Meldungen, die nachträglich erscheinen (Standard: off).
                   polite = role="status", assertive = role="alert", auto = alert bei warning/danger, sonst status.
                   Ein Hinweis, der schon beim Laden der Seite dasteht, braucht keine Live-Region (nicht bei bar).
    Slots:
      default  Der Text; darin <milled:alert-actions> für Knöpfe unter dem Text
--}}
@props(['tone' => null, 'variant' => null, 'title' => null, 'appearance' => null, 'dismissible' => false, 'icon' => null, 'live' => 'off'])

@php
    // variant ist die Form (box, bar, card). Ein Ton in variant ist der alte Name für tone, appearance der alte für variant (Vertrag 4.4).
    $forms = ['box', 'bar', 'card'];
    $variantGiven = is_string($variant) ? strtolower(trim($variant)) : '';
    if (in_array($variantGiven, $forms, true)) {
        $form = $variantGiven;
        $legacyTone = null;
    } else {
        $legacyTone = $variantGiven !== '' ? $variantGiven : null;
        if (filled($appearance)) {
            \Milled\Props::deprecated('appearance="'.$appearance.'"', 'variant="'.$appearance.'"');
        }
        $form = in_array($appearance, $forms, true) ? $appearance : 'box';
    }

    // Aliase aus dem alten Callout: note = info, tip = success
    $toneAliases = ['note' => 'info', 'tip' => 'success'];
    $toneGiven = is_string($tone) ? strtolower(trim($tone)) : '';
    $given = $toneGiven !== '' ? $toneGiven : (string) $legacyTone;
    $tone = \Milled\Props::toneOr(
        $toneGiven !== '' ? ($toneAliases[$toneGiven] ?? $toneGiven) : null,
        $legacyTone !== null ? ($toneAliases[$legacyTone] ?? $legacyTone) : null,
        'variant',
        'info',
        ['neutral', 'info', 'accent', 'success', 'warning', 'danger'],
    );
    $icons = [
        'box' => ['neutral' => 'information-circle', 'info' => 'information-circle', 'accent' => 'sparkles', 'success' => 'check-circle', 'warning' => 'exclamation-triangle', 'danger' => 'x-circle'],
        'bar' => ['neutral' => 'information-circle', 'info' => 'information-circle', 'accent' => 'megaphone', 'success' => 'check-circle', 'warning' => 'exclamation-triangle', 'danger' => 'exclamation-circle'],
        'card' => ['neutral' => 'information-circle', 'info' => 'information-circle', 'accent' => 'sparkles', 'success' => 'check', 'warning' => 'exclamation-triangle', 'danger' => 'x-mark'],
    ];
    $iconName = $icon === false || $icon === 'false' ? null : ($icon ?: ($given === 'tip' ? 'sparkles' : $icons[$form][$tone]));
    $urgent = in_array($tone, ['warning', 'danger'], true);
    $dismissible = \Milled\Props::bool($dismissible) && $form !== 'bar';
    $tag = $form === 'bar' ? 'aside' : 'div';
    $live = in_array($live, ['off', 'polite', 'assertive', 'auto'], true) ? $live : 'off';
    $role = match (true) {
        $form === 'bar', $live === 'off' => null,
        $live === 'assertive', $live === 'auto' && $urgent => 'alert',
        default => 'status',
    };

    // Karte: alle Aktionen wandern aus dem Text in den Fuß der Karte (volle Breite); in Box und Balken bleiben sie im Text,
    // nur die Marker-Kommentare fallen weg (Befund C1-20)
    $body = (string) $slot;
    $footer = '';
    $marker = '/<!--milled-alert-actions-->(.*?)<!--\/milled-alert-actions-->/s';
    if ($form === 'card' && preg_match_all($marker, $body, $found)) {
        $footer = implode('', $found[1]);
        $body = preg_replace($marker, '', $body);
    } else {
        $body = preg_replace($marker, '$1', $body);
    }
@endphp

<{{ $tag }}
    @if ($dismissible)
        {{-- Vor dem Ausblenden geht der Fokus zum nächsten Bedienelement nach dem Hinweis (sonst zum vorherigen), nicht auf body;
             danach meldet der Hinweis milled-alert-dismissed (bubbelt, Befund C1-14) --}}
        x-data="{
            shown: true,
            dismiss() {
                const items = [...document.querySelectorAll('a[href], button, input, select, textarea, [tabindex]')]
                    .filter((item) => ! this.$root.contains(item) && item.tabIndex >= 0 && ! item.disabled && item.getClientRects().length);
                const next = items.find((item) => this.$root.compareDocumentPosition(item) & Node.DOCUMENT_POSITION_FOLLOWING)
                    ?? items.findLast((item) => this.$root.compareDocumentPosition(item) & Node.DOCUMENT_POSITION_PRECEDING);
                this.shown = false;
                next?.focus();
                this.$root.dispatchEvent(new CustomEvent('milled-alert-dismissed', { bubbles: true, detail: { id: this.$root.id || null } }));
            },
        }"
        x-show="shown"
    @endif
    @if ($role) role="{{ $role }}" @endif
    {{ $attributes->class(['milled-alert', "milled-alert--tone-{$tone}", "milled-alert--{$form}" => $form !== 'box']) }}
>
    @if ($iconName)
        @if ($form === 'card')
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

<?php

namespace Milled;

use Livewire\Livewire;

/**
 * Milled - Einstieg für PHP-Code (Controller, Livewire-Aktionen, Jobs mit Session)
 *
 * Was: Kleine, statische Helfer, mit denen Server-Code die Oberfläche anspricht. Bisher: Meldungen (Toasts).
 * Warum: Eine Meldung soll dort ausgelöst werden, wo etwas passiert (Speichern, Löschen), nicht im Template.
 *        Der Weg zum Browser richtet sich nach dem Aufruf:
 *          - In einer Livewire-Aktion geht ein Browser-Ereignis (milled-toast) an die Seite; sie zeigt die Meldung sofort.
 *          - Sonst (Controller, Weiterleitung) wird die Meldung in der Session vorgemerkt; <milled:toast-container> holt sie
 *            beim Rendern der nächsten Seite ab und zeigt sie einmal.
 */
class Milled
{
    public const TOAST_VARIANTS = ['info', 'success', 'warning', 'danger'];

    /** Schlüssel in der Session für vorgemerkte Meldungen. */
    public const TOAST_SESSION_KEY = 'milled_toasts';

    /**
     * Eine Meldung zeigen.
     *
     * Beispiele:
     *     Milled::toast('Deine Änderungen wurden übernommen.', title: 'Gespeichert', variant: 'success');
     *     return redirect()->route('orders')->with(...); // Milled::toast() vorher aufrufen, die Meldung überlebt die Weiterleitung
     *
     * @param  string  $message  Text der Meldung
     * @param  string|null  $title  fette Überschrift darüber
     * @param  string  $variant  info | success | warning | danger (Standard: info; Unbekanntes wird zu info)
     * @param  int|null  $timeout  Millisekunden bis zum Ausblenden; 0 = bleibt stehen; null = Standard (5 Sekunden)
     */
    public static function toast(string $message, ?string $title = null, string $variant = 'info', ?int $timeout = null): void
    {
        $payload = array_filter([
            'title' => $title,
            'message' => $message,
            'variant' => in_array($variant, self::TOAST_VARIANTS, true) ? $variant : 'info',
            'timeout' => $timeout,
        ], fn ($value) => $value !== null);

        $component = class_exists(Livewire::class) && Livewire::isLivewireRequest() ? Livewire::current() : null;

        if ($component !== null) {
            $component->dispatch('milled-toast', ...$payload);

            return;
        }

        if (function_exists('session') && app()->bound('session')) {
            session()->push(self::TOAST_SESSION_KEY, $payload);
        }
    }

    /**
     * Vorgemerkte Meldungen abholen (und aus der Session entfernen). Das macht <milled:toast-container> selbst.
     *
     * @return list<array<string, mixed>>
     */
    public static function pullToasts(): array
    {
        if (! function_exists('session') || ! app()->bound('session')) {
            return [];
        }

        return array_values((array) session()->pull(self::TOAST_SESSION_KEY, []));
    }
}

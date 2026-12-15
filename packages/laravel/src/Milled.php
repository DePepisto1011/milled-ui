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

    /** Schlüssel in der Session für vorgemerkte Hinweise (Flash). */
    public const ALERT_SESSION_KEY = 'milled_alerts';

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
     * Einen Hinweis an fester Stelle vormerken; <milled:flash /> zeigt ihn beim Rendern der nächsten Seite einmal.
     *
     * Anders als ein Toast bleibt der Hinweis stehen, bis man ihn schließt (z. B. "Dein Konto wurde angelegt" nach dem Formular).
     *
     *     Milled::alert('Das Passwort wurde geändert.', title: 'Gespeichert', variant: 'success');
     *     return redirect()->route('profile');
     *
     * @param  string  $message  Text des Hinweises
     * @param  string|null  $title  Überschrift
     * @param  string  $variant  info | success | warning | danger (Unbekanntes wird zu info)
     * @param  bool  $dismissible  true = mit Schließen-Knopf
     */
    public static function alert(string $message, ?string $title = null, string $variant = 'info', bool $dismissible = true): void
    {
        if (! function_exists('session') || ! app()->bound('session')) {
            return;
        }

        session()->push(self::ALERT_SESSION_KEY, array_filter([
            'title' => $title,
            'message' => $message,
            'variant' => in_array($variant, self::TOAST_VARIANTS, true) ? $variant : 'info',
            'dismissible' => $dismissible,
        ], fn ($value) => $value !== null));
    }

    /**
     * Vorgemerkte Hinweise abholen (und aus der Session entfernen). Das macht <milled:flash /> selbst.
     *
     * @return list<array<string, mixed>>
     */
    public static function pullAlerts(): array
    {
        if (! function_exists('session') || ! app()->bound('session')) {
            return [];
        }

        return array_values((array) session()->pull(self::ALERT_SESSION_KEY, []));
    }

    /**
     * Laravels Seitenzahlen ($users->links()) in Milled darstellen (einmal im AppServiceProvider::boot()).
     * Ohne diesen Aufruf geht es pro Aufruf: $users->links('milled::paginator') bzw. 'milled::paginator-simple'.
     */
    public static function usePagination(): void
    {
        \Illuminate\Pagination\Paginator::defaultView('milled::paginator');
        \Illuminate\Pagination\Paginator::defaultSimpleView('milled::paginator-simple');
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

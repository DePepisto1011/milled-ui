<?php

namespace Milled;

use ArrayObject;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Str;
use Illuminate\View\ComponentAttributeBag;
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
    /** Töne von Toast und Flash-Hinweis (ARCHITECTURE-CONTRACT 4.1); Unbekanntes wird zu info. */
    public const TOAST_TONES = ['neutral', 'info', 'accent', 'success', 'warning', 'danger'];

    /** @deprecated Alter Name; gilt noch eine Minor-Version (Vertrag 4.4). Nutze TOAST_TONES. */
    public const TOAST_VARIANTS = ['info', 'success', 'warning', 'danger'];

    /** Schlüssel in der Session für vorgemerkte Meldungen. */
    public const TOAST_SESSION_KEY = 'milled_toasts';

    /** Schlüssel in der Session für vorgemerkte Hinweise (Flash). */
    public const ALERT_SESSION_KEY = 'milled_alerts';

    /** Container-Schlüssel des ID-Zählers (lebt einen Request lang). */
    private const ID_COUNTER = 'milled.id-counter';

    /**
     * Eine Meldung zeigen.
     *
     * Beispiele:
     *     Milled::toast('Deine Änderungen wurden übernommen.', title: 'Gespeichert', tone: 'success');
     *     return redirect()->route('orders')->with(...); // Milled::toast() vorher aufrufen, die Meldung überlebt die Weiterleitung
     *
     * @param  string  $message  Text der Meldung
     * @param  string|null  $title  fette Überschrift darüber
     * @param  string|null  $tone  neutral | info | accent | success | warning | danger (Standard: info; Unbekanntes wird zu info)
     * @param  int|null  $timeout  Millisekunden bis zum Ausblenden; 0 = bleibt stehen; null = Standard (5 Sekunden)
     * @param  string|null  $variant  veraltet, alter Name für tone (gilt noch eine Minor-Version, Vertrag 4.4)
     */
    public static function toast(string $message, ?string $title = null, ?string $tone = null, ?int $timeout = null, ?string $variant = null): void
    {
        $payload = array_filter([
            'title' => $title,
            'message' => $message,
            'tone' => self::messageTone($tone, $variant),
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
     *     Milled::alert('Das Passwort wurde geändert.', title: 'Gespeichert', tone: 'success');
     *     return redirect()->route('profile');
     *
     * @param  string  $message  Text des Hinweises
     * @param  string|null  $title  Überschrift
     * @param  string|null  $tone  neutral | info | accent | success | warning | danger (Standard: info; Unbekanntes wird zu info)
     * @param  bool  $dismissible  true = mit Schließen-Knopf
     * @param  string|null  $variant  veraltet, alter Name für tone (gilt noch eine Minor-Version, Vertrag 4.4)
     */
    public static function alert(string $message, ?string $title = null, ?string $tone = null, bool $dismissible = true, ?string $variant = null): void
    {
        if (! function_exists('session') || ! app()->bound('session')) {
            return;
        }

        session()->push(self::ALERT_SESSION_KEY, array_filter([
            'title' => $title,
            'message' => $message,
            'tone' => self::messageTone($tone, $variant),
            'dismissible' => $dismissible,
        ], fn ($value) => $value !== null));
    }

    /**
     * Ton einer Meldung aus tone oder dem alten Namen variant lesen (tone gewinnt). Liest auch alte Payloads
     * (Session-Einträge mit variant aus einer früheren Version), deshalb öffentlich: toast-container und flash nutzen es.
     *
     * @param  array<string, mixed>|null  $payload  vorgemerkte Meldung; dann werden tone und variant daraus gelesen
     */
    public static function messageTone(mixed $tone = null, mixed $variant = null, ?array $payload = null): string
    {
        if ($payload !== null) {
            $tone = $payload['tone'] ?? null;
            $variant = $payload['variant'] ?? null;
        }

        return Props::toneOr($tone, $variant, 'variant', 'info', self::TOAST_TONES);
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
     * Stabile ID für eine Komponenten-Instanz (ARCHITECTURE-CONTRACT 5, Audit A-11).
     *
     * Reihenfolge: ausdrücklich übergebene ID, id-Attribut, wire:key, sonst ein Zähler. Der Zähler läuft pro Request und
     * innerhalb einer Livewire-Komponente pro Komponente: So erzeugt ein Livewire-Update dieselben IDs wie das erste Rendern,
     * und aria-controls / aria-labelledby zeigen nach dem Morph weiter auf das richtige Element. uniqid() tat das nicht.
     *
     * @param  string  $prefix  Komponentenname, z. B. "tabs" oder "select-menu"
     */
    public static function id(string $prefix, ?ComponentAttributeBag $attributes = null, ?string $explicit = null): string
    {
        foreach ([$explicit, $attributes?->get('id'), $attributes?->get('wire:key')] as $candidate) {
            if (is_scalar($candidate) && trim((string) $candidate) !== '') {
                return $candidate === $attributes?->get('wire:key')
                    ? 'milled-'.$prefix.'-'.Str::slug((string) $candidate)
                    : (string) $candidate;
            }
        }

        $scope = 'page';

        if (class_exists(Livewire::class)) {
            // Außerhalb einer Komponente liefert current() false (leerer Stapel)
            $component = Livewire::current();
            $scope = is_object($component) && method_exists($component, 'getId') ? $component->getId() : 'page';
        }

        if (! app()->bound(self::ID_COUNTER)) {
            app()->instance(self::ID_COUNTER, new ArrayObject);
        }

        $counter = app(self::ID_COUNTER);
        $key = $scope.'|'.$prefix;
        $counter[$key] = ($counter[$key] ?? 0) + 1;

        return 'milled-'.$prefix.'-'.($scope === 'page' ? '' : Str::lower(substr($scope, 0, 8)).'-').$counter[$key];
    }

    /**
     * Setzt die ID-Zählung einer Livewire-Komponente zurück. Der Service-Provider ruft das vor jedem Rendern einer
     * Komponente auf, damit jedes Rendern (auch zweimal im selben Prozess, z. B. in Tests) dieselben IDs vergibt.
     */
    public static function resetIds(string $scope): void
    {
        if (! app()->bound(self::ID_COUNTER)) {
            return;
        }

        $counter = app(self::ID_COUNTER);

        foreach (array_keys($counter->getArrayCopy()) as $key) {
            if (str_starts_with($key, $scope.'|')) {
                unset($counter[$key]);
            }
        }
    }

    /**
     * Laravels Seitenzahlen ($users->links()) in Milled darstellen (einmal im AppServiceProvider::boot()).
     * Ohne diesen Aufruf geht es pro Aufruf: $users->links('milled::paginator') bzw. 'milled::paginator-simple'.
     */
    public static function usePagination(): void
    {
        Paginator::defaultView('milled::paginator');
        Paginator::defaultSimpleView('milled::paginator-simple');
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

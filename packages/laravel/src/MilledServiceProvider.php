<?php

namespace Milled;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Milled\Autocomplete\Source;
use Milled\Console\InstallCommand;
use Milled\Console\WarmCommand;

/**
 * Milled - ServiceProvider (Laravel entdeckt ihn selbst, kein Eintrag in der App nötig)
 *
 * Was er tut:
 *   1. Blade-Komponenten aus allen Ordnern von Components::paths() unter dem Präfix "milled" anmelden.
 *   2. Kurze Schreibweise <milled:button> erlauben: Vor dem Kompilieren wird sie in <x-milled::button> umgeschrieben
 *      (auch schließende Tags). Beide Schreibweisen funktionieren; Slots bleiben <x-slot:name>.
 *      Unberührt bleiben @php … @endphp, @php(…), @verbatim … @endverbatim und <?php … ?>: Dort steht Text (z. B. Code-Beispiele),
 *      keine Komponenten. Außerhalb davon Code-Beispiele maskiert schreiben (&lt;milled:…).
 *   3. Texte (Deutsch und Englisch) unter __('milled::milled.…') anmelden; die Sprache folgt der App (app.locale).
 *      Eigene Anpassungen: lang/vendor/milled/{de,en}/milled.php in der App (nur die geänderten Schlüssel);
 *      mit "php artisan vendor:publish --tag=milled-lang" legt Laravel eine Kopie dorthin.
 *   4. Die Komponenten für "php artisan view:cache" als Ansichten-Pfad "milled-views" anmelden (Vorkompilieren), dazu die Ansichten milled::paginator und milled::paginator-simple für Laravels links() anmelden.
 *   5. Die Befehle php artisan milled:install und milled:warm anmelden (richtet CSS, JavaScript, Icon-Preset, Preset im <head> und Toasts ein).
 *
 * Damit die Preset-Option "Icons" greift, sagt die App, woher der Preset-Code kommt (z. B. in AppServiceProvider::boot):
 *     \Milled\Icons::presetUsing(fn () => request()->cookie('milled_preset'));
 */
class MilledServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Route::milledAutocomplete('/orte', $quelle): JSON-Vorschläge für <milled:autocomplete filter="remote" url="/orte">
        Router::macro('milledAutocomplete', function (string $uri, Source|Closure $source, int $minChars = 1) {
            return $this->get($uri, function (Request $request) use ($source, $minChars) {
                $text = mb_substr(trim((string) $request->query('q', '')), 0, 100);
                $quelle = $source instanceof Closure ? Source::using($source) : $source;

                return response()->json(mb_strlen($text) < $minChars ? [] : $quelle->options($text));
            });
        });

        // Route::milledLocale('/sprache'): POST mit "locale" (aus <milled:language-switcher>) merkt die Sprache in einem Cookie
        // (ein Jahr) und führt zur Seite davor zurück. Erlaubt sind nur die Sprachen aus config('milled.locales') (Standard de, en);
        // zurück geht es nur auf eine Adresse derselben Website. Die Middleware Milled\Http\Middleware\SetLocale liest das Cookie.
        Router::macro('milledLocale', function (string $uri = 'sprache') {
            return $this->post($uri, function (Request $request) {
                $locale = Locale::valid($request->input('locale'));

                abort_if($locale === null, 422, 'Unbekannte Sprache.');

                $previous = url()->previous();
                $sameSite = parse_url($previous, PHP_URL_HOST) === $request->getHost();

                return redirect()->to($sameSite ? $previous : url('/'))->withCookie(cookie(Locale::COOKIE, $locale, 60 * 24 * 365));
            })->name('milled.locale');
        });

        // Stabile IDs (Milled::id): vor jedem Rendern einer Livewire-Komponente zählt sie wieder von vorn
        if (class_exists(\Livewire\Livewire::class)) {
            \Livewire\Livewire::listen('render', function ($component): void {
                Milled::resetIds($component->getId());
            });
        }

        if ($this->app->runningInConsole()) {
            $this->commands([InstallCommand::class, WarmCommand::class]);
        }

        $this->loadTranslationsFrom(dirname(__DIR__).'/lang', 'milled');

        // Die Komponenten zusätzlich als Ansichten-Pfad anmelden (eigener Name, kein Eingriff in <x-milled::…>): Nur so kennt
        // "php artisan view:cache" sie und kompiliert sie vorab, statt bei der ersten Anfrage nach view:clear (langsam, unter Windows
        // mit parallelen Anfragen sogar mit Abbruch). Auch optimize und deploy-Skripte profitieren davon.
        $this->loadViewsFrom(dirname(__DIR__).'/resources/views', 'milled-views');

        // Seitenzahlen für $paginator->links('milled::paginator') (eigener Ordner, damit kein Name mit einer Komponente kollidiert)
        $this->loadViewsFrom(dirname(__DIR__).'/resources/pagination', 'milled');

        $this->publishes([dirname(__DIR__).'/lang' => $this->app->langPath('vendor/milled')], 'milled-lang');

        foreach (Components::paths() as $path) {
            Blade::anonymousComponentPath($path, 'milled');
        }

        // Muss vor dem Übersetzen der Komponenten-Tags laufen (Blade::precompiler käme zu spät).
        // Teilt die Vorlage in geschützte Bereiche (PHP-Blöcke, @verbatim) und den Rest; nur der Rest wird umgeschrieben.
        Blade::prepareStringsForCompilationUsing(function (string $template): string {
            $parts = preg_split('/(@verbatim.*?@endverbatim|@php(?!\s*\().*?@endphp|@php\s*\((?:[^()]++|\((?:[^()]++|\([^()]*\))*\))*\)|<\?php.*?\?>)/s', $template, -1, PREG_SPLIT_DELIM_CAPTURE);

            foreach ($parts as $index => $part) {
                // Ungerade Indizes sind die geschützten Bereiche (dank PREG_SPLIT_DELIM_CAPTURE)
                if ($index % 2 === 0) {
                    $parts[$index] = preg_replace('/<(\/?)milled:([a-zA-Z0-9][\w.-]*)(?=[\s>\/])/', '<$1x-milled::$2', $part);
                }
            }

            return implode('', $parts);
        });
    }
}

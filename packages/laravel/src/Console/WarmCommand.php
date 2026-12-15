<?php

namespace Milled\Console;

use Illuminate\Console\Command;
use Illuminate\Contracts\View\View;
use Illuminate\View\Compilers\CompilerInterface;
use Milled\Components;
use SplFileInfo;
use Symfony\Component\Finder\Finder;
use Throwable;

/**
 * Milled - php artisan milled:warm
 *
 * Was: Kompiliert alle Blade-Vorlagen der App und die Komponenten von Milled vorab, damit die erste Seite nach "php artisan view:clear"
 *      nicht minutenlang kompiliert (und unter Windows mit parallelen Anfragen nicht mit "Zugriff verweigert" abbricht).
 * Warum: Laravels eigenes "view:cache" benutzt dafür die Pfade des Dateisystems; beim Laden einer Seite bildet der View-Finder den Pfad aber
 *        anders (unter Windows mit gemischten Trennzeichen, z. B. components\\table/table.blade.php). Der Zwischenspeicher ist nach dem Hash
 *        dieses Pfads benannt, deshalb trifft die Seite die vorkompilierten Dateien dort nie. Dieser Befehl bildet die Pfade wie der Finder
 *        und die Anmeldung der Komponenten, also genau so, wie sie später gesucht werden. Auf Linux gilt das auch für "view:cache";
 *        dort genügt es, nach dem Ausrollen "php artisan view:cache" laufen zu lassen.
 *
 * Tipp für die Entwicklung: in AppServiceProvider::boot() nach jedem "view:clear" automatisch aufwärmen:
 *     Event::listen(CommandFinished::class, fn ($event) => $event->command === 'view:clear' && Artisan::call('milled:warm'));
 */
class WarmCommand extends Command
{
    protected $signature = 'milled:warm';

    protected $description = 'Kompiliert alle Blade-Vorlagen und Milled-Komponenten vorab (erste Seite nach view:clear wird nicht langsam)';

    public function handle(): int
    {
        $compiler = $this->laravel->make('blade.compiler');
        $done = 0;
        $skipped = 0;
        $failed = [];

        foreach ($this->paths() as $path) {
            try {
                if ($compiler->isExpired($path)) {
                    $compiler->compile($path);
                    $done++;
                } else {
                    $skipped++;
                }
            } catch (Throwable $exception) {
                $failed[$path] = $exception->getMessage();
            }
        }

        $this->components->info("Vorkompiliert: {$done} Vorlagen ({$skipped} waren schon aktuell).");
        foreach ($failed as $path => $message) {
            $this->components->warn($path.': '.$message);
        }

        return self::SUCCESS;
    }

    /**
     * Alle Vorlagen mit dem Pfad, unter dem sie später gesucht werden.
     *
     * @return list<string>
     */
    public function paths(): array
    {
        $paths = [];

        // Komponenten von Milled: jeder angemeldete Ordner für sich (nicht rekursiv), der Pfad entsteht wie bei Blade::anonymousComponentPath
        foreach (Components::paths() as $directory) {
            foreach (glob($directory.'/*.blade.php') ?: [] as $file) {
                $paths[] = $directory.'/'.basename($file);
            }
        }

        // Ansichten der App (und weitere Ordner aus config('view.paths')): Ordner wie konfiguriert, darunter Unterordner mit /
        foreach ((array) config('view.paths') as $root) {
            if (! is_dir($root)) {
                continue;
            }

            /** @var SplFileInfo $file */
            foreach (Finder::create()->files()->in($root)->name('*.blade.php') as $file) {
                $paths[] = rtrim($root, '/\\').'/'.str_replace('\\', '/', $file->getRelativePathname());
            }
        }

        return array_values(array_unique($paths));
    }
}

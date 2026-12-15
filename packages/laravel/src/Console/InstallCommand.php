<?php

namespace Milled\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Milled\Install\Patcher;

/**
 * Milled - php artisan milled:install
 *
 * Was: Zeigt, was in dieser App für Milled schon eingerichtet ist, und trägt nur das Fehlende ein: CSS (Import und @source),
 *      JavaScript (Alpine-Plugin), das Icon-Set des Presets, das Preset im <head> und den Toast-Container in den Layouts.
 * Warum: Komponenten und Texte meldet der ServiceProvider von milled/laravel selbst an, dafür ist nichts nötig. Vor jeder Änderung
 *        wird gefragt (mit --force nicht); mit --dry-run wird nichts geschrieben. Die Pakete selbst installiert man vorher:
 *        composer require milled/laravel  und  npm install @milled/ui
 */
class InstallCommand extends Command
{
    protected $signature = 'milled:install
                            {--preset= : Preset-Code von der Preset-Seite (Standard: default)}
                            {--dry-run : Nur zeigen, was geändert würde}
                            {--force : Ohne Rückfragen eintragen}';

    protected $description = 'Richtet Milled in dieser App ein (CSS, JavaScript, Icon-Preset, Preset im <head>, Toasts)';

    /** @var array<string, string> */
    protected array $summary = [];

    public function handle(): int
    {
        $before = Patcher::checkSetup($this->state());

        $this->components->info('Milled: Status');
        $this->printChecks($before);

        $missing = count(array_filter($before, fn (array $check) => ! $check['ok']));
        if ($missing === 0) {
            $this->components->info('Alles eingerichtet, es gibt nichts zu tun.');

            return self::SUCCESS;
        }

        $preset = $this->choosePreset();
        $isMissing = fn (string $start): bool => count(array_filter($before, fn (array $check) => str_starts_with($check['label'], $start) && ! $check['ok'])) > 0;
        $views = $this->views();

        if ($isMissing('CSS')) {
            $this->apply('resources/css/app.css', fn (string $css) => Patcher::patchCss($css, $this->viewsPathFromCss()));
        }

        if ($isMissing('Alpine')) {
            $this->components->warn('Alpine.js fehlt (Milled braucht es, Livewire ist nicht installiert): npm install alpinejs');
        }

        if ($isMissing('JavaScript')) {
            $this->apply('resources/js/app.js', fn (string $js) => Patcher::patchJs($js, $this->hasLivewire()));
        }

        if ($isMissing('Icons')) {
            $code = Patcher::presetCodeFromViews($views) ?? $preset;
            $this->apply('app/Providers/AppServiceProvider.php', fn (string $php) => Patcher::patchIconPreset($php, $code));
        }

        if ($isMissing('Preset')) {
            $heads = Patcher::headViews($views);
            if ($heads === []) {
                $this->components->warn('Keine View mit @vite gefunden: Preset bitte selbst in den <head> setzen: <milled:preset code="'.$preset.'" />');
            }
            foreach ($heads as $head) {
                $this->apply($head['file'], fn (string $html) => Patcher::patchHead($html, $preset));
            }
        }

        if ($isMissing('Toasts')) {
            foreach (Patcher::toastTargets($views) as $target) {
                $this->apply($target['file'], fn (string $html) => Patcher::patchToasts($html));
            }
        }

        $this->newLine();
        $this->components->info('Zusammenfassung');
        foreach ($this->summary as $file => $state) {
            $this->components->twoColumnDetail($file, $state);
        }

        if (! $this->option('dry-run')) {
            $this->newLine();
            $this->components->info('Status danach');
            $this->printChecks(Patcher::checkSetup($this->state()));
            $this->components->info('Fertig. Jetzt npm run dev (oder npm run build) starten; danach steht z. B. <milled:button> bereit.');
        }

        return self::SUCCESS;
    }

    /**
     * Eine Datei lesen, durch $patch schicken und, wenn es etwas zu ändern gibt, nach Rückfrage schreiben.
     */
    protected function apply(string $relative, callable $patch): void
    {
        $file = base_path($relative);
        if (! is_file($file)) {
            $this->summary[$relative] = 'Datei fehlt, bitte selbst eintragen';

            return;
        }

        $next = $patch((string) file_get_contents($file));
        if ($next === null) {
            $this->summary[$relative] = 'nichts zu tun oder Stelle nicht gefunden';

            return;
        }

        if ($this->option('dry-run')) {
            $this->summary[$relative] = 'würde eingetragen';

            return;
        }

        if (! $this->option('force') && ! $this->components->confirm("{$relative} ändern?", true)) {
            $this->summary[$relative] = 'übersprungen';

            return;
        }

        file_put_contents($file, $next);
        $this->summary[$relative] = 'eingetragen';
    }

    protected function choosePreset(): string
    {
        $preset = (string) ($this->option('preset') ?? '');

        if ($preset === '' && ! $this->option('force') && ! $this->option('dry-run') && $this->input->isInteractive()) {
            $preset = trim((string) $this->ask('Preset-Code von der Preset-Seite (Enter = Standard "default")', 'default'));
        }

        $preset = $preset === '' ? 'default' : $preset;
        if (! Patcher::isPresetCode($preset)) {
            $this->components->warn("\"{$preset}\" ist kein gültiger Preset-Code, es gilt der Standard.");
            $preset = 'default';
        }

        return $preset;
    }

    /**
     * @param  list<array{label: string, ok: bool, hint: string}>  $checks
     */
    protected function printChecks(array $checks): void
    {
        foreach ($checks as $check) {
            $this->components->twoColumnDetail($check['label'], $check['ok'] ? '<fg=green>ok</>' : '<fg=yellow>fehlt</> '.$check['hint']);
        }
    }

    /**
     * @return array{installed: bool, css: ?string, js: ?string, provider: ?string, views: list<array{file: string, content: string}>, livewire: bool, alpine: bool}
     */
    protected function state(): array
    {
        $package = is_file(base_path('package.json')) ? (json_decode((string) file_get_contents(base_path('package.json')), true) ?: []) : [];
        $read = fn (string $relative): ?string => is_file(base_path($relative)) ? (string) file_get_contents(base_path($relative)) : null;

        return [
            'installed' => is_file(base_path('node_modules/@milled/ui/package.json')),
            'css' => $read('resources/css/app.css'),
            'js' => $read('resources/js/app.js'),
            'provider' => $read('app/Providers/AppServiceProvider.php'),
            'views' => $this->views(),
            'livewire' => $this->hasLivewire(),
            'alpine' => isset($package['dependencies']['alpinejs']) || isset($package['devDependencies']['alpinejs']) || is_dir(base_path('node_modules/alpinejs')),
        ];
    }

    protected function hasLivewire(): bool
    {
        return class_exists(\Livewire\Livewire::class);
    }

    /**
     * Alle Blade-Views der App mit Pfad (relativ zum Projekt) und Inhalt.
     *
     * @return list<array{file: string, content: string}>
     */
    protected function views(): array
    {
        $directory = base_path('resources/views');
        if (! is_dir($directory)) {
            return [];
        }

        $views = [];
        foreach (File::allFiles($directory) as $file) {
            if (str_ends_with($file->getFilename(), '.blade.php')) {
                $views[] = ['file' => 'resources/views/'.str_replace('\\', '/', $file->getRelativePathname()), 'content' => (string) file_get_contents($file->getPathname())];
            }
        }

        return $views;
    }

    /** Pfad zu den Blade-Komponenten von milled/laravel, von resources/css/ aus gesehen. */
    protected function viewsPathFromCss(): string
    {
        return '../../vendor/milled/laravel/resources/views';
    }
}

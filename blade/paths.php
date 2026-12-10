<?php

/*
 * Milled – Ordner der Blade-Komponenten
 *
 * Was: Liefert alle Ordner, die als <x-milled::…> registriert werden müssen.
 * Warum: Die Komponenten liegen nach Art sortiert in elements/ (Grundbausteine), components/ (zusammengesetzte Teile)
 *        und layout/ (Seitengerüst); Teile, die zusammengehören, haben einen eigenen Unterordner (z. B. components/table/).
 *        Die Namen bleiben trotzdem kurz: <x-milled::table-filter>, nicht <x-milled::components.table.table-filter>.
 *
 * Einbinden (z. B. in AppServiceProvider::boot):
 *     foreach (require base_path('milled/blade/paths.php') as $path) {
 *         Blade::anonymousComponentPath($path, 'milled');
 *     }
 *
 * Der Ordner elements/icon/ wird bewusst nicht registriert: Icons heißen <x-milled::icon.name>.
 */
$paths = [];

foreach (['elements', 'components', 'layout'] as $category) {
    $paths[] = __DIR__.'/'.$category;

    foreach (glob(__DIR__.'/'.$category.'/*', GLOB_ONLYDIR) as $directory) {
        if (basename($directory) !== 'icon') {
            $paths[] = $directory;
        }
    }
}

return $paths;

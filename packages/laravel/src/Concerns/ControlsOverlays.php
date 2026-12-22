<?php

namespace Milled\Concerns;

/**
 * Milled - Overlays aus PHP öffnen und schließen (für Livewire-Komponenten)
 *
 * Was: Sendet an den Browser die Ereignisse milled-open und milled-close mit dem Namen des Overlays. Modal, Drawer, Suche und
 *      Befehlspalette hören darauf, dieselben Ereignisse lösen <milled:modal-trigger>, <milled:drawer-trigger>,
 *      <milled:search-trigger> und <milled:command-trigger> aus (Schließen: <milled:modal-close>, <milled:drawer-close>).
 * Wofür: Nach dem Speichern ein Modal schließen, nach einer Aktion einen Drawer öffnen, ohne eigenes JavaScript.
 *
 * Nutzung in einer Livewire-Komponente:
 *     use \Milled\Concerns\ControlsOverlays;
 *
 *     public function save(): void
 *     {
 *         // … speichern …
 *         $this->closeOverlay('projekt-neu');
 *     }
 *
 * Ohne Trait geht es genauso: $this->dispatch('milled-open', name: 'warenkorb');
 */
trait ControlsOverlays
{
    /**
     * Öffnet das Modal, den Drawer, die Suche oder die Befehlspalette mit diesem Namen (type: modal | drawer | search | command begrenzt auf eine Art).
     */
    public function openOverlay(string $name, ?string $type = null): void
    {
        $this->dispatch('milled-open', name: $name, type: $type);
    }

    /**
     * Schließt das Overlay mit diesem Namen.
     */
    public function closeOverlay(string $name, ?string $type = null): void
    {
        $this->dispatch('milled-close', name: $name, type: $type);
    }
}

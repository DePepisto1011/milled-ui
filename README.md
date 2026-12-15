# Milled

Eigenständiges UI-Kit für **Tailwind CSS v4**, **Alpine.js** und **Laravel/Livewire**.
Milled hat keine Abhängigkeit zu Flux UI oder anderen Komponentenbibliotheken. Alles ist selbst gebaut:
CSS, kleine Alpine-Komponenten und Blade-Komponenten.

- Hell (Frost) und Dunkel (Graphite) mit einer einzigen Variablen-Quelle
- 100 % deutsche Kommentare im Code
- Tastatursteuerung und ARIA-Rollen in allen interaktiven Komponenten
- Funktioniert mit Livewire (`wire:model`, Ereignisse) und ohne
- Über 90 Komponenten: Buttons, Menüs, Formulare, Kalender, Editor, Modals, Tabellen, Charts, Kanban und fertige Seitenbausteine

Die Dokumentation mit allen Variationen läuft im Host-Projekt unter `/dashboard/docs` (eine Seite je Komponente).
Planung und Stand: [`doc/phasenplan.md`](./doc/phasenplan.md) und [`MEMORY.md`](./MEMORY.md).

## Voraussetzungen

- Node.js 20 oder neuer
- Laravel 11 oder neuer (für die Blade-Komponenten)
- `tailwindcss` ^4 und `alpinejs` ^3 (Livewire 3/4 bringt Alpine bereits mit)

## Aufbau: zwei Pakete in einem Repository

| Paket | Ordner | Inhalt |
|---|---|---|
| **@milled/ui** (npm) | `packages/ui` | Der Kern: CSS, Design-Tokens, Presets, Icons (SVG) und das Alpine-Verhalten. Ohne PHP, ohne Framework-Bindung. |
| **milled/laravel** (Composer) | `packages/laravel` | Die Laravel-Schicht: Blade-Komponenten, Sprachdateien, ServiceProvider, die Klassen `Milled\Icons`, `Milled\Markdown` und weitere PHP-Klassen. |

Die Website mit Dokumentation (das Demo-Projekt) liegt in einem eigenen Repository und bindet beide Pakete per Pfad ein.

## Installation in einem Laravel-Projekt

**1. Pakete einbinden:**

```bash
composer require milled/laravel      # Blade-Komponenten, Texte, PHP-Klassen (Laravel entdeckt den ServiceProvider selbst)
npm install @milled/ui               # CSS, Tokens, Icons, Alpine-Verhalten
```

Während der Entwicklung zeigen beide auf die Ordner dieses Repositorys: in `composer.json` ein Pfad-Repository
(`{"type": "path", "url": "milled/packages/laravel"}`), in `package.json` `"@milled/ui": "file:milled/packages/ui"`.

**2. CSS** in `resources/css/app.css`:

```css
@import 'tailwindcss';
@import '@milled/ui/css';

/* Tailwind durchsucht vendor nicht von selbst: die Blade-Komponenten von Milled angeben */
@source '../../vendor/milled/laravel/resources/views';

/* Nur nötig, wenn du Tailwind-Klassen (z. B. bg-milled-surface) in deinen Views benutzt:
   Tailwind muss wissen, wo es danach suchen soll. */
@source '../views';
```

**3. JavaScript** in `resources/js/app.js` (Livewire startet Alpine selbst, wir hängen uns vorher ein):

```js
import milled from '@milled/ui/js';

document.addEventListener('alpine:init', () => {
    window.Alpine.plugin(milled);
});
```

Ohne Livewire startest du Alpine selbst:

```js
import Alpine from 'alpinejs';
import milled from '@milled/ui/js';

Alpine.plugin(milled);
window.Alpine = Alpine;
Alpine.start();
```

**4. Fertig:** Der ServiceProvider von `milled/laravel` meldet die Komponenten und Texte an; ein Eintrag im
`AppServiceProvider` ist nicht nötig. Alle Komponenten stehen in der kurzen Schreibweise `<milled:name>` bereit; die lange Form
`<x-milled::name>` funktioniert ebenso. Slots schreibt man wie gewohnt als `<x-slot:name>`. Hinweis: Die kurze Schreibweise
wird vor dem Kompilieren umgeschrieben; Code-Beispiele außerhalb von `@php`/`@verbatim` deshalb maskiert schreiben (`&lt;milled:…`).

```blade
<milled:button variant="primary">Speichern</milled:button>
<milled:field label="E-Mail" for="mail">
    <milled:input id="mail" type="email" wire:model="email" />
</milled:field>
```

Für Meldungen einmal im Layout einbauen: `<milled:toast-container />`.

> `php artisan milled:install` zeigt den Status und trägt nur Fehlendes ein (`--preset=`, `--dry-run`, `--force`).

> Die Komponenten funktionieren auch ohne Blade: Die CSS-Klassen (`milled-btn`, `milled-input` …) lassen sich direkt auf HTML-Elemente setzen.

## Sprache (Deutsch und Englisch)

Die festen Texte der Komponenten (z. B. „Schließen“, Beschriftungen für Screenreader, Fehlermeldungen beim Upload)
gibt es auf Deutsch und Englisch. Blade-Komponenten folgen der Sprache der App (`APP_LOCALE` bzw. `app()->setLocale()`),
Meldungen im JavaScript sowie die Ländernamen im Telefonfeld folgen `<html lang="…">`. Kalender, Date- und Time-Picker
nehmen ohne `locale`-Prop ebenfalls die Sprache der App. Andere Sprachen fallen auf Englisch zurück.

Eigene Texte: in der App `lang/vendor/milled/de/milled.php` (bzw. `en/`) anlegen und nur die geänderten Schlüssel
eintragen; die Schlüssel stehen in [`lang/de/milled.php`](./lang/de/milled.php).

## Icons

`<milled:icon name="trash" />` zeigt ein Icon; Größe und Farbe kommen über Klassen (`class="size-5 text-milled-muted"`).
Mitgeliefert sind alle Heroicons (324 Motive) in vier Varianten (`variant="outline|solid|mini|micro"`) sowie von
Tabler (MIT) und Lucide (ISC) die Gegenstücke zu allen Heroicons-Namen.

- **Icon-Set im Preset:** Die Preset-Option „Icons“ (Code-Anhang `i1` = Tabler, `i2` = Lucide) stellt alle Icons der
  App um, auch die in Komponenten. Dazu der App sagen, woher der Preset-Code kommt (z. B. in `AppServiceProvider::boot`):
  `\Milled\Icons::presetUsing(fn () => request()->cookie('milled_preset'));`
- **Einzelnes Icon aus einem Set:** `set="tabler"` oder mit Präfix und dem eigenen Namen des Sets, z. B.
  `name="tabler:brand-github"`. Nicht mitgelieferte Icons sucht Milled in `node_modules` der App
  (`npm install @tabler/icons` bzw. `lucide-static`).
- **Strichstärke:** `stroke="1.5"` gleicht Tabler/Lucide (2) an Heroicons an.
- Neu erzeugen: `npm run build:icons` (Zuordnung in `icons/map.json`).

## Design anpassen

Alle Werte stehen zentral in [`src/theme.css`](./src/theme.css) (Farben, Radien, Schatten, Schriften).
Zum Beispiel eine andere Primärfarbe in deiner `app.css`, nach dem Import von Milled:

```css
@theme {
    --color-milled-primary: #16a34a;
    --color-milled-primary-hover: #15803d;
}
```

**Dunkelmodus:** Er greift automatisch, sobald ein Elternelement die Klasse `dark` trägt (wie bei Tailwind üblich).
Für einen einzelnen Bereich: `class="milled-dark"` oder `data-milled-theme="dark"`. Hell erzwingen: `milled-light` / `data-milled-theme="light"`.

**Schriften:** Inter und JetBrains Mono werden nicht mitgeliefert (System-Schriften als Rückfall). Binde sie in deinem Projekt ein, wenn du sie nutzen willst.

## Komponenten (Auswahl)

| Bereich | Komponenten |
|---|---|
| Actions & Menüs | Button, Button-Gruppe, Dropdown, Context-Menu, Command-Palette |
| Formulare | Field, Input, Textarea, Select, Select Menu, Autocomplete, Checkbox, Radio, Switch, Slider, OTP |
| Pro-Inputs | Calendar, Date Picker, Time Picker, Editor, File Upload |
| Layout & Navigation | Card, Modal, Drawer, Tabs, Accordion, Breadcrumbs, Sidebar, Navbar, Pagination, Popover, Separator |
| Feedback & Daten | Badge, Alert, Toast, Tooltip, Avatar, Table, Skeleton, Progress |
| Charts & Kanban | Chart (Linie, Fläche, Balken, Sparkline, Halftone), Kanban, Sortable |
| Seitenbausteine | Hero, Feature Grid, Logo Bar, Stats Bar, CTA Banner, Site Header, Footer, Pricing, Testimonial, FAQ, Comparison Table, Team Card |
| Dashboard & Muster | Stat Card, Activity Feed, Status List, Timeline, Progress Card, Empty State, Alert Card, Login Card, Newsletter, Contact Form, Settings Section, Stepper |
| Inhalt | Article Card, Media Card, Code Block, Callout, Page Header |
| Grundlagen | Icons (Heroicons), Theme & Tokens |

Jede Komponente hat am Anfang ihrer Datei (z. B. `packages/laravel/resources/views/components/table/table-filter.blade.php`) einen Kommentar mit allen Eigenschaften (Props).
Dieser Kommentar wird in der Doku automatisch unter „Eigenschaften“ angezeigt.

## Wichtige Hinweise

- **Editor:** Der erzeugte HTML-Text ist nicht bereinigt. Bereinige ihn serverseitig, bevor du ihn speicherst oder anzeigst.
- **Tabelle:** Sortieren und Suchen passieren im Browser. Für große Datenmengen serverseitig lösen (z. B. mit Livewire).
- **File Upload:** Die Prüfung im Browser ist nur Komfort. Prüfe Dateien immer auch auf dem Server.
- **Livewire:** Felder mit mehreren Elementen (Select Menu, Date Picker, OTP, Editor …) schreiben ihren Wert in ein verstecktes Feld und lösen dort `input`/`change` aus. Dadurch funktioniert `wire:model` darauf.

## Ereignisse

| Ereignis | Wann | Daten |
|---|---|---|
| `milled-modal-open` / `milled-modal-close` | Modal oder Drawer öffnen/schließen | Name des Dialogs |
| `milled-command-open` | Command-Palette öffnen | – |
| `milled-toast` | Toast anzeigen | `{ title, message, variant, timeout }` |
| `milled-kanban-move` | Karte/Eintrag verschoben | `{ id, from, to, index }` |
| `milled-otp-complete` | OTP vollständig | `{ code }` |
| `milled-calendar-select` | Tag gewählt | `{ value }` |

## Entwicklung

```bash
cd packages/ui
npm install
npm test                    # JavaScript-Tests (eingebauter Node-Test-Runner)
npm run build:icons         # Icon-Komponenten aus Heroicons neu erzeugen
npm run build:playground    # Playground-CSS bauen
npm run serve:playground    # http://localhost:4173
```

Die PHP-Tests der Blade-Komponenten liegen im Demo-Projekt (Website) unter `tests/Feature/Milled*Test.php`.

## Ordnerstruktur

| Pfad | Inhalt |
|---|---|
| `packages/ui/src/theme.css` | Design-Tokens, Hell-/Dunkel-Theme |
| `packages/ui/src/elements/` | Grundbausteine: Button, Badge, Avatar, Icon, Kbd, Link, Eingabefelder, Checkbox/Radio, Switch, Slider, Toggle … (CSS und JS) |
| `packages/ui/src/components/` | Zusammengesetzte Teile: Dropdown, Dialog, Tabs, Tabelle, Kalender, Kanban, Karten, KI … (CSS und JS) |
| `packages/ui/src/layout/` | Seitengerüst: Shell, Sidebar, Navbar, Card, Seitenkopf, Seitenabschnitte … (CSS und JS) |
| `packages/ui/src/base.css` | Globale Grundregeln (Fokus, `milled-sr-only`, gemeinsame Schrift) |
| `packages/ui/src/lib/*.js` | Reine Hilfsfunktionen (mit Tests in `packages/ui/test/`) |
| `packages/ui/src/index.css`, `index.js` | Einstiegspunkte (CSS und Alpine-Plugin) |
| `packages/ui/src/presets.json` | Werte des Preset-Baukastens (auch vom PHP-Teil gelesen) |
| `packages/ui/maps/` | Länderumrisse für `<milled:map>` (Natural Earth, gemeinfrei) als SVG-Pfade; neu erzeugen mit `node tools/build-maps.mjs` |
| `packages/ui/icons/` | Icons als SVG: Heroicons komplett, Tabler- und Lucide-Gegenstücke (`<milled:icon name="…">`) |
| `packages/ui/tools/`, `playground/` | Werkzeuge (Icons erzeugen), einfache Testseite ohne Laravel |
| `packages/laravel/resources/views/{elements,components,layout}/` | Blade-Komponenten, gleich sortiert wie `src/`; zusammengehörige Teile in einem Unterordner (z. B. `components/table/`). Die Namen bleiben kurz: `<milled:table-filter>` |
| `packages/laravel/lang/{de,en}/` | Texte aller Komponenten (`__('milled::milled.…')`) |
| `packages/laravel/src/MilledServiceProvider.php` | Meldet Komponenten, kurze Schreibweise `<milled:…>` und Texte an |
| `packages/laravel/src/Components.php` | Liste aller Komponenten-Ordner |
| `packages/laravel/src/Ui.php` | Findet den Ordner von `@milled/ui` (Icons, Presets) |
| `packages/laravel/src/Icons.php`, `Markdown.php`, `Milled.php` | PHP-Klassen: Icons mit Sets, sicheres Markdown, Toast und Flash aus PHP |
| `packages/laravel/src/Table/`, `Autocomplete/`, `Map/` | Spalten für die Data Table, Quellen für das Autocomplete, Projektion und Atlas der Karte |
| `tools/` | Release: `node tools/sync-ui-image.mjs` legt ein Abbild von `@milled/ui` in `packages/laravel/ui` (siehe unten) |
| `doc/` | Entwürfe und Phasenplan |

## Release

- **Abbild für Composer-Archive:** `node tools/sync-ui-image.mjs` kopiert `package.json`, `src/` und `icons/` von `@milled/ui` nach `packages/laravel/ui/` (nicht im Git). Dort findet `Milled\Ui` Icons und Presets auch ohne `node_modules`.
- **Vertrieb:** privates Composer-Repository (`milled/laravel`) und privates npm-Registry (`@milled/ui`), Zugang per Token für Käufer; der Quellcode ist nicht öffentlich.

## Lizenzen

Die Icons stammen aus [Heroicons](https://heroicons.com) (MIT, © Tailwind Labs). Der Lizenztext liegt in
[`THIRD-PARTY-LICENSES.md`](./THIRD-PARTY-LICENSES.md).

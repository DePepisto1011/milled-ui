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

## Installation in einem Laravel-Projekt

**Schnell:** Paket installieren und einrichten lassen:

```bash
npm install ../milled      # oder die Git-URL
npx milled install         # zeigt den Status, trägt nur Fehlendes ein, fragt vor jeder Änderung
npx milled status          # prüft jederzeit, ob alles vorhanden ist (Fehlercode 1, wenn etwas fehlt)
```

Optionen für `install`: `--yes` (ohne Rückfragen), `--preset=CODE`, `--dry-run` (nur anzeigen).

**Von Hand** (das trägt der Befehl ein):

**1. Paket einbinden** (lokal, per Ordner-Verknüpfung):

```bash
npm install ./milled
```

**2. CSS** in `resources/css/app.css`:

```css
@import 'tailwindcss';
@import '@local/milled/css';

/* Tailwind durchsucht node_modules nicht von selbst: die Blade-Komponenten von Milled angeben */
@source '../../node_modules/@local/milled/blade';

/* Nur nötig, wenn du Tailwind-Klassen (z. B. bg-milled-surface) in deinen Views benutzt:
   Tailwind muss wissen, wo es danach suchen soll. */
@source '../views';
```

**3. JavaScript** in `resources/js/app.js` (Livewire startet Alpine selbst, wir hängen uns vorher ein):

```js
import milled from '@local/milled/js';

document.addEventListener('alpine:init', () => {
    window.Alpine.plugin(milled);
});
```

Ohne Livewire startest du Alpine selbst:

```js
import Alpine from 'alpinejs';
import milled from '@local/milled/js';

Alpine.plugin(milled);
window.Alpine = Alpine;
Alpine.start();
```

**4. Blade-Komponenten** registrieren (z. B. in `AppServiceProvider::boot()`):

```php
// Pfad zum Paket in node_modules (hier im Demo-Projekt liegt es stattdessen im Ordner milled/)
require base_path('node_modules/@local/milled/blade/register.php');
```

Danach stehen alle Komponenten in der kurzen Schreibweise `<milled:name>` bereit; die lange Form `<x-milled::name>`
funktioniert ebenso. Slots schreibt man wie gewohnt als `<x-slot:name>`. Hinweis: Die kurze Schreibweise wird vor dem
Kompilieren umgeschrieben; Code-Beispiele außerhalb von `@php`/`@verbatim` deshalb maskiert schreiben (`&lt;milled:…`).

```blade
<milled:button variant="primary">Speichern</milled:button>
<milled:field label="E-Mail" for="mail">
    <milled:input id="mail" type="email" wire:model="email" />
</milled:field>
```

Für Meldungen einmal im Layout einbauen: `<milled:toast-container />`.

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
Zum Beispiel eine andere Akzentfarbe in deiner `app.css`, nach dem Import von Milled:

```css
@theme {
    --color-milled-accent: #16a34a;
    --color-milled-accent-hover: #15803d;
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

Jede Komponente hat am Anfang ihrer Datei (z. B. `blade/components/table/table-filter.blade.php`) einen Kommentar mit allen Eigenschaften (Props).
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
npm install
npm test                    # JavaScript-Tests (eingebauter Node-Test-Runner)
npm run build:icons         # Icon-Komponenten aus Heroicons neu erzeugen
npm run build:playground    # Playground-CSS bauen
npm run serve:playground    # http://localhost:4173
```

Die PHP-Tests der Blade-Komponenten liegen im Host-Projekt unter `tests/Feature/Milled*Test.php`.

## Ordnerstruktur

| Pfad | Inhalt |
|---|---|
| `src/theme.css` | Design-Tokens, Hell-/Dunkel-Theme |
| `src/elements/` | Grundbausteine: Button, Badge, Avatar, Icon, Kbd, Link, Eingabefelder, Checkbox/Radio, Switch, Slider, Toggle … (CSS und JS) |
| `src/components/` | Zusammengesetzte Teile: Dropdown, Dialog, Tabs, Tabelle, Kalender, Kanban, Karten … (CSS und JS) |
| `src/layout/` | Seitengerüst: Shell, Sidebar, Navbar, Card, Seitenkopf, Seitenabschnitte … (CSS und JS) |
| `src/base.css` | Globale Grundregeln (Fokus, `milled-sr-only`, gemeinsame Schrift) |
| `src/lib/*.js` | Reine Hilfsfunktionen (mit Tests in `test/`) |
| `src/index.css`, `src/index.js` | Einstiegspunkte (CSS und Alpine-Plugin) |
| `blade/elements/`, `blade/components/`, `blade/layout/` | Blade-Komponenten, gleich sortiert wie `src/`; zusammengehörige Teile in einem Unterordner (z. B. `components/table/`). Die Namen bleiben kurz: `<milled:table-filter>` |
| `icons/` | Icons als SVG: Heroicons komplett, Tabler- und Lucide-Gegenstücke (`<milled:icon name="…">`) |
| `blade/register.php` | Registrierung in der App: Komponenten und kurze Schreibweise `<milled:…>` |
| `blade/paths.php` | Liste aller Komponenten-Ordner (nutzt `register.php`) |
| `tools/build-icons.mjs` | Erzeugt die Icon-Komponenten |
| `playground/` | Einfache Testseite ohne Laravel |
| `doc/` | Entwürfe und Phasenplan |

## Lizenzen

Die Icons stammen aus [Heroicons](https://heroicons.com) (MIT, © Tailwind Labs). Der Lizenztext liegt in
[`THIRD-PARTY-LICENSES.md`](./THIRD-PARTY-LICENSES.md).

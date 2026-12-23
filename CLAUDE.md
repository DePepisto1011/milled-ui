# CLAUDE.md – Milled UI (Monorepo `milled/`)

Diese Regeln gelten bei JEDER Arbeit an `packages/ui` (`@milled/ui`), `packages/laravel` (`milled/laravel`) und der Doku im Host (`resources/views/docs`, `/dashboard/docs`). Sie sind eine Kurzfassung. Bei einem Widerspruch gelten die Quellen:
`docs/design-system/DESIGN-GUIDELINES.md` (Gestaltung), `docs/design-system/ARCHITECTURE-CONTRACT.md` (Technik), `docs/design-system/tokens.v4.css` (Token-Zielzustand), `docs/design-system/UI-UX-AUDIT.md` (offene Befunde mit IDs), `docs/design-system/INVENTORY.md` (alle Dateien).

## Vor jeder Änderung
1. `MEMORY.md` lesen (Abschnitt 0) und nach dem Arbeitsschritt aktualisieren.
2. Die Komponente in `INVENTORY.md` nachschlagen und ihre offenen Befunde in `UI-UX-AUDIT.md` lesen (nach Tag oder Dateiname suchen). Behobene Befunde im Commit nennen (z. B. „behebt C2-21“).
3. Die Nachbardateien desselben Ordners prüfen und ihr Muster übernehmen. Bestehende Bausteine wiederverwenden (`.milled-panel`, `x-milled-dismiss`, `lib/*.js`).

## Architektur (hart)
- `@milled/ui` bleibt ohne PHP und ohne Framework. Optik und Verhalten entstehen dort, `milled/laravel` liefert nur Markup.
- Blade: nur `milled-*`-Klassen. **Keine Tailwind-Utilities** (`size-4`, `text-xs`, …) und kein `style=` mit Farben oder Abständen. Erlaubt ist nur `style="--milled-x-y: {{ validierter Wert }}"` für datengetriebene Werte.
- `$attributes` an das Wurzelelement. Feld-Attribute (`name`, `wire:model*`) an das native oder versteckte Feld.
- ARIA-Zustände stehen im Server-HTML und werden per `x-bind:` gebunden. **Nie** `x-init` + `setAttribute`.
- IDs sind deterministisch (`Milled::id()`, `@aware`, `x-id`). **Nie** `uniqid()`, nie globale IDs aus Namen.
- Livewire: JS-Inseln (Map-Canvas, Editor-Fläche, Klone) bekommen `wire:ignore`. Listen-Kinder bekommen `wire:key` über den Prop `key`. Zusammengesetzte Felder nutzen `bindHidden()`. Jeder Slot wird nur einmal gerendert.
- Ereignisse heißen `milled-{komponente}-{aktion}`, bubbeln und werden in ARCHITECTURE-CONTRACT 6.5 eingetragen.
- Alpine: Registrierung `milled{Pascal}`, `destroy()` räumt alles auf, testbare Logik steht in `src/lib/` mit Test in `ui/test/`.
- Overlays nutzen einen gemeinsamen Kern (Stapel, Fokusfalle, Scroll-Sperre, Fokus-Rückgabe, `inert`, `milled-open`/`milled-close`). Keine Kopien.

## Tokens (hart)
- Nur Tokens. Keine Hex-/rgb()-Farben und keine px/rem-Literale in Komponenten-CSS. Ausnahmen: `0`, `1px` Linien, `2px` Ring oder optischer Ausgleich mit `/* optisch */`.
- Abstände nur im 4-px-Raster (`--spacing-milled-*` bzw. `--milled-space-*`). 6/10/14 px sind verboten. Einzeilige Elemente bekommen ihre Höhe aus der Matrix, `padding-block: 0`.
- Höhen: `--milled-control-xs/sm/md/lg/xl` = 24/32/40/48/56, Zeilen `--milled-row-sm/md/lg` = 32/40/48. Icon-Only ist quadratisch in einer Matrix-Größe. Sondergrößen 28/36 px sind verboten. Icons in Controls: xs 12, sm/md 16, lg/xl 20 px (`--milled-icon-xl` = 24 px nur für freistehende Icons).
- Schrift: Skala `--text-milled-2xs … display` mit gekoppelter Zeilenhöhe. Nur die Gewichte 400/500/600. Text unter 12 px nur in Großbuchstaben.
- Radius: Rollen-Tokens (`pill control card panel input small check`). Verschachtelt gilt `inner = max(0, outer − inset)`.
- Farbe: Hover/Active/Selected/Scrim/Statusflächen nur über Tokens, kein neues `color-mix()` in Komponenten. Text nie mit `opacity` abschwächen. Auf Farbflächen steht `*-contrast` in voller Deckkraft. Symbole auf neutraler Fläche nutzen `*-text`.
- Graphite: `sunken` ist im Code #202025 (heller als `surface`; Abdunklung auf #141417 offen, A-16). Gefüllte Eingabeflächen nehmen `field`, nicht `sunken`. Bei Abweichung zwischen `tokens.v4.css` und `theme.css` gilt `theme.css`.
- Abgeleitete Tokens werden an jeder Theme-Wurzel neu deklariert (`var()` wird an der Deklaration aufgelöst, Befund A-04).
- Elevation `--shadow-milled-0…4`, Ebenen `--milled-z-*`, Motion `--milled-duration-*` und `--ease-milled-*`. Keine Literale.

## UX und Zugänglichkeit (WCAG 2.2 AA)
- Text ≥ 4,5 : 1, UI-Grenzen und Fokus ≥ 3 : 1, **rechnerisch** für Frost UND Graphite prüfen (Tabelle Guidelines 5.3). Keine erfundenen Rendering-Aussagen: was nicht berechenbar ist, als „im Browser prüfen“ markieren.
- Fokus-Ring aus `base.css`. `outline: none` nur mit einem gleichwertigen Ring als Ersatz, nie nur über eine Flächenfarbe.
- Tastatur und ARIA nach Muster-Tabelle (Guidelines 7): Dialog, Menü, Listbox/Combobox, Tabs, Disclosure, Tooltip (Esc), Drag & Drop (Alt+Pfeile + Ansage).
- Versteckte Beschriftungen mit `milled-sr-only`, nie mit `display: none`. Icon-Only braucht `label`.
- Reduzierte Bewegung über die Dauer-Tokens. Alles, was automatisch länger als 5 s läuft, hat einen Pause-Knopf.
- Ziele ≥ 24 × 24 px, auf Touch-Flächen 40 bis 48 px.

## Props
`size` = `xs sm md lg xl` (Standard `md`, `Props::size()`) · `variant` = Form · `tone` = `neutral primary accent info success warning danger` (`Props::tone()`/`toneOr()`) · `status` = Prozess nach Vertrag 4.3 (nie `state`, kein `idle`) · `label` ist Pflicht bei Icon-Only · `level` für Überschriften · Booleans über `Milled\Props::bool()`. Umbenennungen mit einem Alias über eine Minor-Version (Vertrag 4.4, `Props::deprecated()`). Bewusste Ausnahme: Button/Menu-Toggle/Header-Action und Announcement-Bar tragen die Farbe in `variant` (Vertrag 4.2), neue Komponenten nicht.

## Doku (`/dashboard/docs`)
- Der Beispiel-Code ist identisch mit dem gerenderten Beispiel. Jede Komponente wird in Frost und Graphite gezeigt, mit Props-Tabelle, Tastatur-Tabelle, Livewire-Beispiel und Hinweis auf Deprecations.

## Fertig heißt
Token-Lint (`npm run lint:tokens` in `packages/ui`) ohne neue Treffer · `node --test test/` grün · betroffene Pest-Tests grün · `vendor/bin/pint --dirty` (Host) · Abnahme-Checkliste Guidelines 10 erfüllt · `MEMORY.md` aktualisiert.

# Milled UI – Verbindliche Design-Richtlinien

> Stand 23.12.2026 (nach Welle 7) · gilt für `@milled/ui` (`packages/ui`), `milled/laravel` (`packages/laravel`) und die Doku im Host-Projekt (`/dashboard/docs`).
> Abgeleitet aus dem Gesamtaudit (`UI-UX-AUDIT.md`, 210 Blade-Dateien, 155 CSS/JS-Dateien). Token-Werte: `tokens.v4.css`. Technischer Vertrag: `ARCHITECTURE-CONTRACT.md`.
> **MUSS** = verpflichtend, Abweichung nur mit Kommentar `/* Ausnahme: Grund */` im Code. **SOLL** = Standard, begründete Abweichung erlaubt.

---

## 0. Grundsätze

1. **Eine Quelle der Wahrheit.** Jeder sichtbare Wert (Farbe, Abstand, Höhe, Radius, Schrift, Schatten, Dauer, Ebene) kommt aus einem Token. In Komponenten-CSS stehen keine Hex-, rgb()- oder px/rem-Literale außer `0`, `1px` (Linien), `2px` (Fokus-Ring, optischer Ausgleich, siehe 1.3) und Prozentwerten in Layouts.
2. **Höhe vor Padding.** Einzeilige Elemente (Controls, Zeilen, Menüeinträge, Tabellenzeilen) bekommen ihre Höhe aus der Matrix (Abschnitt 3). Sie werden mit `min-height` und `align-items: center` gebaut, `padding-block` ist 0. Das verhindert die heutigen 6/10/14-px-Paddings (198 Off-Grid-Stellen, Audit A-02).
3. **Gleiches sieht gleich aus.** Ein Icon-Knopf ist überall ein `<milled:button icon>` bzw. `.milled-btn--icon` in einer Matrix-Größe. Die früheren eigenen Klassen mit 28 px und 36 px in 14 Dateien sind in Welle 4/5 entfallen (Audit A-05).
4. **Frost und Graphite sind gleichwertig.** Jede Regel wird in beiden Themes geprüft. Werte mit `color-mix()` werden an jeder Theme-Wurzel neu berechnet (`tokens.v4.css`, Abschnitt 3b).
5. **Zugänglich ab Werk.** WCAG 2.2 AA ist die Untergrenze: Text ≥ 4,5 : 1, große Schrift und UI-Grenzen ≥ 3 : 1, Fokus immer sichtbar, Ziele ≥ 24 × 24 px, jede Bewegung abschaltbar.

---

## 1. Abstände: 4-px-Raster

### 1.1 Skala

| Token (Tailwind) | Alias (bleibt gültig) | Wert | Typische Verwendung |
|---|---|---|---|
| `--spacing-milled-0-5` | – | 2 px | **nur** optischer Ausgleich in xs-Elementen (Badge, Kbd), Abstand Linie ↔ Inhalt |
| `--spacing-milled-1` | `--milled-space-1` | 4 px | Icon ↔ Text in xs, Panel-Innenrand (`--milled-inset-panel`), Abstand zwischen Menüeinträgen |
| `--spacing-milled-2` | `--milled-space-2` | 8 px | Icon ↔ Text (sm–lg), Label ↔ Feld, Gap in Button-Gruppen, Zellen-Padding kompakt |
| `--spacing-milled-3` | `--milled-space-3` | 12 px | Padding sm-Controls seitlich, Toast-Innenabstand, Gap in Formularzeilen |
| `--spacing-milled-4` | `--milled-space-4` | 16 px | Padding md-Controls seitlich, Karten-Innenabstand kompakt, Feld ↔ Feld |
| `--spacing-milled-5` | `--milled-space-5` | 20 px | Padding lg-Controls seitlich |
| `--spacing-milled-6` | `--milled-space-6` | 24 px | Karten-/Dialog-Innenabstand Standard, Gruppe ↔ Gruppe |
| `--spacing-milled-8` | `--milled-space-8` | 32 px | Abschnitte innerhalb einer Seite, Hero-Karte |
| `--spacing-milled-10` | `--milled-space-10` | 40 px | Abstand Seitentitel ↔ Inhalt |
| `--spacing-milled-12` | `--milled-space-12` | 48 px | Sektion ↔ Sektion in Dashboards |
| `--spacing-milled-16` | `--milled-space-16` | 64 px | Sektion ↔ Sektion Website (mobil) |
| `--spacing-milled-24` | `--milled-space-24` | 96 px | Sektion ↔ Sektion Website (Desktop) |
| `--spacing-milled-36` | `--milled-space-36` | 144 px | Hero oben/unten, große Marketing-Sprünge |

### 1.2 Regeln

- **MUSS:** padding, margin, gap, inset, top/left/right/bottom nehmen nur Werte aus 1.1. Verboten: 6, 10, 14, 18, 22 px und alle Werte, die nicht durch 4 teilbar sind (Ausnahme 2 px, siehe 1.3).
- **MUSS:** Gruppenabstand ≥ 2 × Abstand innerhalb der Gruppe (Gestaltgesetz der Nähe). Beispiel Formular: Label ↔ Feld 8 px, Feld ↔ nächstes Feld 16 px, Fieldset ↔ Fieldset 32 px.
- **MUSS:** Seitliches Padding von Text-Controls = Matrix-Wert `--milled-control-pad-*` (Abschnitt 3). Icon-Only-Controls sind quadratisch mit `padding: 0`.
- **SOLL:** Seitlicher Innenabstand von Pillen = 2 × vertikaler Abstand. Bei Controls mit fester Höhe gilt das automatisch.
- **MUSS:** Dichte (`kompakt`/`normal`/`luftig`) wirkt über `--milled-density-step` (−4/0/+4 px) auf Höhen und über `--milled-density` auf Innenabstände von Flächen. Das Ergebnis MUSS im Raster bleiben: `calc(var(--spacing-milled-6) * var(--milled-density))` ist nur für Flächen-Innenabstände erlaubt und wird auf 4 px gerundet: `round(nearest, calc(…), 4px)`.

### 1.3 Erlaubte Ausnahmen

| Ausnahme | Wert | Begründung |
|---|---|---|
| Linien, Rahmen | 1 px | Haarlinie, gehört nicht zum Raster |
| Fokus-Ring, Ring-Abstand | 2 px | `--milled-ring-width`, `--milled-ring-offset` |
| Optischer Ausgleich | 2 px | Badge xs/sm vertikal, Kbd, Abstand Häkchen ↔ Rahmen. MUSS mit `/* optisch */` kommentiert sein |
| Negativer Rand für überlappende Rahmen | −1 px | Button-Gruppe, Tabellen |

---

## 2. Typografie

### 2.1 Skala (Größe / Zeilenhöhe im 4-px-Raster)

| Token | Größe | Zeilenhöhe | Gewicht | Laufweite | Verwendung |
|---|---|---|---|---|---|
| `text-milled-2xs` | 11 px | 16 | 500/600 | `caps` 0,05em | nur Großbuchstaben-Labels (Overline, Tabellenkopf in Großbuchstaben), Badge xs, Zähler |
| `text-milled-xs` | 12 px | 16 | 400/500 | 0 | Hinweise, Metadaten, Zeitstempel, Control xs |
| `text-milled-sm` | 13 px | 20 | 400/500 | 0 | dichte UI: Menüs, Tabellenzellen, Sidebar, Control sm, Tooltip |
| `text-milled-base` | 14 px | 20 | 400/500 | 0 | **UI-Standard:** Buttons md, Felder md, Labels, Karteninhalt |
| `text-milled-md` | 16 px | 24 | 400 | 0 | Fließtext, Felder auf Touch-Geräten (verhindert iOS-Zoom), Control lg/xl |
| `text-milled-lg` | 18 px | 28 | 600 | `tight` −0,01em | Karten- und Dialogtitel |
| `text-milled-xl` | 20 px | 28 | 600 | `heading` −0,02em | Abschnittstitel |
| `text-milled-2xl` | 24 px | 32 | 600 | `heading` | Seitentitel (`<milled:page-header>`), Kennzahlen |
| `text-milled-3xl` | 30 px | 36 | 600 | `heading` | Sektionstitel |
| `text-milled-4xl` | 36 px | 40 | 600 | `display` −0,03em | große Sektionstitel, Preise |
| `text-milled-display` | 36–60 px fluid | 1,05 | 600 | `display` | Hero-Titel |

### 2.2 Regeln

- **MUSS:** Es gibt genau drei Gewichte: 400 (`regular`), 500 (`medium`, Bedienelemente und Labels), 600 (`semibold`, Titel, Werte, aktive Zustände). Kein 700 im UI.
- **Erledigt (Welle 4/5):** Die früheren Größen wurden so umgestellt: 0,9375rem (15 px, 17 Stellen) → `base` (14) in UI bzw. `md` (16) in Fließtext; 1,0625rem (17 px, 6 Stellen) → `md`; 1,375rem (22 px) → `xl` oder `2xl`; 1,75rem (28 px) → `3xl`; 10,5 px / 11 px / 11,5 px → `2xs` bzw. `xs`. Ergebnis: 11 statt 29 verschiedene `font-size`-Werte. Neue Werte außerhalb der Skala meldet der Token-Lint.
- **MUSS:** `text-milled-2xs` nur mit Großbuchstaben und `tracking-milled-caps`. Normaler Text unter 12 px ist verboten.
- **SOLL:** Fluid-Typo kombiniert rem und vw im Mittelwert (`clamp(2.25rem, 1.75rem + 2.5vw, 3.75rem)`). Das heutige `clamp(2.25rem, 5vw, 3.75rem)` im Hero erfüllt WCAG 1.4.4, weil die rem-Untergrenze mitwächst (Audit Cluster 7). Der rem-Anteil glättet aber den Übergang zwischen Breakpoints. **MUSS:** Lange Wörter im Display-Titel brechen um (`overflow-wrap: anywhere; hyphens: auto`, WCAG 1.4.10).
- **MUSS:** Zahlen in Tabellen, Kennzahlen, Zählern, Timern: `font-variant-numeric: tabular-nums`.
- **MUSS:** Überschriften-Ebene ist ein Prop (`level`, Standard 2 für Sektionen, 3 für Karten). Optik (Größe) und Semantik (h-Ebene) sind getrennt.
- **SOLL:** Fließtext max. 68ch Zeilenlänge (`max-width: 68ch`), `text-wrap: pretty` für Absätze, `text-wrap: balance` für Titel.
- **MUSS:** Überschriften nutzen `--font-milled-heading` über die Liste in `base.css`. Neue Titel-Klassen werden dort ergänzt.

---

## 3. Komponenten-Höhen-Matrix (xs–xl)

### 3.1 Bedienelemente

Gilt für **alle** nebeneinander nutzbaren Controls: `<milled:button>`, `<milled:input>`, `<milled:select>`, `<milled:select-menu>`, `<milled:autocomplete>`, `<milled:phone>`, `<milled:color-picker>`, `<milled:date-picker>`, `<milled:time-picker>`, `<milled:toggle>`, `<milled:toggle-group>`, `<milled:menu-toggle>`, `<milled:otp>` (Zellenhöhe), `<milled:prompt-input>`-Knöpfe, Pagination-Knöpfe, Header-Actions.

| Größe | Höhe (`--milled-control-*`) | Padding seitlich | Schrift | Icon im Control | Gap Icon ↔ Text | Radius | Touch |
|---|---|---|---|---|---|---|---|
| `xs` | 24 px | 8 px | `xs` 12/16 | 12 px (`--milled-icon-xs`) | 4 px | `control` | nur mit 24-px-Abstand zum Nachbarn (WCAG 2.5.8) |
| `sm` | 32 px | 12 px | `sm` 13/20 | 16 px (`--milled-icon-sm`) | 8 px | `control` | ok |
| `md` (Standard) | 40 px | 16 px | `base` 14/20 | 16 px (`--milled-icon-md`) | 8 px | `control` | ok |
| `lg` | 48 px | 20 px | `md` 16/24 | 20 px (`--milled-icon-lg`) | 8 px | `control` | empfohlen für Touch |
| `xl` | 56 px | 24 px | `md` 16/24 | 20 px (`--milled-icon-lg`) | 12 px | `control` | Hero-CTA, Kiosk |

- **MUSS:** Icons in Bedienelementen folgen der Spalte „Icon im Control“: Auch `xl` nutzt 20 px (`--milled-icon-lg`), weil das Icon neben 16-px-Schrift sonst zu schwer wirkt. Das Token `--milled-icon-xl` (24 px) ist für freistehende Icons gedacht (Icon-Box lg, Empty State, Dropzone; Tabelle 3.3), nicht für Controls.
- **MUSS:** Prop heißt `size`, Werte `xs|sm|md|lg|xl`, Standard `md`, gelesen über `Milled\Props::size()`. Die alten Werte `base` (`phone`, `color-picker`, `toggle`, `toggle-group`) und `default` (`code-block`) gelten seit Welle 6 als Alias für `md` (Hinweis im Debug-Log) und entfallen mit der nächsten Minor-Version.
- **MUSS:** Icon-Only = quadratisch: `width = height = --milled-control-*`. Die früheren Sondergrößen 36 px (`pagination.css:19`, `topbar.css:29`, `shell.css:109`, `navigation.css:416`, `carousel.css:58`, `choice.css:218`, `time-picker.css:53`, `announcement-bar.css:7`, `widget.css:286`, `ai.css:1221`) sind in Welle 4/5 auf `sm` (32) oder `md` (40) umgestellt, die früheren 28 px (`widget.css`, `kanban.css`, `color-picker.css`) auf `xs` (24) mit 32-px-Trefferfläche oder `sm` (32).
- **MUSS:** Felder innerhalb von Feldern (Clear-Knopf, Augen-Knopf, Einheiten-Select) sind zwei Stufen kleiner als das Feld (md-Feld → xs-Knopf) und sitzen mit `(Feldhöhe − Knopfhöhe) / 2` Abstand zum Rand. Radius: `max(var(--radius-milled-small), calc(var(--radius-milled-control) − Abstand))`.
- **MUSS:** Checkbox und Radio: Kästchen 16 px (sm/md) bzw. 20 px (lg), Trefferfläche über Label ≥ 24 px. Switch: Spur 20 × 36 px (md), 16 × 28 px (sm), Knopf = Spur − 4 px.
- **MUSS:** Textarea: Mindesthöhe = 3 Zeilen + Padding = `3 × 20 + 2 × 8 = 76` → auf Raster 80 px; Radius `input` (nicht `control`, damit Pille-Radius nicht mehrzeilig wirkt); seitliches Padding = Control-Padding derselben Größe.

### 3.2 Zeilen (Listen, Menüs, Tabellen, Navigation)

| Token | Höhe | Verwendung |
|---|---|---|
| `--milled-row-sm` | 32 px | Menüeintrag (`<milled:menu-item>`), Command-/Search-Eintrag, Sidebar-`<milled:nav-item>`, Tabellenzeile `dense`, Listbox-Option (Desktop) |
| `--milled-row-md` | 40 px | Tabellenzeile Standard, Listbox-Option auf Touch, Nav-Links in Kopfzeile ab Desktop: 32 (siehe MEMORY 16.12.) |
| `--milled-row-lg` | 48 px | Tabellenzeile `relaxed`, `<milled:mobile-nav-item>`, Einträge im Drawer auf Touch |

- **MUSS:** Zeile = `min-height` aus der Tabelle, `padding-inline` 8 px (in Panels) bzw. 12/16 px (Tabelle), `padding-block: 0`, Text einzeilig mittig; mehrzeilige Zeilen wachsen mit `padding-block: var(--spacing-milled-2)`.
- **MUSS:** Menüeinträge, Sidebar-Einträge, Command-Einträge, Select-Menü-Optionen und Model-Selector-Optionen teilen sich EINE Basisklasse (`.milled-row` in `components/panel.css`), die Höhe, Padding, Radius, Hover/Active/Selected und Fokus definiert.

### 3.3 Weitere Größen-Skalen (an der Control-Matrix ausgerichtet)

| Element | xs | sm | md | lg | xl |
|---|---|---|---|---|---|
| `<milled:badge>` Höhe | 16 | 20 | 24 | 28 | – |
| `<milled:kbd>` Höhe | 16 | 20 | 24 | – | – |
| `<milled:avatar>` | 24 | 32 | 40 | 48 | 64 |
| `<milled:progress>` Spur | 4 | 4 | 8 | 12 | – |
| `<milled:loader>` / Spinner | 12 | 16 | 20 | 24 | 32 |
| Icon in Fläche (Feature, Empty State, Stat) | – | 32 Kasten / 16 Icon | 40 / 20 | 48 / 24 | 64 / 32 |

- **MUSS:** Ein Badge in einem Control hat die halbe Control-Höhe: md-Button (40) → Badge `sm` (20), lg-Button (48) → Badge `md` (24), sm-Button (32) → Badge `xs` (16). (Früher Badge 21 / 15,75 px, Kbd 22 / 18 px; umgestellt in Welle 4, Audit Cluster 1.)
- **SOLL (offen):** Icon-Kästchen: eine gemeinsame Klasse `.milled-icon-box` mit Größen aus der Tabelle, Radius verschachtelt (Abschnitt 4). Stand 23.12.: Die Klasse gibt es noch nicht; die Kästchen stehen je Komponente (`__icon`-Elemente), nehmen aber Größen aus `--milled-control-*`/`--milled-icon-*`. Neue Kästchen folgen der Tabelle.

---

## 4. Radien und verschachtelte Radien

### 4.1 Rollen

| Token | Preset „rund“ | Rolle |
|---|---|---|
| `--radius-milled-pill` | 999 px | Buttons, Badges, Tabs-Pille, Chips |
| `--radius-milled-control` | 999 px | einzeilige Felder (Input, Select, Picker) |
| `--radius-milled-card` | 20 px | Karten, Dialoge, Drawer-Kante, Widgets |
| `--radius-milled-panel` | 12 px | schwebende Panels: Menü, Popover, Listbox, Command, Search, Tooltip groß |
| `--radius-milled-input` | 12 px | Textarea, Alert, Code-Block, Dropzone |
| `--radius-milled-small` | 8 px | Einträge in Panels, Icon-Knöpfe in Feldern, Farbfelder, Bild in kompakter Karte |
| `--radius-milled-check` | 999 px | Checkbox |

### 4.2 Formel (MUSS)

```
innerRadius = max(0, outerRadius − inset)
```

- `outerRadius` = Radius des Eltern-Containers, `inset` = Abstand zwischen Eltern-Kante und Kind-Kante (Padding + Rahmenbreite).
- Umsetzung: Container setzen `--milled-radius-outer` und `--milled-inset`; Kinder lesen `--milled-radius-inner` (`tokens.v4.css`, Abschnitt 5).
- Festgelegte Paare (Preset „rund“):

| Container | outer | inset | Kind | inner |
|---|---|---|---|---|
| Panel (Menü, Listbox) | 12 | 4 | Eintrag | **8** = `small` |
| Karte `inset` (Bild an der Kante) | 20 | 0 | Bild | 20 (nur obere Ecken) |
| Karte mit Bild innen | 20 | 8 | Bild | **12** |
| Karte Standard | 20 | 24 | Karte/Feld darin | max(0, −4) → **eigener Rollen-Radius** (Inhalt mit großem Abstand ist kein „verschachteltes“ Element) |
| Segmented Control / Toggle-Group | `control` | 4 | Segment | `control − 4` (bei Pille: Pille) |
| Tabs `pill` | `pill` | 4 | Tab | `pill` |
| Alert `bar` | `input` 12 | 0 | Statusbalken | nur linke Ecken 12 |
| Dialog | 20 | 0 | Kopf/Fuß-Fläche | obere bzw. untere Ecken 20 |

- **MUSS:** Gilt `inset ≥ outerRadius`, wird nicht verschachtelt gerechnet, sondern der Rollen-Radius des Kindes genutzt.
- **MUSS:** Presets „eckig“ (alle 0) und „klein“ müssen mit derselben Formel funktionieren; keine Komponente setzt feste px-Radien (die früheren festen Radien 0,25rem, 0,375rem, 0,3rem, 0,2rem und 2px sind umgestellt; der Token-Lint prüft es).

---

## 5. Farbe, Flächen und Elevation (Frost & Graphite)

### 5.1 Semantische Rollen

| Rolle | Token | Frost | Graphite | Regel |
|---|---|---|---|---|
| Seite | `bg` | #f4f3ef | #111114 | nur `body`, Shell, Sektionen |
| Fläche | `surface` | #ffffff | #19191d | Karten, Tabellen, Sidebar |
| schwebend | `raised` | #ffffff | #222227 | Menü, Popover, Dialog, Toast |
| eingelassen | `sunken` | #ebe9e3 | #202025 (heller als surface, siehe Hinweis unten) | Segmented Control, Tabellenkopf, Code-Leisten |
| Feld | `field` | #ebe9e3 | #202025 | gefüllte Eingabefelder (heute gleich sunken) |
| Scrim | `scrim` | ink 48 % | schwarz 64 % | hinter Dialog, Drawer, Command, Search, Mobile-Nav |
| Hover | `hover` | ink 6 % | ink 8 % | jede klickbare Zeile/Fläche ohne eigene Hover-Farbe |
| Gedrückt | `active` | ink 10 % | ink 12 % | `:active`, gedrückter Toggle |
| Ausgewählt | `selected` | primary 12 % | primary 16 % | aktive Option, aktiver Nav-Punkt, gewählte Tabellenzeile; Text darauf `selected-text` |
| Linie dekorativ | `line` | #e0ddd5 | #2c2c32 | Trennlinien, Kartenrahmen |
| Linie betont | `line-strong` | #bcb8ad | #3d3d44 | Dropzone, Hover-Rahmen |
| Linie Bedienelement | `line-control` | #878683 | #6b6a67 | Rahmen von Outline-Feldern, Checkbox, Radio, Switch-Spur aus (≥ 3 : 1) |
| Fokus | `ring` | = primary | = primary | Fokus-Ring |

- **Hinweis `sunken` in Graphite (offen, Audit A-16):** Im Code ist `sunken` in Graphite #202025 und damit heller als `surface` (#19191d), „eingelassene“ Flächen wirken dort leicht erhaben. Geplant war #141417 (dunkler als surface); das ändert viele Flächen sichtbar und ist deshalb noch nicht umgesetzt (Entscheidung offen). Bis dahin gilt der Code: `field` und `sunken` sind in beiden Themes gleich. Wer einen gefüllten Eingabebereich meint, nimmt `field`, damit eine spätere Abdunklung von `sunken` ihn nicht trifft.
- **MUSS:** Hover-, Active- und Selected-Töne kommen nur aus diesen Tokens. Früher waren es 101 `color-mix()`-Aufrufe mit 11 Prozentwerten (Audit A-06). Stand 23.12. stehen in Komponenten noch 22, jede mit `/* Ausnahme: … */` begründet (frei wählbare Farben, currentColor-Tönungen). Neue Ausnahmen brauchen dieselbe Begründung.
- **MUSS:** Status-Paare: Fläche `{status}` + Text `{status}-contrast`; getönte Fläche `{status}-subtle` + Text `{status}-text`; Rahmen `{status}-line`; Symbole auf neutraler Fläche: `{status}-text` (nicht `{status}`: Warnung #ca8a04 auf Weiß = 2,94 : 1).
- **MUSS:** Text auf `primary`/`accent`-Fläche ist `primary-contrast` in **voller** Deckkraft. Abschwächung per `opacity` auf Farbflächen ist verboten (Audit C7-01: 3,94 : 1, C7-02: 4,19 : 1).
- **MUSS:** Text mit `opacity < 1` ist generell verboten (Shimmer, Atmen, Platzhalter). Abschwächung nur über `muted`. Animationen pulsieren Symbole, nicht Text (Audit C6-03: 1,96 : 1, C6-04: 2,3 : 1).
- **MUSS:** Links im Fließtext sind unterstrichen (`text-decoration-color: color-mix(in srgb, currentColor 40%, transparent)`), weil `primary-text` gegen `ink` nur 3,27 : 1 (Frost) bzw. 2,23 : 1 (Graphite) erreicht (WCAG 1.4.1, Audit C1-03).
- **MUSS:** Keine Hex-/rgb()-Farben in Komponenten. Ausnahmen nur für Marken- und Länderfarben (Flags, Code-Themes) als eigene Primitive.

### 5.2 Elevation

| Stufe | Token | Frost | Graphite | Verwendung | Ebene (`--milled-z-*`) |
|---|---|---|---|---|---|
| 0 | `--shadow-milled-0` | flach | flach | Seite, eingelassene Flächen | `base` |
| 1 | `--shadow-milled-1` | soft (Alias `--shadow-milled-surface`) | Schatten + `line`-Rahmen | Karte, Widget, Tabelle | `base` |
| 2 | `--shadow-milled-2` | raised | Schatten + `line` | gehobene Karte (Hover), Sticky-Leiste | `sticky`/`header` |
| 3 | `--shadow-milled-3` | weich, 12/32 | Schatten; den 1px-Rahmen `line` setzt die Komponente (`.milled-panel`), Fläche `raised` | Menü, Popover, Listbox, Tooltip, Toast | `dropdown`/`toast`/`tooltip` |
| 4 | `--shadow-milled-4` | stark, 24/64 | Schatten; 1px-Rahmen `line` von der Komponente, Fläche `raised` | Dialog, Drawer, Command, Search | `modal` über `overlay` |

- **MUSS:** In Graphite wird Höhe durch hellere Fläche (`raised`) + 1px-Rahmen ausgedrückt; Schatten allein reichen auf #111114 nicht.
- **MUSS:** Jede schwebende Fläche nutzt `.milled-panel` (`components/panel.css`) als Basis: Fläche `raised`, Rahmen `line`, Radius `panel`, Schatten 3, Innenrand 4 px.
- **MUSS:** z-index nur über `--milled-z-*` (die früheren 18 Literale von −2 bis 80 sind umgestellt; der Token-Lint prüft es).

### 5.3 Kontrast-Pflichten (rechnerisch prüfen)

| Paar | Minimum | Frost | Graphite |
|---|---|---|---|
| `ink` auf bg/surface/sunken | 4,5 | 16,98 / 18,85 / 15,53 | 16,98 / 15,79 / 14,61 |
| `muted` auf bg/surface/sunken | 4,5 | 5,35 / 5,94 / **4,89** | 7,28 / 6,77 / 6,27 |
| `primary-text` auf bg/surface/sunken | 4,5 | 5,18 / 5,76 / **4,74** | 7,61 / 7,08 / 6,55 |
| `primary-text` auf `primary-subtle` 12 % | 4,5 | 4,95 | 5,85 |
| `primary-text` auf primary 20 % | 4,5 | **4,43 ✗** (früher 6 Stellen mit 20 %; heute `selected` = 12 %) | 5,37 (16 %) |
| `primary-contrast` auf `primary` | 4,5 | 4,77 | 7,50 |
| `danger` als Text auf sunken | 4,5 | **3,98 ✗** → `danger-text` nutzen | 5,11 |
| `warning` als Symbol auf surface | 3,0 | **2,94 ✗** → `warning-text` | 9,14 |
| `line-strong` als Feldgrenze | 3,0 | **1,98 ✗** → `line-control` | **1,63 ✗** |
| `sunken`/`field` gegen surface (gefülltes Feld ohne Rahmen) | 3,0 | **1,21 ✗** | **1,08 ✗** |
| `accent-text` (Graphite ohne Preset) | 4,5 | – | **3,04 ✗** (Vererbungsfehler vor Welle 1, behoben: A-04) |
| Fokus-Ring (`primary`) auf sunken, alle Presets | 3,0 | min. 3,87 (Rose) | min. 5,24 (Winterblau) |

Die Werte gelten für die heutigen Token-Werte aus `theme.css` (Graphite `sunken` = #202025). Die mit ✗ markierten Paare sind die verbotenen Kombinationen aus dem Audit: Komponenten nutzen dort das rechts genannte Token (`danger-text`, `warning-text`, `line-control`, `selected`), der Kontrast-Test `ui/test/contrast.test.js` prüft die erlaubten Paare für alle Presets.

- **MUSS:** Gefüllte Felder (`variant="filled"`, Standard) tragen immer ein sichtbares Label (Label + Fläche identifizieren das Feld). Eine Unterkante gibt es bewusst nicht: Bei runden Feldern (Radius `control` = Pille) liefe sie als gebogene, auslaufende Linie (in Welle 4 ausprobiert und verworfen). Felder ohne sichtbares Label (Suchfeld in einer Leiste, Inline-Bearbeitung) nutzen `variant="outline"` mit Rahmen in `line-control` (≥ 3 : 1). Fokus-Zustand: Ring 2 px.
- **MUSS:** Neue Presets durchlaufen den Kontrast-Test (`ui/test/contrast.test.js`): alle Paare dieser Tabelle für jede Kombination Basis × Primär × Akzent in beiden Modi.

---

## 6. Motion

| Token | Wert | Wofür |
|---|---|---|
| `--milled-duration-fast` | 120 ms | Hover, Farbe, Druck, Häkchen |
| `--milled-duration-base` | 150 ms | Standard-Zustandswechsel |
| `--milled-duration-medium` | 200 ms | Menü, Popover, Tooltip, Toast ein |
| `--milled-duration-slow` | 300 ms | Dialog, Drawer, Akkordeon, Sidebar ein-/ausklappen |
| `--milled-duration-exit` | 120 ms | jedes Schließen (Ausgang kürzer als Eingang) |
| `--milled-duration-loop` | 700 ms | Spinner (bleibt bei reduzierter Bewegung) |
| `--ease-milled-standard` | `cubic-bezier(0.2, 0, 0, 1)` | Zustandswechsel |
| `--ease-milled-enter` | `cubic-bezier(0.22, 1, 0.36, 1)` | Eingang, Aufklappen |
| `--ease-milled-exit` | `cubic-bezier(0.4, 0, 1, 1)` | Ausgang |
| `--ease-milled-spring` | `cubic-bezier(0.34, 1.56, 0.64, 1)` | nur Mikro-Feedback ≤ 200 ms |

- **MUSS:** `transition`/`animation` nutzen nur diese Tokens. (Früher 25 verschiedene Dauern, `ease` 56× plus 4 Kurven; umgestellt, der Token-Lint prüft die Dauern.)
- **MUSS:** Nur `opacity`, `transform`, `background-color`, `border-color`, `color`, `box-shadow` animieren. Keine Animation von `width`, `height`, `top`, `left` (Ausnahme: Akkordeon mit `grid-template-rows: 0fr → 1fr`, `interpolate-size`).
- **MUSS:** Reduzierte Bewegung wirkt zentral über die Dauer-Tokens (`tokens.v4.css`). Endlos-Animationen (Marquee, Shimmer, Carousel-Autoplay, Atmen) stoppen dann ganz; Spinner drehen weiter. Ist: 16 Dateien mit Transition ohne `prefers-reduced-motion`.
- **MUSS:** Automatisch laufende Inhalte > 5 s (Marquee, Carousel, Announcement-Bar) haben einen sichtbaren Pause-Knopf (WCAG 2.2.2).
- **SOLL:** Schwebende Flächen erscheinen mit `opacity 0→1` + `translateY(4px → 0)` bzw. `scale(0.98 → 1)` vom Auslöser weg (`transform-origin` zur Auslöserseite).

---

## 7. Fokus, Tastatur und ARIA (Mindeststandard je Muster)

| Muster | Komponenten | Tastatur | ARIA |
|---|---|---|---|
| Button | button, close-button, menu-toggle, header-action, sidebar-toggle | Enter/Space | `aria-label` bei Icon-Only (Pflicht-Prop `label`), `aria-pressed` bei Umschaltern, `aria-busy` bei loading |
| Disclosure | accordion-item, nav-group, mobile-nav-group, reasoning, chat-tool, faq | Enter/Space | Auslöser `<button aria-expanded aria-controls>` |
| Dialog (modal) | modal, drawer, command, search, mobile-nav (Overlay), site-header-Menü | Esc schließt, Tab gefangen, Fokus zurück an Auslöser | `role="dialog" aria-modal="true" aria-labelledby`; Hintergrund `inert` |
| Menü | dropdown, context-menu | ↑↓ Home End, Typeahead, Esc, Tab schließt | `role="menu"`/`menuitem`, roving tabindex |
| Listbox/Combobox | select-menu, autocomplete, model-selector, phone-Länderwahl, command, search | ↑↓ Home End, Enter, Esc | Eingabe `role="combobox" aria-expanded aria-controls aria-activedescendant`, Liste `role="listbox"`, Option `role="option" aria-selected` |
| Tabs | tabs, toggle-group (single) | ←→ Home End, automatische Aktivierung | `tablist`/`tab`/`tabpanel`, `aria-selected`, IDs pro Instanz |
| Tooltip | tooltip | erscheint bei Fokus, Esc schließt | `role="tooltip"`, Auslöser `aria-describedby` |
| Live-Region | toast-container, flash, action-bar, chat-conversation, file-upload, kanban | – | genau EINE Region je Zweck, `aria-live="polite"` (Fehler: `assertive`), keine Doppel-Ansage |
| Drag & Drop | kanban, sortable, widget-grid | Griff fokussierbar, Alt+Pfeile verschieben, Ansage | `aria-roledescription`, Ansage über Live-Region |
| Navigation | nav-item, nav-link, breadcrumbs, pagination, toc | Tab | `aria-current="page"` (Seite) bzw. `"location"` (TOC), `<nav aria-label>` |

- **MUSS:** Fokus-Ring aus `base.css` (`--milled-ring-*`). `outline: none` nur mit gleichwertigem Ersatz (Ring per `box-shadow: 0 0 0 2px var(--color-milled-ring)` oder Innen-Outline `outline-offset: -2px`). Ein Ersatz nur über Hintergrundfarbe ist verboten (Audit C6-05: 1,1 : 1).
- **MUSS:** Versteckte Beschriftungen (eingeklappte Sidebar) nutzen `milled-sr-only`, nie `display: none` (Audit C4-01 bis C4-03).
- **MUSS:** Alle IDs kommen aus `Milled\Milled::id($prefix, $attributes, $explicit)` (ARCHITECTURE-CONTRACT 5): ausdrückliche ID bzw. Prop `id`, dann id-Attribut, dann `wire:key`, sonst ein Zähler pro Request bzw. pro Livewire-Komponente. Nie `uniqid()`, `random_int()` oder `Str::random()` (erzeugen bei jedem Livewire-Render neue IDs, Audit A-11) und nie globale IDs aus Namen allein (Audit C4-06). In Alpine-Listen `x-id`/`$id()` mit der Instanz-ID als Präfix.
- **MUSS:** Eine Fokusfalle für alle Overlays (`lib/focus.js` → `trapFocus`), eine Scroll-Sperre (`lib/scroll-lock.js`), ein Schließen-Mechanismus (`x-milled-dismiss`).

---

## 8. Layout-Archetypen für komplexe Blöcke

### 8.1 Karte (`<milled:card>`, Widget, Stat-, Team-, Login-, Progress-Card, Bento-Item, Pricing-Plan)

```
┌ radius card (20) · surface · line · shadow 1 ──────────────┐
│ inset lg (24)                                              │
│  [Icon-Box md 40]  Titel text-lg 600 ─── [Aktionen sm 32]  │  Kopf: Höhe ≥ 32, Gap 12
│  Beschreibung text-base muted (Gap 4 zum Titel)            │
│ ─ 16 ─                                                     │
│  Inhalt                                                    │
│ ─ 24 ─                                                     │
│  Fuß: Aktionen rechtsbündig, Gap 8, Buttons md             │
└────────────────────────────────────────────────────────────┘
```
- Innenabstand: `--milled-inset-lg` (24), kompakt `--milled-inset-md` (16). Kopf ↔ Inhalt 16, Inhalt ↔ Fuß 24.
- `inset` (Bild bis zur Kante): Bild-Radius = outer (nur betroffene Ecken), Inhalt darunter mit inset lg.
- Klickbare Karte: ein `<a>` als Titel-Link mit `::after { inset: 0 }` (Stretched Link), keine verschachtelten interaktiven Elemente ohne `position: relative; z-index: var(--milled-z-raised)`.

### 8.2 Dialog / Drawer

- Kopf: inset lg (24) oben/seitlich, Titel `text-lg`, Schließen-Knopf `sm` (32) oben rechts, Abstand zur Kante 16.
- Körper: inset seitlich 24, scrollt allein (`.milled-dialog__body`), Scroll-Schatten oben/unten statt Linien.
- Fuß: inset 16 oben / 24 seitlich, Buttons md, primäre Aktion rechts, Gap 8.
- Breiten: `sm` 400, `md` 560, `lg` 720, `xl` 960, `full` = Viewport − 2 × 16. Drawer: 320 / 400 / 560.

### 8.3 Tabelle (`<milled:table>`, `<milled:data-table>`)

- Zeilenhöhe: `row-md` (40) Standard, `dense` = `row-sm` (32), `relaxed` = `row-lg` (48). Zellen-Padding seitlich 12 (erste/letzte Zelle 16), vertikal 0 bei einzeiligen Zellen.
- Kopf: `text-milled-xs` 500 `muted` (oder `2xs` caps), Fläche `sunken`, sticky mit `--milled-z-sticky`; Sortier-Knopf füllt die ganze Kopfzelle, `aria-sort` an `th`.
- Zahlen rechtsbündig + `tabular-nums`. Auswahl-Spalte 40 breit, Checkbox mittig.
- Toolbar über der Tabelle: Höhe `control-sm` oder `md`, Gap 8, Abstand zur Tabelle 12. Pagination darunter: Abstand 12, Knöpfe `sm`.
- Livewire: jede Zeile `wire:key="{{ $row->getKey() }}"` (Pflicht-Prop `key` an `<milled:table-row>`).

### 8.4 Chart (`<milled:chart>`, `chart-round`, `chart-radar`)

- Rahmen: in `<milled:widget>` oder `<milled:card>`; Kopf wie 8.1; Legende unter dem Diagramm, Gap 16, Einträge `text-sm`, Farbpunkt 8 px.
- Achsen-Beschriftung `text-2xs`/`xs` `muted` `tabular-nums`, Raster `line` 1px.
- Palette nur aus Tokens (`ChartPalette.php` → `--milled-chart-1…8`, aus primary/accent abgeleitet, in Graphite neu berechnet); keine Inline-Hex-Farben in Blade.
- Zugänglich: `role="img"` + `aria-label` mit Kernaussage und eine `milled-sr-only`-Datentabelle; Tooltip-Inhalt auch per Tastatur (Fokus auf Datenpunkten oder Pfeiltasten im Diagramm).

### 8.5 Kanban / Sortable / Widget-Grid

- Spalte: Breite 288 (min) bis 320, Gap zwischen Spalten 16, Innenabstand 8, Radius card, Fläche `sunken`.
- Karte: Radius `card − 8 = 12` (verschachtelt), inset md (16), Gap zwischen Karten 8.
- Griff: Icon-Knopf `xs` (24) mit 32er Trefferfläche, fokussierbar, Alt+Pfeile, Ansage in einer Live-Region.
- Livewire: Container mit `wire:ignore.self` nur für die DnD-Attribute ODER Server-Wahrheit mit `wire:key` je Karte/Spalte und `milled-kanban-move`-Ereignis; nie beides gemischt (siehe Vertrag 6.3).

### 8.6 Seitenbausteine (Sections)

- Sektion: `padding-block` 64 (mobil) / 96 (≥ md) / 144 (Hero), `padding-inline` 16 / 24 / 32; Inhalt max. `--milled-site-max` (1280).
- Sektionskopf: Overline `2xs` caps `primary-text`, Titel `3xl`/`4xl`, Beschreibung `md` muted max. 60ch; Abstände 8 / 16; Kopf ↔ Inhalt 48.
- Raster: Feature-Grid 1/2/3 Spalten, Gap 24 (mobil 16); Bento: Zeilenhöhe als Token, Gap 16; Masonry: Lesereihenfolge = DOM-Reihenfolge.
- Farbflächen (CTA, Bento `tone=primary`): Text `primary-contrast` voll, Sekundärtext ebenfalls voll (keine Opazität), Buttons darauf Variante `inverse`.

---

## 9. Prop-Taxonomie (Kurzfassung, Details im Vertrag)

| Prop | Bedeutung | Werte |
|---|---|---|
| `size` | Höhe/Dichte | `xs sm md lg xl` (Standard `md`) |
| `variant` | Form/Gewicht der Darstellung | Komponentenspezifisch, z. B. Feld `filled outline`, Tabs `line pill`, Alert `box bar card`. Ausnahme mit Farbnamen: Button `primary secondary accent outline outline-danger ghost danger link` und Announcement-Bar `ink primary subtle` (ARCHITECTURE-CONTRACT 4.2) |
| `tone` | semantische Farbe | `neutral primary accent info success warning danger` |
| `status` | Prozesszustand (Daten vom Server) | je Komponentenfamilie nach ARCHITECTURE-CONTRACT 4.3, z. B. Prozess `pending running done error skipped stopped awaiting-input`, Dateien `ready uploading done error`; nie `state` |
| `appearance` | veraltet → `variant` (Alias bis zur nächsten Minor-Version) | – |
| `color` | veraltet → `tone` (Alias bis zur nächsten Minor-Version; Map-Farben: `color` bleibt als freie CSS-Farbe für Geodaten) | – |
| `level` | Überschriften-Ebene | 1–6 |
| `label` | zugänglicher Name, Pflicht bei Icon-Only | Text |

---

## 10. Abnahme-Checkliste je Komponente

- [ ] Nur Tokens (kein Hex/rgb, keine px/rem außer 1.3), Raster-Skript ohne Treffer
- [ ] Höhen aus Matrix, nebeneinander mit Button/Input gleich hoch in xs–xl
- [ ] Radius-Rolle oder Formel 4.2
- [ ] Frost und Graphite rechnerisch geprüft (Tabelle 5.3), keine Text-Opazität
- [ ] Motion über Tokens, reduzierte Bewegung geprüft
- [ ] Tastatur und ARIA nach Tabelle 7
- [ ] Props nach Taxonomie 9, `$attributes` am Wurzelelement, `wire:model` weitergereicht
- [ ] Doku-Seite: Beispiel-Code identisch mit dem gerenderten Beispiel, beide Themes gezeigt

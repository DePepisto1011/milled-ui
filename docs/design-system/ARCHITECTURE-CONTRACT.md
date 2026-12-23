# Milled UI – Architektur-Vertrag `@milled/ui` ↔ `milled/laravel`

> Stand 23.12.2026 (nach Welle 7) · verbindlich für alle Änderungen an `packages/ui`, `packages/laravel` und der Doku im Host-Projekt.
> Gestaltungsregeln: `DESIGN-GUIDELINES.md` · Token-Zielzustand: `tokens.v4.css` · Befunde: `UI-UX-AUDIT.md` (IDs wie A-08, C2-21).
> **MUSS** = Vertrag, Bruch = Fehler. **SOLL** = Standard.

---

## 1. Schichten und Zuständigkeiten

| Schicht | Paket | Enthält | Enthält NICHT |
|---|---|---|---|
| Tokens | `@milled/ui` · `src/theme.css` (Ziel: Aufbau aus `tokens.v4.css`) | Primitive, semantische Tokens, Theme-Schalter, Dark-Variante, Dichte | Komponentenregeln |
| Basis | `@milled/ui` · `src/base.css`, `src/utilities.css` | Fokus-Ring, `x-cloak`, Scrollbar, Forced Colors, Überschriften-Schrift, `milled-sr-only`, verschachtelter Radius, Icon-Grundgröße | Farben, Abstände als Literale |
| Komponenten-CSS | `@milled/ui` · `src/{elements,components,layout}/**.css` | BEM-Klassen `.milled-*`, lokale Variablen `--milled-{block}-*` | Hex/rgb, Literale außerhalb der Skalen, Tailwind-Utilities |
| Verhalten | `@milled/ui` · `src/**/*.js`, `src/lib/*.js` | Alpine-Komponenten (`Alpine.data('milled…')`), Directive `x-milled-dismiss`, Stores, reine Hilfen in `lib/` (ohne Alpine, testbar) | Markup-Erzeugung von Inhalten, die vom Server kommen |
| Markup | `milled/laravel` · `resources/views/**.blade.php` | anonyme Blade-Komponenten `<milled:*>`, Props, ARIA, IDs, Übersetzungen, `wire:*`-Weitergabe | eigene Styles (`style=`, Utilities), JS-Logik außer Alpine-Bindungen |
| Server | `milled/laravel` · `src/*.php` | Service-Provider (Präfix `<milled:*>` → `<x-milled::*>`), `Milled` (Toast/Alert), `Icons`, `Seo`/`Schema`, `Markdown`/`Html` (Sanitizer), `Table\Column`, `Autocomplete\*`, `ChartPalette`, `Concerns\ControlsOverlays` | Darstellung |
| Doku | Host · `resources/views/docs/**` | Beispiele, Props-Tabellen, Vorschau-Karten | abweichende Varianten der Komponenten |

- **MUSS:** `@milled/ui` bleibt ohne PHP und ohne Framework-Bindung (`package.json`: „Ohne PHP, ohne Framework-Bindung“). Jede Komponente ist auch mit reinem HTML + Klassen + Alpine nutzbar.
- **MUSS:** `milled/laravel` erzeugt nur Markup, das die Klassen und `data-*`/`aria-*`-Hooks aus `@milled/ui` nutzt. Neue Optik entsteht immer zuerst in `@milled/ui`.

---

## 2. Einbindung und Auslieferung

### 2.1 CSS

```css
/* app.css des Host-Projekts – verbindliche Reihenfolge */
@import 'tailwindcss';
@import '@milled/ui/css';          /* theme (ohne Layer) + alle Dateien in layer(base|components|utilities) */
/* kein @source auf die Paket-Views nötig: Paket-Blades enthalten keine Tailwind-Utilities (A-12, Lint) */
```

- **MUSS:** `src/index.css` importiert `theme.css` ohne Layer, `base.css` mit `layer(base)`, alle Komponenten mit `layer(components)`, `utilities.css` mit `layer(utilities)`. Danach schlagen Tailwind-Utilities der App die Komponentenklassen (Befund A-01).
- **MUSS:** Die Dark-Variante kommt aus dem Paket (`@custom-variant dark` in `theme.css`, Schalter siehe 8). Der Host definiert keine eigene `@custom-variant dark` (Befund A-19).
- **MUSS:** Das Paket benötigt kein `@source` auf seine Views. Kein Paket-Markup darf von Tailwind-Utilities abhängen (Befund A-12, behoben; der Token-Lint prüft es).

### 2.2 JavaScript

```js
import Alpine from 'alpinejs';
import milled from '@milled/ui/js';
Alpine.plugin(milled);
```

- **MUSS:** Registrierungsnamen: `Alpine.data('milled' + PascalCase)`, Directives `x-milled-*`, Stores `milled`, `milledToast`. Globale Funktionen nur `window.milledToast` (vorhanden) und `window.milledToggleAppearance` (Host). Neue Globals sind verboten.
- **MUSS:** Mit Livewire 3/4 wird das Plugin über `document.addEventListener('alpine:init', …)` an Livewires Alpine gehängt (eine Alpine-Instanz).

### 2.3 PHP / Release

- **MUSS:** `Milled\Ui::path()` findet `@milled/ui` in dieser Reihenfolge: `config('milled.ui_path')`, Monorepo, `node_modules/@milled/ui`, Abbild `packages/laravel/ui`. Das Abbild wird bei jedem Release mit `node tools/sync-ui-image.mjs` erzeugt. Ein Test (`ui/test/image.test.js`) vergleicht die Hashes. Stand 23.12.: das Abbild ist veraltet, der Vergleich steht bis zum nächsten Release-Schritt als `todo` (Befund A-18, offen).
- **MUSS:** Preset-Berechnung hat eine Quelle (`presets.json`). Weicht `components/preset.blade.php` von `lib/preset.js` ab, ist das ein Fehler. Beide werden gegen dieselben Test-Vektoren getestet (`ui/test/fixtures/presets.json`, Pest-Test im Host).

---

## 3. CSS-Vertrag

### 3.1 Namensschema

| Element | Schema | Beispiel (vorhanden) |
|---|---|---|
| Block | `.milled-{block}` | `.milled-btn`, `.milled-input`, `.milled-card` |
| Element | `.milled-{block}__{element}` | `.milled-dialog__body`, `.milled-nav-item__label` |
| Modifier (Form, Größe, Ton) | `.milled-{block}--{modifier}` | `.milled-btn--primary`, `.milled-btn--sm`, `.milled-input--outline` |
| Lokale Variable | `--milled-{block}-{rolle}` | `--milled-btn-bg`, `--milled-btn-height` |
| Zustand | **kein Klassen-Modifier**, sondern `aria-*` oder `data-*` (3.3) | `[aria-expanded='true']`, `[aria-invalid='true']`, `[data-state='open']` |

- **MUSS:** Größe immer als Modifier `--xs|--sm|--md|--lg|--xl`. `--md` darf fehlen (Standard). Ton als `--tone-{tone}` (ersetzt Farb-Varianten wie `.milled-badge--success`; umgesetzt u. a. in alert, badge, progress, toggle, ai, sidebar und den Sektionen). Variante als `--{variant}`.
- **MUSS:** Varianten setzen nur lokale Variablen (Muster von `button.css`: „Jede Variante setzt nur vier lokale Variablen“). Die Grundregel liest sie. Das gilt für alle Komponenten mit mehr als einer Variante.
- **MUSS:** Grundregeln, die Nutzer überschreiben sollen, stehen in `:where()` (Spezifität 0), z. B. `.milled-icon`-Größe (Befund C1-02).

### 3.2 Was in Blade erlaubt ist

| Erlaubt | Verboten |
|---|---|
| `class="milled-…"` (Block, Element, Modifier) | Tailwind-Utilities (`size-4`, `text-xs`, `w-full`, `z-50`, `gap-3.5`, `top-20` …) |
| `$attributes->class([...])->merge([...])` am Wurzelelement | `style="…"` mit Farben, Abständen oder Größen |
| `style="--milled-{block}-{rolle}: {{ $wert }}"` **nur** für datengetriebene Werte (Prozent, Spalten, Farben aus Daten), Wert validiert | ungeprüfte Props in `style` (Befund C7-13: `row="1rem; background:red"`) |
| `x-transition` **ohne** Klassen-Argumente (`x-transition.opacity`) oder mit `.milled-*`-Transition-Klassen | `x-transition:enter="transition duration-200 …"` (Tailwind) |

- **MUSS:** Datengetriebene Inline-Variablen werden in PHP validiert: Zahlen per `(float)`/`(int)`, Längen per Regex `^\d+(\.\d+)?(rem|px|%|fr)$`, Farben per Whitelist-Regex, sonst Fallback `null` bzw. `transparent`. Das steht heute je Komponente: color-picker und map-* lassen nur `#`, Buchstaben, Ziffern, Leerzeichen und `(),.%/-` zu, toggle (alter Prop `color`) nur `#hex`, `var(--…)`, Farbfunktionen (`rgb()`, `hsl()`, `oklch()` …) und Farbnamen. Ein gemeinsamer Helfer `Milled\Color` ist geplant, aber nicht gebaut; neue Komponenten nehmen das strengere toggle-Muster.

### 3.3 Zustands-Hooks (`aria-*` vor `data-*`)

| Zustand | Hook | Gesetzt von |
|---|---|---|
| offen/zu (Disclosure, Menü, Overlay) | `aria-expanded` am Auslöser, `data-state="open"\|"closed"` am Panel | Server-Startwert + `x-bind:` |
| ausgewählt | `aria-selected` (Listbox, Tabs), `aria-checked` (Menüeintrag mit Haken), `aria-pressed` (Umschalter), `aria-current` (Navigation) | Server-Startwert + `x-bind:` |
| ungültig | `aria-invalid="true"` am Feld, `[data-invalid]` nur am zusammengesetzten Rahmen, abgeleitet per `:has([aria-invalid='true'])` | Server (`invalid`-Prop oder `$errors`) |
| deaktiviert | natives `disabled`, sonst `aria-disabled="true"` | Server |
| lädt | `aria-busy="true"` | Server/Alpine |
| Prozessstatus | `data-status="{status}"` | Server (`status`-Prop) |
| Ausrichtung | `aria-orientation` bzw. `data-orientation` | Server |
| JS-Anker | `data-milled-{name}` (z. B. `data-milled-card-title`), `x-ref` | Blade |

- **MUSS:** Jeder ARIA-Zustand steht **im Server-HTML** (Startwert) und wird zusätzlich per `x-bind:` gebunden. `x-init="$el.setAttribute('aria-…')"` ist verboten. Solche Werte verschwinden beim Livewire-Morph (Befunde C2-01, C1-Tooltip, C6-17 bis C6-19). Vorbild ist `nav-group.blade.php:36` (`aria-expanded` plus `x-bind:aria-expanded`).

---

## 4. Prop-Taxonomie

### 4.1 Reservierte Props (gleiche Bedeutung in allen 209 Komponenten)

| Prop | Typ | Werte | Standard | Bedeutung |
|---|---|---|---|---|
| `size` | string | `xs sm md lg xl` | `md` | Höhe nach Matrix (Guidelines 3) |
| `variant` | string | je Komponente (4.2) | je Komponente | Form, Gewicht, Darstellung |
| `tone` | string | `neutral primary accent info success warning danger` | `neutral` | semantische Farbe |
| `status` | string | je Komponente (4.3) | je Komponente | Prozesszustand vom Server |
| `label` | string | Text | Übersetzung | zugänglicher Name; **Pflicht** bei Icon-Only |
| `description` | string | Text | – | Hilfetext, per `aria-describedby` verknüpft |
| `icon` | string | Icon-Name (`Milled\Icons`) | – | führendes Icon |
| `href` | string | URL | – | rendert `<a>` statt `<button>` |
| `disabled`, `invalid`, `loading`, `required`, `readonly` | bool | – | `false` | Zustände (3.3) |
| `level` | int | 1–6 | 2 (Sektion), 3 (Karte) | Überschriften-Ebene |
| `id` | string | – | `Milled::id()` | überschreibt die Instanz-ID (5) |
| `name` | string | – | – | Formularname bzw. Speicher-Schlüssel (widget-grid, kanban) |
| `placement` | string | `top bottom start end` + `-start`/`-end` | je Komponente | Lage schwebender Flächen |
| `align` | string | `start center end` | `start` | Ausrichtung des Inhalts |
| `orientation` | string | `horizontal vertical` | `horizontal` | Richtung |

- **MUSS:** Boolesche Props werden nur über `Milled\Props::bool($value)` gelesen (`true`, `1`, `"true"`, `"1"`, `""` (nacktes Attribut) → true; `false`, `0`, `"false"`, `"0"`, `null` → false). (Früher schalteten `"false"`-Strings bei button, badge, marquee und marquee-rows ein; behoben in Welle 4, Cluster 1.)
- **MUSS:** Unbekannte Werte fallen auf den Standard zurück (Muster `input.blade.php:15`), in `APP_DEBUG` zusätzlich mit `Log::debug`-Hinweis.

### 4.2 `variant` je Komponentenfamilie

| Familie | Werte |
|---|---|
| Button, Menu-Toggle, Header-Action | `primary secondary accent outline outline-danger ghost danger link` |
| Felder (Input, Select, Textarea, Select-Menu, Autocomplete, Phone, Color-Picker, Date-/Time-Picker) | `filled outline`, Standard **`filled`** für alle |
| Toggle, Toggle-Group | `default outline` (Standard: Toggle `outline`, Toggle-Group `default`) |
| Tabs | `line pill` |
| Alert | `box bar card` (alter Prop `appearance` gilt als Alias) |
| Card, Widget | `default inset frame glow` |
| Navbar | `pill line` |
| Mobile-Nav | `drilldown accordion` |
| Scroll-Area | `always hover hidden` |
| Prompt-Suggestion | `pill card` |
| Agent-Progress | `card inline` |
| Loader (KI) | `spinner dots pulse sparkle infinity` |
| Announcement-Bar | `ink primary subtle` (Ausnahme, siehe unten) |

- **Ausnahme `variant` mit Farbnamen (bewusst):** Bei Button, Menu-Toggle, Header-Action (`primary accent danger outline-danger`) und Announcement-Bar (`ink primary subtle`) steckt die Farbe in `variant`, nicht in `tone`. Grund: Dort ist die Farbe nicht frei mit der Form kombinierbar, jede Variante ist ein fest abgestimmtes Paar aus Fläche, Text, Rahmen und Hover (Button: vier lokale Variablen je Variante, 3.1). Ein `tone` daneben würde Kombinationen wie `variant="ghost" tone="warning"` versprechen, die nicht gestaltet sind. Diese Familien bekommen deshalb keinen `tone`-Prop. Neue Komponenten folgen der Regel aus 4.1 (`variant` = Form, `tone` = Farbe); eine weitere Ausnahme muss hier eingetragen werden.

### 4.3 `status`-Vokabular

| Familie | Werte |
|---|---|
| Prozess (agent-progress, agent-progress-task, chain-of-thought-step, trace-line, reasoning, chat-tool, timeline-item) | `pending running done error skipped stopped` + `awaiting-input` (`stopped` = vom Nutzer abgebrochen, entschieden 23.12.) |
| Dateien (chat-attachment, file-upload) | `ready uploading done error` – `ready` = ausgewählt, wartet auf Upload; Standard ist `done` (Bedeutungswechsel gegenüber 0.4: früher hieß „fertig“ `ready`; entschieden 23.12., kein Alias möglich) |
| Prompt (prompt-input) | `ready submitted streaming error` |
| Präsenz (avatar) | `online away busy offline` |
| Listen-Status (status-item) | `neutral info success warning danger` → wird `tone` |

- **MUSS:** Es heißt immer `status`, nie `state`. `chat-tool` (`state="output-available"`) und `timeline-item` (`state="pending"`) werden umbenannt. Die alten Werte bleiben als Alias erhalten (Mapping in `Milled\Props::status()`).

### 4.4 Umbenennungen (Deprecation, gelten eine Minor-Version als Alias)

| Komponente | Alt (Alias, Hinweis im Debug-Log) | Neu |
|---|---|---|
| `<milled:alert>` | `variant="info"`, `appearance="box"` | `tone="info"`, `variant="box"` |
| `<milled:card>`, `<milled:widget>`, `<milled:bento-item>` | `tone="default"` | `tone="neutral"` |
| `Milled::toast()`, `Milled::alert()`, Ereignis `milled-toast` | `variant` | `tone` |
| `<milled:nav-link>`, `<milled:mobile-nav-item>`, `<milled:nav-item>`, `<milled:hero>`, `<milled:card>` | `badge-variant` / `badge-color`, `eyebrow-variant`, `category-variant` | `badge-tone`, `eyebrow-tone`, `category-tone` |
| `<milled:chat-attachment>` | `size` (Bytes), `status="queued"` | `bytes`, `status="ready"` |
| `<milled:prompt-input>` | `status="submitting"` | `status="submitted"` |
| `<milled:badge>` | `variant="neutral"` | `tone="neutral"` |
| `<milled:progress>`, `<milled:progress-card>` | `variant="primary"` | `tone="primary"` |
| `<milled:loader>` | `color="primary"` | `tone="primary"` |
| `<milled:toggle>` | `color`, `size="base"` | `tone`, `size="md"` |
| `<milled:toggle-group>`, `<milled:phone>`, `<milled:color-picker>` | `size="base"` | `size="md"` |
| `<milled:code-block>` | `size="default"`, `variant="default"` | `size="md"`, `variant="default"` |
| `<milled:chat-tool>` | `state` | `status` |
| `<milled:timeline-item>` | `state`, `status="active"` | `status`, `status="running"` (`tone` bleibt) |
| `<milled:status-item>` | `status="neutral…"` | `tone` |
| `<milled:map-*>` | `color` | bleibt `color` (freie Geodaten-Farbe, validiert nach 3.2) |

Kein Alias möglich: `<milled:chat-attachment status="ready">` heißt seit 23.12. „wartet auf Upload“ (früher „fertig“); Standard ist `done`.

Abweichende Standards sind nur erlaubt, wenn sie hier stehen: `<milled:close-button size="sm">` (sitzt in Kopfzeilen), `<milled:flag size="sm">`.

---

## 5. IDs und ARIA-Verknüpfung

- **MUSS:** Jede Komponente, die IDs braucht, hat einen Prop `id`. Die Vorgabe kommt aus `Milled\Milled::id(string $prefix, ?ComponentAttributeBag $attributes = null, ?string $explicit = null)`. Diese Reihenfolge gilt: ausdrückliche ID (Prop `id`), dann `id`-Attribut, dann `wire:key` (als `milled-{prefix}-{slug}`), sonst ein Zähler (`milled-{prefix}-{n}`), der pro Request und innerhalb einer Livewire-Komponente pro Komponente zählt. Die Vorgabe ist deterministisch: ein Livewire-Update erzeugt dieselben IDs wie das erste Rendern. `uniqid()`, `random_int()` und `Str::random()` sind verboten (Befund A-11, behoben in Welle 3; der Token-Lint prüft `uniqid`), weil sie bei jedem Livewire-Render neue IDs erzeugen.
- **MUSS:** Kinder erhalten die Eltern-ID per `@aware(['id' => null])` und bilden ihre IDs als `{eltern-id}-{rolle}-{name}`. Beispiele: `tabs-3-tab-code`, `tabs-3-panel-code` (Befund C4-06).
- **MUSS:** Die Verknüpfung zwischen Feld und Eingabe läuft serverseitig. `<milled:field>` stellt `id`, `describedby` (Hinweis- und Fehler-ID), `invalid` und `required` per `@aware` bereit. Jede Eingabekomponente (input, select, textarea, select-menu, autocomplete, phone, color-picker, date-/time-picker, otp, editor, file-upload, slider, switch, checkbox-group, radio-group, toggle-group) liest diese Werte und setzt sie im Blade an ihr fokussierbares Element. Das frühere `x-init` in `field.blade.php` ist entfernt (Befund C2-01, Welle 3).
- **MUSS:** In Alpine-erzeugten Listen werden IDs mit `x-id`/`$id()` gebildet, mit der Instanz-ID als Präfix.

---

## 6. Livewire-Vertrag

### 6.1 `wire:model` weiterreichen

| Komponententyp | Wohin `wire:model` (und alle `wire:*`) gehört | Pflicht |
|---|---|---|
| Natives Feld (input, textarea, select, checkbox, radio, switch, slider) | auf das native Element (`$attributes` dort ausgeben) | Modifikatoren `.live`, `.blur`, `.debounce.*` bleiben unverändert |
| Zusammengesetztes Feld (toggle, toggle-group, phone, otp, color-picker, date-/time-picker, calendar, select-menu, autocomplete, setting-picker, editor, file-upload, model-selector, prompt-input) | auf das versteckte Feld **und** Zustand per `bindHidden()` (6.2), oder `x-modelable` an der Wurzel | Wert wird beim Start und nach jedem Morph aus dem Feld gelesen |
| Overlay (modal, drawer) | `wire:model` an der Wurzel über `x-modelable="open"` (Muster `modal.blade.php`) | auch bei Drawer, Command, Search |

- **MUSS:** Die Komponente trennt `$attributes` in Wurzel-Attribute (`class`, `style`, `id`, `wire:key`, `x-*`, `data-*`) und Feld-Attribute (`name`, `wire:model*`, `required`, `autocomplete`, `form`) mit `$attributes->whereStartsWith('wire:model')` bzw. `->only([...])`. Es gilt dasselbe Muster wie in `autocomplete.blade.php`.

### 6.2 Zusammengesetzte Felder: `bindHidden`

```js
// lib/publish.js
import { bindHidden, publish } from '../../lib/publish.js';

init() {
    // liest den Wert beim Start und nach jedem Livewire-Update, meldet "blur" am versteckten Feld,
    // sobald der Fokus die Komponente verlässt (wire:model.blur); gibt die Aufräumfunktion zurück
    this._unbind = bindHidden(this.$root, this.$refs.input, (value) => { this.value = value; });
},
select(value) {
    this.value = value;
    publish(this.$refs.input, value);   // schreibt den Wert und löst input + change aus
},
destroy() {
    this._unbind?.();
},
```

- **MUSS:** Alle zusammengesetzten Felder nutzen diesen Helfer (Befunde A-09, C2-21, C2-63, C2-69). Heute: color-picker, editor, otp, phone, select-menu (auch autocomplete), calendar (date-picker), time-picker, setting-picker, toggle, KI-Felder (`ai.js`: prompt-input, model-selector).

### 6.3 JS-Inseln: `wire:ignore`

| Komponente | Element | Regel |
|---|---|---|
| `<milled:map>` | `.milled-map__canvas` | `wire:ignore`. Items in `.milled-map__items` bleiben morphbar, ein MutationObserver überträgt sie in die Karte. Offen: Routen, Bögen und Cluster werden nach einem Update nicht nachgezogen (C5-45) |
| `<milled:editor>` | `contenteditable`-Fläche | `wire:ignore`. Der Wert läuft über das versteckte Feld und `bindHidden` (C2-55) |
| `<milled:chart*>` | – | kein `wire:ignore`. Tooltip-Daten als `data-milled-chart-tip` am `<figure>`, nicht in der `x-data`-Closure (C5-14) |
| `<milled:kanban>`, `<milled:sortable>`, `<milled:widget-grid>` | – | Server-Wahrheit: `wire:key` je Karte, Spalte und Widget. Das Verschieben meldet ein Ereignis, der Server rendert neu. Reine Client-Nutzung dokumentiert `wire:ignore` am Board (C5-24, C5-36) |
| `<milled:table>` | – | `wire:key` je Zeile. Die Client-Sortierung wird nach `morph.updated` erneut angewendet oder zurückgesetzt (C5-01) |
| `<milled:code-block>` (Kopieren), `<milled:marquee>` (Kopie) | Klon-Bereich | `wire:ignore` am JS-erzeugten Klon |

- **MUSS:** Eine Komponente ist eine „JS-Insel“, wenn JavaScript Kindknoten erzeugt, verschiebt oder entfernt, die nicht aus `<template>` stammen. Für sie gilt diese Tabelle. Neue Inseln werden hier eingetragen.
- **MUSS:** `onMorphed(el, fn)` (`lib/livewire.js`) kapselt `Livewire.hook('morph.updated', …)` und tut ohne Livewire nichts.

### 6.4 `wire:key`

- **MUSS:** Kind-Komponenten in Listen (`table-row`, `kanban-card`, `kanban-column`, `sortable-item`, `widget`, `widget-column`, `chat-message`, `chat-attachment`, `command-item`, `menu-item` in dynamischen Menüs, `toast`) haben einen Prop `key` und geben ihn als `wire:key` aus. Den Prop haben heute: `table-row`, `table-column`, `kanban-card`, `kanban-column`, `sortable-item`, `widget`, `widget-column`, `chat-message`, `chat-attachment`. Andere Listenkinder (`command-item`, `menu-item`, `toast`) bekommen `wire:key` als normales Attribut, es landet über `$attributes` an der Wurzel. Dokumentiert wird: In `@foreach` immer `:key="$model->getKey()"`.
- **MUSS:** Ein Slot wird genau einmal gerendert. Die frühere doppelte Ausgabe `{{ $sidebar }}` in `layout.blade.php` ist behoben (C4-04, Welle 3) und bleibt verboten.

### 6.5 Ereignisse

| Richtung | Name | Detail | Quelle |
|---|---|---|---|
| Server → Overlay | `milled-open`, `milled-close` | `{ name, type }` | `Concerns\ControlsOverlays`. **Alle** Overlays hören auf beide (C3-02) |
| Server → Toast | `milled-toast` | `{ title, message, tone, timeout }` (alter Schlüssel `variant` wird weiter gelesen) | `Milled::toast()` (Parameter `tone`, `variant` als Alias, Welle 7), `window.milledToast({ tone })` |
| Komponente → App | `milled-{komponente}-{aktion}` | Objekt, kebab-case | z. B. `milled-kanban-move`, `milled-kanban-card-add`, `milled-otp-complete`, `milled-approval`, `milled-chat-action`, `milled-prompt` |
| Overlay → App | `milled-overlay-state` | `{ name, type, open }` | Overlay-Kern (`lib/overlay.js`, Welle 3). Auslöser setzen damit `aria-expanded` |
| Kind → Overlay | `milled-overlay-close` | – | `<milled:modal-close>` / `<milled:drawer-close>` ohne `name`: schließt das umgebende Overlay (bubbelt bis dorthin, Welle 5) |
| Action-Bar → App | `milled-action-bar-state` | `{ name, open }` | `<milled:action-bar>` am window (Welle 5); `<milled:action-bar-trigger>` setzt damit `aria-expanded` |
| Tabs → App | `milled-tabs-change` | `{ name }` | `<milled:tabs>` beim Reiterwechsel, bubbelt (Welle 5) |
| Alert → App | `milled-alert-dismissed` | `{ id }` (id des Hinweises oder `null`) | `<milled:alert dismissible>` nach dem Schließen, bubbelt (C1-14, Welle 7) |
| Kanban → App | `milled-kanban-card-delete` | `{ id, column, undo }` | `undo()` setzt die Karte einmal an ihre alte Stelle zurück und gibt `true` zurück; danach folgt `milled-kanban-card-add` mit `restored: true` (C5-33, Welle 7) |
| intern | `milled-dismiss` | `{ reason, returnFocus }` | Directive `x-milled-dismiss` |

- **MUSS:** Ereignisse bubbeln (`bubbles: true`) und werden am Wurzelelement der Komponente ausgelöst. Livewire hört mit `x-on:milled-kanban-move="$wire.move($event.detail)"` oder `#[On]` über `$dispatch`.
- **MUSS:** Ereignisnamen sind englisch, in kebab-case und haben das Präfix `milled-`. Neue Namen werden in dieser Tabelle ergänzt.

### 6.6 Ohne Livewire

- **MUSS:** Jedes Formularfeld trägt `name` am nativen oder versteckten Feld und funktioniert in einem klassischen `<form method="post">`. Startwerte kommen aus `value`/`old()`.
- **MUSS:** Jede Komponente ist ohne JS lesbar (Progressive Enhancement). Overlays sind ohne Alpine geschlossen (`x-cloak`). Tabs zeigen ohne JS das erste Panel, Charts den Endzustand und die Datentabelle.

---

## 7. Alpine-Vertrag

- **MUSS:** Jede `Alpine.data`-Fabrik bekommt ein Optionsobjekt aus `@js([...])`. Sie liest Serverdaten **nicht** einmalig in Closures, wenn sich die Daten per Livewire ändern können. Solche Daten liest sie aus `data-*` am Element (Befunde C2-35, C5-14).
- **MUSS:** `destroy()` räumt alles auf, was `init()` angelegt hat (Listener, Observer, Timer, Scroll-Sperre, MapLibre-Instanz). Aufrufe nicht vorhandener Methoden sind Fehler (C6-01: `this.stopMeter()`).
- **MUSS:** Logik, die sich ohne DOM testen lässt, steht in `src/lib/*.js` und hat einen Test in `ui/test/` (Stand 23.12.: 31 Dateien in `src/lib/`, 44 Testdateien).
- **MUSS:** Gemeinsame Kerne statt Kopien. Bei mehr als zwei Nutzern gibt es eine `lib/`-Hilfe:

| Kern | Datei | Nutzer |
|---|---|---|
| Schließen (Esc / außen) | `lib/dismiss.js` + `x-milled-dismiss` | 11 Blades (u. a. dropdown, popover, context-menu). Eigene Esc-/Außen-Handler haben noch: action-bar, autocomplete, chat-source, map, menu-toggle, model-selector, navbar, nav-group, site-header, tooltip, widget-column, widget-grid. Neue schwebende Flächen nehmen den Kern |
| Overlay (Stapel, Falle, Sperre, Rückgabe, inert) | `lib/overlay.js` → `createOverlay()` | modal, drawer (`dialog.js`), command, search, mobile-nav-Overlay (`shell.js`), site-header-Menü |
| Fokusfalle | `lib/focus.js` → `trapFocus` | über `lib/overlay.js` |
| Listbox (Pfeile, Home/End, Typeahead, `aria-activedescendant`) | `lib/select-menu.js` → `listbox()` | select-menu, autocomplete, setting-picker, phone, time-picker, model-selector, command, search |
| Menü (roving tabindex) | `lib/menu.js` | dropdown, context-menu |
| Werkzeugleiste (roving tabindex) | `lib/focus.js` → `rovingItems`, `rovingTabindex` (Welle 7) | action-bar (C3-53) |
| Fokus nach Ausblenden | `lib/focus.js` → `focusAfterHide(el, fallback)` | KI-Komponenten in `ai.js` (approval-card, prompt-input, chat-conversation, chat-attachment; C6-30 ff.) |
| Morph-Nachlauf | `lib/livewire.js` → `onMorphed` | table, kanban, widget-grid, map, chart, action-bar, slider, check-all, KI-Komponenten, alle zusammengesetzten Felder (über `bindHidden`) |

---

## 8. Theming-Vertrag

- **MUSS:** Theme-Schalter am Element: `data-theme="frost|graphite"` (kanonisch). Weiter gültig sind `data-milled-theme="light|dark"`, `.milled-light`, `.milled-dark` und `.dark`. Steht Frost und Graphite auf demselben Element, gewinnt Frost (wie heute).
- **MUSS:** Dichte über `data-milled-density="kompakt|normal|luftig"` am Element, oder über ein Preset, das `--milled-density` und `--milled-density-step` setzt.
- **MUSS:** Presets (`lib/preset.js` → `presetCss()`, `components/preset.blade.php`) schreiben nur semantische Tokens der Ebene 2 und die rohen Overrides `--milled-accent*`. Abgeleitete Tokens (subtle, line, accent-Fallback, ring) berechnet das Paket an jeder Theme-Wurzel neu (Befund A-04).
- **MUSS:** Ein Preset ist erst gültig, wenn der Kontrast-Test (Guidelines 5.3) für Frost und Graphite grün ist.
- **SOLL:** Host-Projekte ändern Optik über Presets oder Token-Overrides an `:root`, nicht über Komponentenklassen.

---

## 9. Texte und Sprachen

- **MUSS:** Sichtbare und vorgelesene Texte kommen aus `lang/{de,en}/milled.php` (Blade, `__('milled::milled.…')`, Stand 23.12.: 409 Aufrufe) oder `src/lib/i18n.js` (JS). Feste Strings in JS, CSS-`content` oder Blade sind verboten. Die früheren festen Strings (kanban.js, widget.css, table „Spalten“, chart „Werte“, otp „Zeichen“) sind übersetzt (Befund A-20).

---

## 10. Tests und Prüfungen (Definition of Done)

| Prüfung | Werkzeug | Ort |
|---|---|---|
| Lib-Logik | `node --test test/` | `packages/ui/test` |
| Blade-Ausgabe (Attribute, IDs deterministisch, ARIA im Server-HTML, `wire:*` am richtigen Element, `$attributes` an der Wurzel) | Pest (`$this->blade('<milled:… />')`) | Host `tests/Feature/Milled/*` |
| Token-Lint (Raster, Typo-Skala, keine Hex/rgb, keine Utilities in Blade, `outline: none` nur mit Ersatz, Motion-Tokens) | `npm run lint:tokens` (`tools/lint-tokens.mjs`, Ausgangslage `tools/lint-baseline.json`) | `packages/ui/tools` |
| Kontrast aller Presets (Frost/Graphite) | `ui/test/contrast.test.js` | `packages/ui/test` |
| Abbild-Gleichstand | `ui/test/image.test.js` (Vergleich als `todo` bis zum Release-Schritt, A-18) | Monorepo |
| Doku-Gleichstand | Pest: gerendertes Beispiel = angezeigter Code (wie Commits „Docs-Code identisch“) | Host |

---

## 11. Versionierung

- Breaking Changes an Klassen, Props, Ereignissen oder Tokens nur mit einem Alias über eine Minor-Version (`0.x`) und einem Eintrag „Deprecated“ in der Doku-Seite der Komponente.
- Neue Tokens sind nicht breaking. Umbenannte Tokens bleiben eine Minor-Version als Alias in `theme.css` (Beispiel: `--shadow-milled-soft` → `--shadow-milled-1`).

# MEMORY – Milled (`@local/milled`)

> Zentrale Status-Datei. Wird nach **jedem** Arbeitsschritt aktualisiert, damit ein neues Kontextfenster nahtlos weiterarbeiten kann.

## 1. Projektziel
Wiederverwendbares NPM-Paket **Milled** (`@local/milled`) für den TALL-Stack (Tailwind v4, Alpine.js, Laravel, Livewire, Flux UI).
Es soll den kompletten Umfang von **Flux UI (Free) + Flux UI Pro** im Design des Mullion-Kits (Quelle: `https://www.dixi.agency/kit`, Entwürfe in `doc/entwuerfe/`) bereitstellen.

## 2. Arbeitsregeln (Kurzfassung)
- Nichts raten: Bei Unklarheit stoppen und fragen.
- Jeden Zwischenstand testen und mit **deutscher** Commit-Message committen.
- Doku und Code-Kommentare auf **Deutsch**, einfach erklärt (*was* und *warum*).
- Kein Push ohne ausdrückliche Anweisung.
- Dieses Verzeichnis `milled/` ist ein **eigenes Git-Repo** (`origin` = `https://github.com/DePepisto1011/milled-ui.git`). Das Laravel-Host-Projekt darüber ignoriert `/milled/`.

## 3. Quellen / Entwürfe (`doc/entwuerfe/`)
| Datei | Inhalt |
|---|---|
| `designvorschau1.png` | Übersicht: Theme-Umschalter „Frost · light / Graphite · dark“, Screen-Tabs, Chart-Stile (Halftone, Ridgelines, Skyline), Phone-Screens (390px) |
| `designvorschau2.png` | Wizard „New workflow“ (Review-Schritt): Stepper, Card, Detail-Liste, Checkbox, Buttons |
| `designvorschau3.png` | Tabelle „Workflows“: Tabs mit Zählern, Filter-Selects, Status-Pills, Pagination, Sidebar, Rail |
| `designvorschau4.png` | Wizard „Steps“: Sortier-Liste, Fokus-Ring, Selects, Checkbox, Switch, Side-Panel |
| `designvorschau5.png` | Phone „Overview“: Segmented Control, Stat-Card, Alert-Card, Tab-Bar unten |
| `designvorschau6.png` | Phone „Run detail“: Badge, Timeline, Primär-/Sekundär-Button, Fehler-Zustand |

## 4. Design-Tokens
### 4a. Aus dem CSS der Marketingseite `/kit` (exakt)
| Token | Light | Dark |
|---|---|---|
| `--bg` | `#FFFFFF` | `#08080A` |
| `--card` / `--card2` / `--card3` | `#F6F6F7` / `#F1F1F3` / `#E8E8EB` | `#111115` / `#1A1A20` / `#24242B` |
| `--ink` / `--ink2` | `#111113` / `#3A3B41` | `#F3F3F5` / `#CDCFD6` |
| `--mut` / `--mut2` | `#62646A` / `#55575E` | `#9C9EA6` / `#A8AAB2` |
| `--line` / `--line2` | `#ECECEE` / `#DCDCE0` | `rgba(255,255,255,.08)` / `rgba(255,255,255,.16)` |
| `--acc` (Marketingseite) | `#3D55F0` | `#8EA0FF` |
| `--ok` | `#237A3B` | `#6FD08C` |
- Fokus-Ring: `2px solid #12B2FD`, Offset 3px. Verlauf-Akzente: `#12B2FD` → `#4461F0`.
- Schriften Marketingseite: Geist, Geist Mono, Bebas Neue.
- Radien: Pills `999px`, Cards 24–28px, Inputs 14px. Border-Width Buttons 1.5px.
- Easing: `cubic-bezier(.3,1.4,.5,1)`; Hover `translateY(-1px … -4px)`; `prefers-reduced-motion` wird beachtet.

### 4b. Aus den Entwürfen (nur grob per Pixel-Probe aus JPG – **nicht freigegeben**)
Die Entwürfe zeigen das eigentliche Kit („Frost · light“) und weichen von der Marketingseite ab:
| Bereich | Ungefährer Wert | Hinweis |
|---|---|---|
| Hauptfläche | `#DBDFE2` | Hintergrund hinter den Cards |
| Sidebar | `#E7E9ED` | |
| Karten | nahezu weiß, weicher Schatten | exakter Wert offen |
| Aktiver Nav-Eintrag | `#F8F8F8` | weiße Pille mit Schatten |
| Select-/Feldfläche | `#DEE1E5` | eingelassen, kein sichtbarer Rand |
| Primär-Button / Rail | `#17191A` – `#2B2D31` | dunkle Pille mit Verlauf |
| **Akzent** | **Limette/Neongrün** (grob `#B9D351`–`#D4F53C`) | exakter Hex offen |
| Fehler | Rot/Orange (grob `#D34F34`) | |
| Schrift | geometrische Sans (wirkt wie *Outfit*) + Mono für Labels | **offen**, nicht raten |
| Radien | Cards ~24px, Buttons/Pills voll rund, Rail ~32px | zu prüfen |
| Besonderheiten | Dot-/Balken-Charts, gestrichelte Platzhalter-Karten, kleine Mono-Großbuchstaben-Labels | |

## 5. Geplante Ordnerstruktur
```
milled/
├─ MEMORY.md
├─ README.md
├─ package.json            (@local/milled, Exports css/js, Peer: tailwindcss v4, alpinejs)
├─ doc/entwuerfe/          (Design-Entwürfe)
├─ src/
│  ├─ theme.css            (@theme + Flux-Variablen)
│  ├─ components/*.css     (Overrides für [data-flux-*])
│  └─ index.js             (Alpine-Direktiven/Helfer)
├─ stubs/blade/            (Pro-Komponenten als Blade-Partials)
└─ playground/             (lokale Testseite)
```

## 6. Meilensteine (Vorschlag – wartet auf Freigabe)
| # | Meilenstein | Inhalt |
|---|---|---|
| M0 | Fundament | `package.json`, `README.md`, Build/Test-Setup, Playground-Grundgerüst, `.gitignore` |
| M1 | Theme & Tokens | `theme.css`: Farben, Fonts, Radien, Schatten, Light (Frost) + Dark (Graphite), Akzent zentral austauschbar |
| M2 | Actions | Buttons (alle Varianten), Button-Group, Dropdown, Context-Menu, Command-Palette |
| M3 | Formulare | Input, Textarea, Select, Combobox, Checkbox, Radio, Switch, Slider, OTP, Labels, Fehler |
| M4 | Pro-Inputs | Datepicker/Calendar, Timepicker, Editor, File-Upload |
| M5 | Layout & Navigation | Card, Modal, Drawer, Tabs, Accordion, Breadcrumbs, Sidebar/Navbar, Pagination, Popover, Separator |
| M6 | Feedback & Data | Badge, Alert, Toast, Tooltip, Avatar, Table, Skeleton, Progress |
| M7 | Charts & Kanban | Chart/Sparkline (Halftone etc.), Kanban/Sortables |
| M8 | Abschluss | Doku, Playground vollständig, Feinschliff, Version 0.1.0 |

Nach jedem Meilenstein: Test in Playground → Commit → Kontext-Reset vorschlagen.

## 7. Erledigte Schritte
- [x] Host-Projekt (Laravel/Herd) vorhanden, Root-Repo mit Initial-Commit
- [x] `milled/` angelegt, eigenes Git-Repo, `origin` = `milled-ui`
- [x] Entwürfe nach `milled/doc/entwuerfe/` verschoben und ausgewertet
- [x] `MEMORY.md` angelegt

## 8. Offene Fragen
1. **Lizenz/Verwendungszweck:** Mullion ist kommerziell (Weitergabe als UI-Kit/Theme untersagt). Nur privat/eigene Projekte, oder Weitergabe? Lizenz vorhanden?
2. **Akzentfarbe:** Welcher exakte Hex für Limette (Light + Dark)? Marketingseite nutzt Blau `#3D55F0`, Entwürfe zeigen Limette.
3. **Schriftart:** Welche Sans-Schrift und welche Mono-Schrift exakt? (Entwürfe ≠ Geist)
4. **Dark-Mode „Graphite“:** Es gibt keinen Entwurf dazu – Screenshots nötig.
5. **Flux Pro:** Ist `livewire/flux-pro` lizenziert/installiert? Stubs werden eigenständig gebaut.
6. **Komponenten ohne Vorlage** (Modal, Toast, Datepicker, Editor, Tooltip usw.): Screenshots aus dem Live-Preview nötig, sonst entscheide ich nicht selbst.
7. Meilenstein-Plan (Abschnitt 6) bestätigen/anpassen.

## 9. Nächster geplanter Schritt
Fragen aus Abschnitt 8 klären, Meilensteine freigeben, danach **M0** starten.

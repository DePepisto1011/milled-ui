# Milled – Phasenplan

Eigenständiges UI-Kit (`@local/milled`) für Tailwind CSS v4, Alpine.js und Laravel/Livewire. Keine Abhängigkeit zu Flux UI. Gestaltung: **hell und kühl** (Eisblau), das Dixi-Kit dient nur als Orientierung.

Den laufenden Stand pflegt [`../MEMORY.md`](../MEMORY.md). Dieses Dokument ist die Übersicht über alle Phasen.

## Arbeitsweise
- Jede Komponente entsteht gleichzeitig in der Docs-Seite (`/dashboard/docs`) mit allen Variationen.
- Jeder Zwischenstand wird getestet (Build, Feature-Test, Sichtprüfung) und mit deutscher Commit-Message committet.
- Nach jedem Meilenstein wird ein Kontext-Reset vorgeschlagen.
- Doku und Code-Kommentare sind auf Deutsch.

## Status auf einen Blick

| # | Meilenstein | Status |
|---|---|---|
| M0 | Fundament | ✅ erledigt |
| M1 | Theme & Tokens | ✅ erledigt |
| M2 | Actions & Menüs | 🔄 in Arbeit |
| M3 | Formulare | ⏳ geplant |
| M4 | Pro-Inputs | ⏳ geplant |
| M5 | Layout & Navigation | ⏳ geplant |
| M6 | Feedback & Daten | ⏳ geplant |
| M7 | Charts & Kanban | ⏳ geplant |
| M8 | Inhaltselemente | ⏳ geplant (Liste wartet auf Bestätigung) |
| M9 | Abschluss (Doku, Feinschliff, Version 0.1.0) | ⏳ geplant |
| M10 | Host-Layout und Menüs von Flux auf Milled umstellen | ⏳ geplant (am Schluss) |

## Phasen im Detail

### M0 – Fundament ✅
`package.json` (`@local/milled`, Exports, Peer-Dependencies), `README.md`, Playground, Einbindung im Host-Projekt, Docs-Gerüst unter `/dashboard/docs`.

### M1 – Theme & Tokens ✅
`src/theme.css` mit Farben, Radien, Schatten und Schriften (Präfix `milled`). Docs-Abschnitt „Theme & Tokens“.
Offen daraus: Dark-Mode „Graphite“, Schriftdateien (Inter, JetBrains Mono).

### M2 – Actions & Menüs 🔄
- Button: Varianten Primary, Secondary, Ghost, Danger, Icon; Größen sm/md/lg; Zustände Disabled und Loading
- Button-Group
- Dropdown
- Context-Menu
- Command-Palette

### M3 – Formulare ⏳
Input, Textarea, Select, Combobox (durchsuchbar), Checkbox, Radio, Switch, Slider, OTP/Pin-Input, Labels, Beschreibungen, Validierungsfehler.

### M4 – Pro-Inputs ⏳
Datepicker und Calendar, Timepicker, Rich-Text-Editor, File-Upload/Dropzone.

### M5 – Layout & Navigation ⏳
Card, Modal, Slide-over/Drawer, Tabs, Accordion, Breadcrumbs, Sidebar- und Navbar-Layouts, Pagination, Popover, Separator.

### M6 – Feedback & Daten ⏳
Badge, Alert, Toast (mit Queue), Tooltip, Avatar und Avatar-Gruppe, Data-Table (Sortierung, Filter), Skeleton, Progress.

### M7 – Charts & Kanban ⏳
Chart und Sparkline (z. B. Halftone-Stil), Kanban und Sortables.

### M8 – Inhaltselemente ⏳
Vorschlag (wartet auf Bestätigung oder Streichungen):
- **Seitenaufbau:** Hero, Feature-Grid, Feature-Liste, Logo-Leiste, Statistik-Leiste, CTA-Banner, Navbar-Header, Footer
- **Überzeugen:** Pricing-Tabelle, Testimonial, FAQ, Vergleichstabelle, Team-Karten
- **Dashboard:** Stat-Card, Aktivitäts-Feed, Status-Liste, Timeline, Fortschritts-Karte, Empty State, Alert-Karte
- **Formular-Muster:** Login/Registrierung, Newsletter, Kontaktformular, Einstellungs-Sektion, Wizard/Stepper
- **Inhalt:** Artikel-Karte, Medien-Karte, Code-Block mit Kopieren-Button, Callout, Seitenkopf

### M9 – Abschluss ⏳
Vollständige Doku, README-Feinschliff, Dark-Mode, Schriften-Einbindung, Version 0.1.0.

### M10 – Host-Layout auf Milled umstellen ⏳ (am Schluss)
Wunsch des Nutzers: Am Ende soll das **komplette Layout und alle Menüs von Flux durch Milled ersetzt** sein.
- Betroffen im Host-Projekt: `resources/views/layouts/app/` (Sidebar, Header), Benutzermenü, Navigation, Auth-Seiten (`layouts/auth/`, `pages/auth/`), Einstellungen (`pages/settings/`), Dashboard.
- Voraussetzung: M3 (Formulare), M5 (Sidebar, Navbar, Modal, Tabs …), M6 (Toast, Avatar, Tooltip) sind fertig.
- Ziel: Keine `<flux:...>`-Komponenten mehr in den Views. Danach kann Flux im Host entfernt werden (Entfernen von `livewire/flux` und `livewire/flux-pro` nur nach ausdrücklicher Freigabe).
- Vorgehen: Seite für Seite umstellen, jeweils mit bestehenden Tests absichern.

## Offene Entscheidungen
1. Liste der Inhaltselemente (M8) bestätigen oder anpassen.
2. Dark-Mode „Graphite“: Werte und Entwürfe.
3. Schriftdateien (Inter, JetBrains Mono) im Host einbinden?

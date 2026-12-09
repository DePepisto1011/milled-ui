# Milled – Phasenplan

Eigenständiges UI-Kit (`@local/milled`) für Tailwind CSS v4, Alpine.js und Laravel/Livewire. Keine Abhängigkeit zu Flux UI. Gestaltung: **hell und kühl** (Eisblau) plus Dunkelmodus „Graphite“. Das Dixi-Kit diente nur als Orientierung.

Den laufenden Stand pflegt [`../MEMORY.md`](../MEMORY.md). Dieses Dokument ist die Übersicht über alle Phasen.

## Arbeitsweise
- Jede Komponente hat in der Docs-Seite (`/dashboard/docs`) eine eigene Seite mit allen Variationen, Codebeispielen und den Eigenschaften (aus dem Komponenten-Kommentar).
- Jeder Zwischenstand wird getestet (Build, Feature-Tests, JS-Tests, Sichtprüfung) und mit deutscher Commit-Message committet.
- Doku und Code-Kommentare sind auf Deutsch.

## Status auf einen Blick

| # | Meilenstein | Status |
|---|---|---|
| M0 | Fundament | ✅ erledigt |
| M1 | Theme & Tokens | ✅ erledigt |
| M2 | Actions & Menüs (Button, Gruppe, Dropdown, Context-Menu, Command) | ✅ erledigt |
| M3 | Formulare (Field, Input, Textarea, Select, Combobox, Checkbox, Radio, Switch, Slider, OTP) | ✅ erledigt |
| M4 | Pro-Inputs (Calendar, Date/Time Picker, Editor, File Upload) + Code-Block + Icons | ✅ erledigt |
| M5 | Layout & Navigation (Card, Modal, Drawer, Tabs, Accordion, Breadcrumbs, Sidebar, Navbar, Pagination, Popover, Separator) | ✅ erledigt |
| M6 | Feedback & Daten (Badge, Alert, Toast, Tooltip, Avatar, Table, Skeleton, Progress) | ✅ erledigt |
| M7 | Charts & Kanban (Chart, Kanban, Sortable) | ✅ erledigt |
| M8 | Inhaltselemente (28 Bausteine) + Docs je Komponente | ✅ erledigt |
| M9 | Abschluss: Dunkelmodus, README, Version 0.1.0 | ✅ erledigt |
| M10 | Host-Layout und Menüs von Flux auf Milled umstellen | ⏳ offen (am Schluss, wartet auf Freigabe) |

## Was dazugekommen ist (auf Wunsch)
- Button-Variante **Outline** und **Outline Danger** (Text-Variante entfällt, Ghost ist bereits reine Text-Variante)
- **Icons** (Heroicons, MIT) mit eigener Komponente und Icons in Menüs
- **Code-Block** mit Kopieren-Funktion im Stil von `doc/entwuerfe/Codepreview.png`
- **Accordion** mit Icon vorn und Anzeige-Varianten rechts (Pfeil, Plus/Minus, keins)
- **Drawer im Stil der Sidebar**
- **Docs-Navigation** links mit einer Seite je Komponente (wie bei großen UI-Bibliotheken)

## M10 – Host-Layout auf Milled umstellen ⏳ (am Schluss)
Wunsch des Nutzers: Am Ende soll das **komplette Layout und alle Menüs von Flux durch Milled ersetzt** sein.
- Betroffen im Host-Projekt: `resources/views/layouts/app/` (Sidebar, Header), Benutzermenü, Navigation, Auth-Seiten (`layouts/auth/`, `pages/auth/`), Einstellungen (`pages/settings/`), Dashboard.
- Voraussetzungen sind erfüllt (Sidebar, Navbar, Modal, Tabs, Formulare, Toast, Avatar, Dropdown …).
- Ziel: Keine `<flux:...>`-Komponenten mehr in den Views. Das Entfernen von `livewire/flux` und `livewire/flux-pro` erfolgt nur nach ausdrücklicher Freigabe.
- Vorgehen: Seite für Seite umstellen, jeweils mit den bestehenden Tests absichern. Zuerst ein App-Shell-Layout (Sidebar + Kopfzeile + Inhalt) bauen.

## Offene Punkte
1. M10 starten (Freigabe nötig, weil es das Host-Projekt umbaut).
2. Schriftdateien (Inter, JetBrains Mono) im Host einbinden?
3. Dunkelmodus im Browser durchsehen und Feinschliff (Farben der Charts und Code-Einfärbung sind in beiden Themes gleich).

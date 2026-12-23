# MEMORY – Milled (`@local/milled`)

> Zentrale Status-Datei. Wird nach **jedem** Arbeitsschritt aktualisiert, damit ein neues Kontextfenster nahtlos weiterarbeiten kann.

## 0. AKTUELLER STAND (zuerst lesen)

- **Design-System-Refactoring (22.12.), Branch `refactoring/design-system` in Monorepo UND Host:** Audit und Vorgaben liegen in `docs/design-system/` (INVENTORY, UI-UX-AUDIT mit 499 Befunden, DESIGN-GUIDELINES, ARCHITECTURE-CONTRACT, tokens.v4.css), Regeln in `CLAUDE.md`. Stand vor dem Refactoring = `main` (Monorepo `f8d18de`, Host `8df48b4`). Nach jeder Welle wird in beiden Repos committet.
  - **Doku-Abgleich nach Welle 7 (23.12.):** Die Regeldokumente beschreiben jetzt den gebauten Stand: IDs nur über `Milled::id()` (kein uniqid/Str::random), Icon im Control xl = 20 px (`--milled-icon-xl` 24 px nur freistehend), Graphite `sunken` = #202025 (Abdunklung #141417 offen, A-16, in tokens.v4.css als ZIEL markiert), Status-Vokabular nach Vertrag 4.3 (kein `idle`), `variant` mit Farbnamen bei Button/Menu-Toggle/Header-Action/Announcement-Bar als bewusste Ausnahme (Vertrag 4.2), Vertrag ohne veraltete „Ist/neu/Ziel“-Stellen (bindHidden-Signatur, Milled::id-Reihenfolge, Farbvalidierung je Komponente, Kerne und Nutzer), INVENTORY.md per Skript neu erzeugt (209 Komponenten, Props nach Welle 6). Bei Abweichung tokens.v4.css ↔ theme.css gilt theme.css. Noch nicht gebaut: `.milled-icon-box` (Guidelines 3.3, SOLL) und `Milled\Color` (Vertrag 3.2).
  - **Welle 0 (Absicherung) erledigt:** `packages/ui/tools/lint-tokens.mjs` (12 Regeln, Ausgangslage `tools/lint-baseline.json`, `npm run lint:tokens` schlägt bei jeder Verschlechterung fehl, `npm run lint:tokens:update` übernimmt Verbesserungen). Ausgangszahlen: offgrid-spacing 285, raw-color 101, font-size-literal 268, z-index-literal 59, duration-literal 106, outline-none 22, color-mix 101, no-reduced-motion 16, blade-utility 196, blade-uniqid 29, blade-inline-style 52, blade-x-init-aria 5. Die Zahlen liegen über denen im Audit, weil der Lint auch inset/top/left und einzeilige Regeln zählt. Neue JS-Tests: `test/lint-tokens.test.js`, `test/contrast.test.js` (alle Presets Frost/Graphite), `test/image.test.js`. Vier `todo`-Tests stehen für bekannte Befunde: A-04 Akzent-Vererbung, A-16 line-control, A-07 Warnsymbol, A-18 Release-Abbild. JS: 219 bestanden, 0 fehlgeschlagen, 4 todo. Host: `tests/Feature/MilledContractTest.php` (22 Tests, wire:model-Platzierung).
  - **Neu gefunden in Welle 0:** `<milled:model-selector>` gibt `wire:model` gar nicht aus. `checkbox-group` und `radio-group` setzen es auf das `fieldset`. Beides kommt in Welle 3 (Livewire-Vertrag).
  - **Welle 1 (Fundament) erledigt:**
    - **theme.css additiv erweitert, alte Werte unverändert:** Flächen raised/field/scrim, line-control (≥ 3 : 1), hover/active/selected/selected-text/ring, {status}-hover/-subtle/-line, Spacing im Tailwind-Namespace, Insets, control-xl, control-pad, row, icon, density-step (noch ungenutzt), Shadows 0–4, Typo-Skala, leading/tracking/font-weight, Easing/Dauer (bei reduzierter Bewegung 0 ms), z-index-Stufen, Ring, radius-panel (auch in preset.js und preset.blade.php).
    - **Akzent-Vererbung behoben (A-04):** Akzent- und abgeleitete Tokens stehen in allen drei Blöcken. Eigene Akzentfarbe ohne Preset setzt man über `--milled-accent*`.
    - **Theme-Schalter:** neue Aliasse `[data-theme="frost"]` und `[data-theme="graphite"]`. Die Dark-Variante `@custom-variant dark` kommt jetzt aus theme.css, die eigene Definition in der App-CSS ist entfernt (A-19).
    - **Layer (A-01):** index.css importiert base in `layer(base)`, Komponenten in `layer(components)`, utilities in `layer(utilities)`.
    - **Bewusste Abweichung von tokens.v4.css:** keine Primitiv-Ebene, die Hex-Werte bleiben in den drei Blöcken. Grund: Docs-Seite Theme und Tests lesen die Hex-Werte direkt, MilledThemeTest sichert den Gleichstand.
    - **Sichtbare Änderung, bewertet als beabsichtigte Korrektur (C1-02):** Icons mit `size-*`-Klasse haben jetzt die angegebene Größe. Vorher waren sie durch `.milled-icon` ohne Layer immer 20 px, z. B. Mond/Kalender/Uhr in der Kopfzeile jetzt 16 px, Holzwerk-Logo 20 px. Sonst ist der Pixelvergleich (Edge headless, Docs, Button, Formulare, Theme, Galerie) identisch.
    - **Screenshot-Tool:** Das Herd-Screenshot-Tool scheitert an der App-CSS („unexpected EOF“), auch auf dem alten Stand. Visuelle Prüfung deshalb mit Edge headless.
    - **Tests:** JS 221 bestanden, 2 todo (A-07, A-18). Pest 587 bestanden, 2 übersprungen.
  - **Welle 2 (kritische Befunde) erledigt:** Vier Subagenten haben parallel auf getrennten Dateigruppen gearbeitet.
    - **Behoben:**
      - Elemente: C1-01 (Flaggen HR/MX/RS, Generator repariert), C1-02 (Icon-Grundregel als `:where` in base.css), C1-03 (Links immer unterstrichen, neue `variant="plain"`), C1-04 (Tooltip mit Esc), C1-05, A-07 (Warn-Icon im Alert über warning-text).
      - Overlays/Navigation: C3-01 (Fokusfalle und Scroll-Sperre der Befehlspalette, `trapFocus`/`cycleFocus` in lib/focus.js), C3-02 (`milled-close` für Suche und Befehlspalette, `overlayMatches` in dialog.js), C4-01..03/A-17 (eingeklappte Sidebar visuell versteckt statt `display:none`, title, aria-label), C4-05 (Handy-Menü: neue Alpine-Komponente `milledSiteHeader` in layout/site-header.js mit Fokus, Fokusfalle, Scroll-Sperre, Esc), C4-06 (Tab-IDs pro Instanz: id, dann wire:key, sonst Zähler; Platzhalter `__milled-tabs-id__`, weil @aware berechnete Werte nicht sieht).
      - Daten: C5-23, C5-46, C5-52 (Trace pending ohne Opazität, leerer Kreis), C5-62 (Carousel-Pausenknopf, lib/carousel.js).
      - KI/Sektionen/Editor/Kalender: C6-01 (stopMeter), C6-03/04 (keine Text-Opazität, Streifen bzw. Marke pulsiert), C6-05, C6-06 (Markdown-Bilder nur mit Prop `images`, auch Host-Liste), C7-01/02, C2-55 (Editor wire:ignore), C2-70 (Kalender-Fokus nach Monatswechsel, dazu Date-Picker `show()`).
    - **Teilweise behoben:** C5-24/C5-36 (wire:key aus id/name an Kanban-Karte/-Spalte, Sortable-Item, Widget, Widget-Spalte) und C5-45 (Map: wire:ignore am Canvas, Popup klont statt verschiebt). Offen ist jeweils das Nachziehen nach einem Morph, siehe Welle 3 (`onMorphed`).
    - **Bewusst nach Welle 3 verschoben (braucht die gemeinsamen Kerne):** C2-01, C2-21, C2-34/35, C2-63, C2-69, C5-01, C5-14, C4-04 (Sidebar nur einmal rendern, Off-Canvas auf Overlay-Kern).
    - **Doku:** Link-Seite (plain, Unterstreichung), Markdown-Seite (images) mit en.json-Übersetzungen.
    - **Pixelvergleich gegen Welle 1:** Erwartete Änderungen sind Link-Unterstreichung, Pausenknopf im Carousel und neuer `id`-Prop in der Tabs-Props-Tabelle. Sonst ist alles identisch, die Sidebar auch eingeklappt.
    - **Tests:** JS 239 bestanden, 1 todo (A-18). Pest 600 bestanden, 2 übersprungen. Lint-Ausgangslage aktualisiert: raw-color 99, outline-none 19.
    - **Hinweise für später:** sidebar-search nutzt noch `size-4 shrink-0`; nav-group, site-header und command nutzen noch `uniqid` (Welle 3). Tooltip noch mit `random_int` und `x-init`+`setAttribute` (Welle 3). Docs Tabs: Prop `id` erscheint automatisch in der Props-Tabelle.
    - **Korrektur:** `galerie/dashboard` gibt es nicht (404). Die Pixelvergleiche dieser Seite in Welle 1 und 2 waren deshalb ohne Aussage. Gültige Galerie-Namen stehen in config/milled-gallery.php (analytics, datentabelle, ki-chat, kanban, …).
  - **Welle 3 (gemeinsame Kerne, Livewire-Vertrag) erledigt:**
    - **Kerne (vom Haupt-Agenten gebaut):**
      - `Milled::id($prefix, $attributes, $explicit)`: Vorrang hat die ausdrückliche ID, dann das id-Attribut, dann wire:key, sonst ein Zähler pro Request bzw. pro Livewire-Komponente. Der Zähler wird vor jedem Livewire-Render zurückgesetzt (`Livewire::listen('render')` im ServiceProvider). Tests in MilledIdTest.
      - `lib/livewire.js` → `onMorphed(el, cb)`: hört auf `morphed` und `island.morphed`.
      - `lib/publish.js` → `bindHidden(root, input, read)`: liest über `boundValue` (Bindung statt zurückgesetztem value-Attribut) und meldet `blur` am versteckten Feld beim Verlassen der Komponente.
    - **Formulare:**
      - C2-01: Neue Klasse `Milled\FieldMarkup::describe()` setzt aria-describedby/-invalid/-errormessage/-required serverseitig am Element mit id=for; das x-init entfällt.
      - C2-21, C2-63, A-09: bindHidden in Toggle, OTP, Phone, Color-Picker, Kalender/Date-Picker, Time-Picker, Editor, Model-Selector, Select-Menu, Setting-Picker. Der Slider liest nach dem Morph neu.
      - C2-34/35 Select-Menu: stabile IDs, Optionen nach dem Morph neu aus data-* gelesen.
      - C2-69: Kalender ruft publish auf.
      - Model-Selector gibt wire:model aus.
      - checkbox-/radio-group: `FieldMarkup::bindGroup()` reicht wire:model an die Eingabefelder weiter.
      - Teilweise: Editor im HTML-Modus übernimmt Livewire-Werte nur beim Leeren (kein HTML-Bereiniger im UI-Paket).
    - **Overlays:**
      - A-10: Neuer Kern `lib/overlay.js` mit Stapel (nur das oberste reagiert auf Esc und Klick außen), Fokusfalle, Scroll-Sperre mit Zähler, Fokus-Rückgabe, optional inert, Ereignis `milled-overlay-state`, Alpine-Hilfe `milledOverlayTrigger`.
      - Nutzer des Kerns: Modal, Drawer, Command, Search, Handy-Menü des Site-Headers, Layout-Sidebar.
      - C3-04/05/07/09: gemeinsame Ebene `calc(var(--milled-z-modal) + var(--milled-overlay-layer))`.
      - C4-04: Sidebar wird nur einmal gerendert und ist unter 64rem selbst der Off-Canvas-Dialog; die Eingeklappt-Regeln gelten erst ab 64rem.
      - Trigger und Tooltip setzen ARIA im Server-HTML; Trigger haben einen neuen Prop `controls`.
    - **Daten:**
      - C5-01: Tabelle sortiert nach dem Morph erneut; table-row mit Prop `key` gibt wire:key aus.
      - C5-14: Chart-Tooltip-Daten stehen in `data-milled-chart-tip`.
      - C5-24 und C5-36 sind fertig: Kanban-Zähler und Widget-Grid-Layout nach dem Morph, Prop `key` als Alias.
      - C5-45 weitgehend: Map zieht Marker und Popups nach; Routen, Bögen und Cluster bewusst nicht.
    - **A-11 abgeschlossen:** blade-uniqid 0, blade-x-init-aria 0. Alle IDs kommen aus `Milled::id`.
    - **Offen:**
      - C3-08 (Drawer ohne x-modelable), C3-10/11/12 (Scrim-Farben fest im CSS: dialog/command/search).
      - Widget-Grid ist Inline-Alpine mit nachgebautem Morph-Hook; sollte nach `components/widget/widget-grid.js` umziehen.
      - Toggle-Group: verstecktes name-Feld wird beim Morph zurückgesetzt.
      - Docs Layout spricht noch von „Drawer“ (inhaltlich korrekt).
    - **Pixelvergleich gegen Welle 2:** Desktop (Docs, Layout, Select-Menu, Tabs, Modal, Galerie datentabelle/einstellungen/kanban/ki-chat) identisch. Galerie analytics weicht nur durch den Zeitpunkt der Diagramm-Animation ab. Mobil 430 px analytics identisch.
    - **Beobachtung (schon vorher so):** In Edge headless bei 430 px wirken die Karten in Galerie analytics rechts abgeschnitten. In Welle 5 (Responsive) im echten Browser prüfen.
    - **Tests:** JS 280 bestanden, 1 todo (A-18). Pest 636 bestanden, 2 übersprungen. Lint-Ausgangslage aktualisiert.
  - **Welle 4 (Raster, Größen, Tokens: Elemente und Formulare) erledigt:**
    - **Zentral (Haupt-Agent):**
      - Dichte als Pixelschritt: `--milled-density-step` in presets.json (step), preset.js (`DENSITY_TOKENS`) und preset.blade.php; die Höhen-Tokens werden im Preset-Bereich neu deklariert. Höhen werden nicht mehr mit `--milled-density` multipliziert (button, toggle, text-field, phone, color-picker).
      - Neues Token `--shadow-milled-thumb`. Avatar-Filterregel aus theme.css entfernt. Flash und Login-Card mit `live="auto"`.
    - **Elemente (Agent):** alle C1-Befunde; offen sind nur C1-14 (Ereignis milled-alert-dismissed) und C1-40 (Tooltip-Randerkennung, Umbruch vorhanden).
      - Button-Matrix xs–xl mit Radius control und Laden ohne Fokusverlust.
      - Badge 16/20/24/28, Kbd 16/20/24, Avatar 24–64, Flagge mit Höhe als Basis.
      - Alert: Prop `live`, Standard off.
      - Neue Klasse `Milled\Props::bool()`.
      - Marquee: Kopie per JS hinter wire:ignore, Pausenknopf standardmäßig an.
      - Kbd: Beschriftung je Betriebssystem über `html[data-milled-os]`.
    - **Formulare 1 (Agent):**
      - Input, Select, Textarea, Toggle mit `--milled-control-pad-*` und xl.
      - Fokus: Rand plus 1px-Ring.
      - Checkbox/Radio 16 (ab lg 20) mit 24px Trefferfläche; Switch 20×36.
      - Toggle-Group: versteckte Felder mit bindHidden. Bei type=multiple (x-for) ist das Überstehen eines Morphs nicht geprüft.
    - **Formulare 2 (Agent):** alle C2-Befunde dieser Dateien.
      - Optionszeilen 32px mit Radius small und Ring am aktiven Eintrag.
      - OTP 40×40, Kalender 32px-Zellen, Stepper 32.
      - Phone und Color standardmäßig gefüllt.
      - Editor-Fehler behoben: Schleifenvariablen überschrieben $value/$label.
      - Kontaktformular-IDs heißen jetzt `{formular-id}-name` (Breaking für Nutzer, die alte IDs referenzieren).
      - Offen: C2-33 (QuerySource), C2-84/85 (Preset-Cache/preset.js), gemeinsame `.milled-row`-Klasse.
    - **Entscheidung nach Pixelprüfung:** Die von den Agenten eingeführte Unterkante (line-control) bei gefüllten Feldern ist wieder entfernt. Bei Pillen-Radius war sie eine gebogene, auslaufende Linie. Regel jetzt (Guidelines 5.3): Gefüllte Felder brauchen ein sichtbares Label, Felder ohne Label nutzen variant="outline".
    - **Sichtbar geändert (bewusst):**
      - Icons in md-Buttons 16px.
      - Badge, Kbd, Avatar, Flagge, Checkbox, Switch, OTP und Kalender in der Matrix.
      - Alert-Tönung 12 %.
      - Label-Abstand 8px.
      - Button sm/lg Innenabstand 12/20.
      - Marquee-Pausenknopf unter der Leiste.
    - **Hinweise für Welle 5:** panel.css noch surface/input/raised (Ziel: raised, Schatten 3, Radius panel); color-picker.css enthält eine Carousel-Regel; Marquee und Widget-Grid sind Inline-Alpine (später als Alpine.data registrieren).
    - **Tests:** JS 301 bestanden, 1 todo (A-18). Pest 704 bestanden, 2 übersprungen.
    - **Lint:** offgrid 198 (vorher 285), font-size 198 (268), raw-color 59 (99), z-index 38, duration 92, outline-none 9, color-mix 77, no-reduced-motion 8, blade-utility 164 (196), inline-style 42.
  - **Welle 5 (Overlays, Navigation, Daten: Cluster 3–5) erledigt:**
    - **Zentral (Haupt-Agent):**
      - `components/panel.css`: `.milled-panel` (raised, Rahmen line, Radius panel, Schatten 3) und neue Zeilenklasse `.milled-row` (32px, Radius panel−4, Hover/Auswahl/aktiv/Fokus/Sperre).
      - Graphite-Schatten 3/4 ohne Ring (der Rahmen kommt von der Komponente).
      - Tokens `--color-milled-scrim-strong` (reduzierte Transparenz) und `--color-milled-on-scrim` (Text über Fotos); eingesetzt in dialog, command, search, shell und card.
      - Lint `no-reduced-motion` greift nur noch bei festen Dauern oder `infinite`.
      - Vertrag 6.5 ergänzt: milled-overlay-close, milled-action-bar-state, milled-tabs-change.
    - **Overlays (Agent):** alle C3-Befunde.
      - Teilweise: C3-18/21 (aria-controls nur über den Prop `controls`) und C3-53 (Action-Bar als group mit Pfeiltasten, ohne Roving).
      - Toast mit Pause und danger ohne Timeout.
      - Menü mit Typeahead und Home/End.
      - Modal-Breiten 400/560/720/960, Drawer 320/400/560.
      - Neu: `<milled:menu-group>`, `.milled-trigger`, `milled-float--{placement}`, `components/flash.css`.
      - Alle x-transition-Utilities ersetzt.
    - **Navigation (Agent):** alle C4-Befunde außer C4-33 (Prop-Umbenennung, Welle 6).
      - Tabs und Akkordeon mit Zustand im Server-HTML, Skip-Link.
      - Sidebar-Einträge 32, Knöpfe 32, Pagination 40 (Prop `livewire`), Site-Header 56.
      - Breakpoints 40/48/64/80rem, Karte mit Insets.
      - Die abgeschnittenen Karten bei 430px waren ein Headless-Artefakt (Windows erzwingt 504px Fensterbreite); echte Emulation ohne Überlauf. Für Mobil-Screenshots CDP-Emulation nutzen, nicht --window-size.
      - Vorschlag: `Milled::isCurrentUrl()` statt dreifacher Logik (nav-link, mobile-nav-item, nav-menu).
    - **Daten (Agent):** alle C5-Befunde außer C5-33 (Rückgängig beim Löschen braucht ein Vertragsereignis).
      - Teilweise: C5-17 (oklch-Palette im Browser prüfen) und C5-70 (code-block mit light-dark(), 12 Hex).
      - Widget-Grid als `milledWidgetGrid` und `milledWidget`, Marquee als `milledMarquee` registriert.
      - Tabelle mit Zeilen 40, Kopf 32 und size sm/lg; Kanban-Spalte 288; Item-Zeilen 56.
      - Timeline-Regel aus page-header.css umgezogen (C4-61).
    - **Breaking:**
      - `Column::cellClass()` liefert `milled-table__cell--end/--center`.
      - Login-Card-Feld-IDs pro Formular.
      - map-popup mit Schließen-Knopf.
      - Kontaktformular-IDs (Welle 4).
    - **Bekannte Blade-Eigenheit (kein Regress):** Text direkt nach `</x-slot:…>` in derselben Zeile wird zu `@endslotText`. Mit Zeilenumbruch kein Problem.
    - **Offen für spätere Wellen:**
      - Tokens `--color-milled-code-*` und `--shadow-milled-edge` (fixierte Tabellenspalten).
      - Docs-Previews nutzen noch `size-4`/`style` (Welle 7).
      - Neue Props dokumentieren (Welle 7).
    - **Pixelvergleich:** Header 56px verschiebt alle Seiten. Geprüft: Docs Table, Analytics, Shop-Navigation, Modal, Dropdown, Card, Tabs; keine Fehler gefunden.
    - **Tests:** JS 330 bestanden, 1 todo. Pest 747 bestanden, 2 übersprungen.
  - **WICHTIG zur Sichtprüfung (23.12.):** Die Seite lädt die gebaute CSS aus `public/build`, nicht den Vite-Dev-Server, obwohl `public/hot` existiert. Vor jedem Pixelvergleich und nach jeder Welle muss `npm run build` laufen.
    - Welle 5 wurde ohne Build verglichen. Der Vergleich Welle 5 → 6 lief danach mit Build auf beiden Seiten: Tabelle, Modal und Dropdown sind gleich geblieben, also hat Welle 5 dort nichts kaputt gemacht.
    - Beim stash -u stört `storage/framework/vite.down` (Laufzeitdatei des Dev-Servers): pop bricht ab und behält den Stash. Inhalt danach immer per `git hash-object` prüfen.
  - **Welle 6 (KI, Seitenbausteine, Prop-Taxonomie) erledigt:**
    - **Zentral (Haupt-Agent):**
      - `Milled\Props::size/tone/toneOr/status/deprecated`: alte Namen gelten als Alias, Hinweis nur im Debug-Log.
      - Tokens `--color-milled-code-keyword/-tag/-attr/-number/-function/-variable` je Theme, mit Kontrasttest ≥ 4,5 : 1 auf code-bg.
      - Galerie Preise und Docs Pricing mit `discount="-20 %"`; der Rabatt war nach der Umstellung verschwunden.
    - **KI (Agent):** alle C6-Befunde.
      - Teilweise: C6-08 (chat-loader live muss in chat-conversation selbst gesetzt werden) und C6-22 (Tooltip-Prop describe=false fehlt).
      - Status nach Vertrag 4.3: chat-tool `state` → `status`; output-denied wird skipped.
      - loader `color` → `tone`.
      - Neuer Helfer `focusAfterHide` in lib/focus.js; lib/attachment.js; milledAttachment und milledAttachmentGroup registriert.
      - Fehler behoben: Die chat-tool-Freigabeknöpfe gaben `@js` wörtlich aus.
    - **Seitenbausteine (Agent):** alle C7-Befunde außer C7-35 (Doku).
      - Neue `section.css` mit `.milled-section` (64/96/144) und Sektionskopf über die Props overline/title/description/level.
      - `level` überall, tone über Props, Kartenflächen einheitlich, Hero mit Display-Typo.
      - SEO: Canonical, hreflang, OG/Twitter.
      - Preis-Währung nach Sprache („19 €“ in de), Rabatt nur noch über Prop `discount`.
    - **Prop-Taxonomie (Agent):**
      - alert tone/variant, badge, progress und progress-card tone, toggle tone und md, size base/default → md (Props::size überall), timeline-item status (active → running), status-item tone, badge-tone an nav-link/mobile-nav-item/nav-item/nav-group, card category-tone, Column::badgeTone.
      - Alle Booleans über Props::bool.
      - Host: 171 Stellen in 52 Views auf die neuen Namen umgestellt. Doku-Texte nennen die Deprecation. Badge-Anker jetzt `#tone`.
      - Toggle mit freier Farbe: Der Wert wird jetzt geprüft (vorher CSS-Injection möglich).
    - **Entscheidungen des Nutzers (23.12.):**
      - (1) Ja: Status `stopped` ist in Vertrag 4.3 aufgenommen.
      - (2) Ja: chat-attachment `ready` = wartet auf Upload, Standard `done` (Bruch dokumentiert in Vertrag 4.3).
      - (3) Ja, in Welle 7 aufnehmen: Alert-Ton `neutral`; card/widget `tone="default"` in die Tonliste bzw. als neutral abbilden; `Milled::toast()`/`Milled::alert()` mit `tone` (variant als Alias).
  - **Welle 7 (Abschluss) erledigt:**
    - **Paket (Agent):**
      - Entscheidungen umgesetzt: Alert `neutral`; card/widget tone neutral|primary|accent mit `default` als Alias; `Milled::toast/alert(tone:)`, `Milled::TOAST_TONES`, `messageTone()`; `milledToast({ tone })`.
      - Restbefunde: C1-14 (`milled-alert-dismissed`), C1-40 (Tooltip klappt am Rand um, `milledTooltip`), C6-22 (Tooltip `describe`), C6-08, C5-33 (`undo()` im Kanban-Löschereignis), C3-18/21 (aria-controls automatisch), C3-53 (Action-Bar als toolbar mit Roving-Tabindex), C2-33, C2-84 (`Ui::presets()` mit Cache), C2-85.
      - Toggle-Group multiple: versteckte Felder hinter wire:ignore.
      - Fehler aus Welle 5 behoben: scroll-area-Masken verwiesen auf sich selbst, die weichen Ränder fehlten.
      - Titel-Liste in base.css ergänzt; Lint raw-color und outline-none auf 0.
    - **Doku (Agent):**
      - Alle Seiten, Vorschauen und die Galerie auf die neuen Props umgestellt; `size-4` an Button-Icons entfernt; `close-button` in Overlays.
      - Neue Erklärblöcke für die Props der Wellen 3–6; Theme-Seite mit 8 neuen Token-Blöcken (Werte aus theme.css gelesen).
      - Neue Seite `docs/design-system` mit Raster, Matrix xs–xl, Radien, Elevation, Bewegung, Taxonomie und „Änderungen in 0.5“.
      - lang/en.json: 88 neue Einträge.
    - **Haupt-Agent:**
      - Doku für Toast/Flash/Kanban auf `tone:`; Alert neutral, Tooltip (Esc, Rand, `describe`) und Action-Bar-Tastatur beschrieben.
      - Umbenennungsliste ergänzt (card/widget default, toast).
      - Alter Fehler behoben: Die Image-Doku brach an `src="` ab (nicht maskierte Anführungszeichen).
      - input/select-Kopf auf xs–xl; Umsetzungsstand in UI-UX-AUDIT.md.
    - **Offen (siehe Umsetzungsstand im Audit):**
      - A-16 Teil (Graphite sunken abdunkeln: eigene Entscheidung).
      - A-18 (Release-Sync), C2-57, C2-62 (Teil), C5-17 (Browser), C5-45 (Teil).
      - Host-Views lesen presets.json noch direkt; könnten auf `Ui::presets()` umsteigen.
    - **Tests:** JS 363 bestanden, 1 todo. Pest 847 bestanden, 2 übersprungen.
  - **Fix nach Welle 7 (23.12., vom Nutzer gemeldet):** Im Drilldown-Handy-Menü fehlten auf Unterebenen der Zurück-Knopf und der Name.
    - Ursache: Unterebenen stehen im DOM in der Liste der Elternebene, und diese trägt `milled-scroll-fade`. Die CSS-Maske gilt für alle Nachfahren und schnitt die Kopfleiste ab, die über dem Rahmen der Liste liegt; seit der Reparatur der scroll-area-Masken in Welle 7 wieder wirksam.
    - Fix in navigation.css: `.milled-mobile-nav__list:has(.milled-mobile-nav__level:not([style*='display: none'])) { mask-image: none }`.
    - Prüfung: per CDP (Edge headless) zwei Ebenen tief geprüft, Regressionstest in test/mobile-nav-css.test.js.
    - **Für Welle 7:**
      - Docs nutzen teils noch alte Props (hero eyebrow-variant, bento tone=sunken|plain, KI-Seiten state=/color=/status=complete).
      - Neue Config-Schlüssel dokumentieren: milled.seo.canonical_query, theme_color_dark, image_width, image_height.
      - base.css-Titelliste um `.milled-section__title` und `.milled-bento__title` ergänzen.
    - **Pixelvergleich (mit Build):** Alert und Badge gleich. Hero mit mehr Luft. Preise mit Währung nach Sprache. KI-Chat mit Text 16px.
    - **Tests:** JS 347 bestanden, 1 todo. Pest 830 bestanden, 2 übersprungen.

- **Stand 16.12. abends (Aufräumlauf, Map, Card, Hinweise):** Erledigt und committet: Anpassen-Schalter = <milled:switch>; x-milled-dismiss (Esc/Klick aussen) in 10 Komponenten; .milled-panel (Optik schwebender Flaechen); close-button; lib/storage.js; menu-item/command-item ein Element; setting-picker ueberspringt gesperrte Optionen, Modell-Auswahl nutzt lib/select-menu.js (Pille statt Haken); Prompt-Input voice (halten zum Sprechen, Wellenanzeige mit Mikrofonpegel in der Werkzeugzeile); Docs-Gruppe Navigation, Seite heisst Mega-Menü; Map = MapLibre GL + OpenFreeMap (lazy, Hell/Dunkel, Marker/Popup/Route/Arc/Cluster, Handy geprueft); Card zusammengelegt (image, href, inset, container queries; article-card/media-card entfernt; Widget = Huelle um card inset); Badges auf getoenten Karten lesbar; Alert = box/bar/card (callout, alert-card entfernt), Toast = schwebendes Alert; Statusfarben als feste Tokens (info blau, success gruen, warning gelb, danger rot) mit info-Variante bei Badge/Progress/Loader/Sidebar-Badge, Abschnitt auf der Theme-Seite. Installationsanleitung fuer eine andere Herd-Instanz: INSTALLATION.md im Projektstamm.
- **Noch offen (aus dem Audit):** Icon-Kaestchen in >=10 Varianten vereinheitlichen; Overlay-Basis (Fokusfalle in dialog.js/search.js/command, modal/drawer nahezu gleich); Esc/Klick-aussen in Modal, Drawer, Search, Command, Autocomplete, Sidebar-Flyout, Widget, Navbar, Menu-Toggle, Action-Bar, Map noch mit eigener Logik; Hover-/Aktiv-Toene uneinheitlich; Auswahl-Komponenten abgrenzen (Entscheidungsblock in den Docs); Markierung gewaehlter Eintrag bei Select-Menue/Setting-Picker wie bei der Modell-Auswahl.

- **Kleine Fehler, Runde 1 (16.12.):** Handy geprüft (Website-Drilldown, Galerie-Menü, Artikel-Kopfzeile, Kaufen-Leiste mit 32-px-Elementen): ok. Behoben: Menü-Fuß nicht abgeschnitten (--milled-site-header-mobile-height), Zurück-Reiter im Vollbild als schmaler Rand-Reiter links Mitte. Höhen: Nav-Punkte in Kopfzeile/Navbar 32 px, Modell-Auswahl im Prompt 32 px; Prüfskript über alle 17 Galerie-Bildschirme ohne Abweichungen. Handarbeit ersetzt: Einstiegs-Kacheln (milled:item), Ergebnisleiste (milled:card), Herkunft (item-group), Produktliste (item-group). Offen: Kategoriekarten der Kategorieübersicht bewusst handgebaut (ganze Karte klickbar + Links darin), Presets-Seite und Docs auf Handy prüfen.

- **Premium-Looks zurückgestellt (16.12.):** Glassmorphism ist aus presets.json, Preset-Seite, Docs und Tests genommen, bis die kleinen Fehler behoben sind. Look-Infrastruktur bleibt (Dimension look mit nur lach, Code-Anhang l, Picker erscheint erst bei mehr als einem Look). Der fertige Glas-Look samt Style liegt in doc/entwuerfe/premium-glas.json (mit Anleitung zum Wiedereinsetzen; enthält die überarbeiteten Glas-Buttons). Offen für später: Glas wirklich Premium machen (Tabs, Badges, Switch, Akkordeon, Handy, Leistung).

- **Looks reduziert (16.12.):** Nur noch lach und glas (Glassmorphism, Premium, Code m1583106l1 = Graphit + Petrol wie der Standard). Neumorphism und Liquid Glass entfernt. Bei aktivem Look ruht die Schatten-Einstellung (normalizePreset setzt shadow auf Vorgabe, Picker gesperrt mit Hinweis). Überlagerungen im Glas-Look voll deckend, Leisten 92 %. Ebenen: <main> der Website isolate (Seiteninhalt kann den Header nicht überdecken), Preset-Leiste z-40, nicht angeheftete Site-Header z-30.

- **Looks / Premium-Styles (16.12.):** Neue Preset-Dimension look (flach, neumorph, glas, liquid), Code-Anhang l + Index (Reihenfolge s, i, l, x). Daten in presets.json (look[].light/dark Variablen + css mit {S} als Bereich), erzeugt von preset.js und preset.blade.php (beide gespiegelt) und in der Routen-/JS-Prüfung (Regex) sowie Icons::setFromCode berücksichtigt. Styles 
eumorph (m1003230l1), glas (m1423106l2), liquid (m1013240l3) mit premium: true, Abzeichen Premium im Style-Picker (Picker-Option adge). Docs-Block auf der Theme-Seite. Ebenen/Deckkraft (16.12.): Überlagerungen (Menüs, Mega-Menü, Dialog, Suche …) im Look fast deckend (97 %), Kopfzeilen eigene Ebene (z-index), Flächen mit offenem Menü rücken per :has/:focus-within nach vorn. Überarbeitung nach Apples Leitlinien (Liquid Glass: Glas nur auf einer Ebene, nicht Glas auf Glas; Glanz nur an kleinen Teilen wie Leisten/Menüs/Buttons, Flächen ruhig mit Kantenlicht): Widget-Rahmen und Spalten ohne eigene Unschärfe, Listen/Tabellen in Flächen ohne zweite Schachtel. Für die Looks gibt es keine passenden Skills im System (geprüft). Offen: Looks auf weitere Komponenten ausweiten (Tabs, Switch, Accordion …), Handy/Performance von backdrop-filter prüfen, ob Premium später Lizenz/Freischaltung braucht.

- **Kanban bearbeitbar (16.12.):** <milled:kanban :editable>: Spalten hinzufügen/umbenennen (Stift, Doppelklick)/verschieben (Griff, Alt+Pfeil)/löschen (Karten wandern in Nachbarspalte, Rückfrage, letzte bleibt), Karten hinzufügen/umbenennen/löschen; Vorlagen per <template>, Slot 
ew-card für eigene Kartenform, Karten brauchen data-milled-card-title. Ereignisse milled-kanban-* (move, card-add/edit/delete, column-add/rename/move/delete). Kein Speichern im Browser (Livewire/Server über die Ereignisse). Gallery-Kanban und Docs nutzen es. Danach angepasst an das Widget-Raster: Schalter Anpassen über dem Board (Klassen milled-widget-board__* mitgenutzt), Bearbeiten-Elemente und gestrichelte Umrisse nur bei aktivem Schalter (milled-kanban--editable per Alpine am Container x-ref=board).

- **Widget-Raster mit Anpassen-Modus (16.12.):** Höhe angleichen entfernt. <milled:widget-grid :editable name> hat Schalter Anpassen, Verschieben per Maus (HTML5-DnD) und Alt+Pfeiltasten am Griff, Reihenfolge in localStorage, Zurücksetzen; Griff und Stift sitzen fest oben rechts (.milled-widget__controls). **Umgesetzt danach:** Spalten-Container <milled:widget-column name span> mit mehreren Widgets übereinander (Breite gehört der Spalte, Stift in der Spaltenleiste), Ziehen auch zwischen Spalten, X entfernt ins Katalog-Slot, Widget hinzufügen setzt ein (in die erste Spalte); Spalten lassen sich hinzufügen (Vorlage <template x-ref=newColumn>) und entfernen (Widgets in den Katalog, letzte bleibt); Layout {columns:{id:{span,widgets}},removed,catalog} in localStorage milled-widget-grid-{name}. Dashboard: Hauptspalte 8 (Verlauf, Seiten), Nebenspalte 4 (Geräte, Herkunft), Katalog: Beste Seite, Stärkster Tag. Offen: weitere Widget-Typen für den Katalog, Layout pro Nutzer auf dem Server speichern.

- **Morgen zuerst: Widget Höhe angleichen überarbeiten:** Aktuell nur Stretch (data-equal, Inhaltsfläche wächst). Gewünscht: auch der Inhalt soll sich mitbewegen/verteilen (z. B. Inhalt unten ausrichten, Diagramme und Listen füllen die Höhe, evtl. Übergang), nicht nur die Fläche strecken. Mit dem Nutzer klären, was sich bewegen soll.

- **Widget-Raster:** <milled:widget-grid> (12 Spalten) + Widget-Optionen span, esizable (Stift öffnet Breitenauswahl 3/4/6/8/9/12, Leiste zeigt belegten Platz), 
ame (merkt die Breite in localStorage), spans. Dashboard nutzt es (Verlauf 8, Geräte 4, Seiten 6, Herkunft 6). Höhe angleichen je Widget: Prop equal und Schalter hinter dem Stift (wird mit 
ame gemerkt).

- **Stand 15.12. (Feierabend), morgen weiter:** Alles committet (Host 88a6e0c, Paket-Repo aktuell), nichts gepusht. Pest 462 grün (2 übersprungen, 4 risky); JS-Tests (
ode --test test/ in packages/ui) in dieser Sitzung nicht mehr ausgeführt, morgen als Erstes laufen lassen.
  - Offen/Ideen: (1) Handy-Ansicht von Galerie-Menü, Drilldown der Website und Kaufen-Leiste im Browser prüfen; (2) alle Galerie-Beispiele auf Handarbeit statt Elemente durchsehen (z. B. Link-Kachel Produktberater in der Kategorieübersicht) und fehlende Elemente anlegen; (3) gleiche Höhen in allen Galerie-Beispielen prüfen; (4) data-bleed (Vollbild-Kopf) ggf. auch für Seiten ohne Kopf; (5) Links in Karten standardmäßig in Textfarbe (aktuell ariant=subtle`); (6) Hinweisleiste ink ist im Dunkelmodus hell (Absicht, ggf. fest dunkel anbieten); (7) alter JSON-Import ccent als Primärfarbe, Docs Loader/Link erwähnen ccent noch nicht; (8) Dashboard auf <milled:widget> umgestellt (Verlauf mit Legende und Schimmer, Geräte, Seiten, Herkunft); im echten Browser mit Login ansehen; (9) Nutzer prüft ab 16.12. jede Komponente und notiert Funde: danach erster Korrekturlauf.

- **glow-card** (layout/glow-card.css): getönter Rahmen + helle Fläche + Farbschimmer oben rechts; gemeinsame Optik der Startseiten-Kacheln, <milled:nav-feature> (tone primary|accent) und neuer Optionen rame/glow an <milled:card> sowie glow am <milled:widget>. Mega-Menü-Karte füllt die Höhe, Inhalt unten.

- **Eigenes Icon-Set milled:** (packages/ui/icons/milled/outline, 21 Icons im Heroicons-Stil, Name = Galerie-Schlüssel bzw. Typ), Anmeldung weiterer Sets über Icons::registerSet(name, ordner) (nur mit Präfix, nicht in der Preset-Auswahl). Galerie-Menü der Website nutzt sie. Vollbild-Seite lädt @livewireScripts (sonst kein Alpine: Tabs tot). Kaufen-Leiste: alle Elemente Größe sm (32 px).

- **Neu (Shop-Kopfzeile, Galerie):** <milled:announcement-bar> (wechselnde Hinweise oder alle nebeneinander, Pause/Zurück/Vor), <milled:header-actions>/<milled:header-action> (Icons mit Zähler, optional Beschriftung), <milled:nav-feature> (wechselndes Widget im Mega-Menü, nutzt open des Nav-Menüs). Galerie-Beispiele (shop-navigation, kategorieuebersicht, artikel) nutzen sie; Artikelseite mit Mega-Menü, Drilldown-Handy-Menü und Kaufen-Leiste. Website-Navigation (layouts/site.blade.php): Mega-Menüs Komponenten und Galerie, Drilldown-Handy-Menü. Jeder Galerie-Bildschirm auch im Vollbild (/galerie/{name}/vollbild, Route gallery.full). Hell festsetzen: data-milled-theme=light` am html gewinnt gegen .dark (theme.css, Docs-Seite Theme).

> **Neuester Stand steht ganz unten im Abschnitt „STAND 15.12.2026 (Ende) – hier weitermachen“.**

### Stand 10.12.2026 (Ende des Tages), Version 0.4.0, nichts gepusht
Letzte Commits: Paket `6e5f531`, Host `d1e5408`. Tests: Pest 287 grün (2 übersprungen), JS 101 grün.
Heute erledigt (alles committet):
- Kurzschreibweise `<milled:button>` überall (register.php mit Vorverarbeiter); Sprachen de/en (`lang/`, `__('milled::milled.…')`,
  JS-Texte über `src/lib/i18n.js`, App auf `APP_LOCALE=de` + `lang/de.json`).
- Docs-Übersicht als Karten mit Mini-Vorschau je Komponente (`resources/views/docs/previews/*.blade.php`, Baustein `x-preview-card`,
  Zoom `x-docs.preview-zoom`); Startseite mit Vorteils-Karten, Galerie-Ausschnitt und Premium-Kennzahlen (`site/home-stats`,
  Zähler `siteCounter` in `resources/js/app.js`).
- Website-Kopfzeile mit Datum, Uhrzeit, Version (`partials/app-status`); Hell/Dunkel als ein Icon-Knopf (Gegenteil, bei Gleichstand
  mit dem System zurück auf System; `window.milledToggleAppearance`).
- Preset-Optionen neu: Schatten (aus/soft/raised, Tokens `--shadow-milled-surface` und `--shadow-milled-control`, Code-Anhang `s`)
  und Icons (heroicons/tabler/lucide, Code-Anhang `i`). Anhänge stehen nur bei Abweichung vom Standard im Code.
- Icons: SVG-Dateien in `icons/` (Heroicons komplett 324 × outline/solid/mini/micro; Tabler/Lucide-Gegenstücke laut `icons/map.json`),
  Klasse `blade/Icons.php` (`Milled\Icons`), `<milled:icon name variant set stroke>`, Präfix `tabler:`/`lucide:` (auch aus
  node_modules der App), `Icons::presetUsing()` im AppServiceProvider (Installer trägt es ein). Docs-Seite Icons mit Suche.
- Charts animiert (`src/components/chart.js`, Prop `animate`, ohne JS/bei reduzierter Bewegung sofort fertig).

### Charts (15.12.2026, Vorbild HeroUI Pro, ohne Code zu übernehmen)
- Schritt 1 erledigt: Tooltip-Karte, Hilfslinie, zartes Raster, stroke/dots/tooltip-Props, Palette aus Preset-Akzent (relative Farben).
- Schritt 2 erledigt: stacked (Balken/Fläche, Tooltip mit Summe), horizontal (Balken), chart-round für donut/pie/radial/gauge (Props center, caption, max, thickness); <milled:chart type=...> leitet dorthin weiter.
- Schritt 3 erledigt: Kombi-Diagramm (type=composed, Prop types je Reihe bar/line/area) und Radar (chart-radar, Props max, levels, fill; Tooltip nach nächster Achse).
- **Charts Schritt 4 (vom Nutzer: unbedingt festhalten, auch wenn er es selbst nicht nutzt; später umsetzen):**
  (1) Zahl in der Mitte von Donut/Radial/Tacho zählt hoch (wie `siteCounter`; Screenreader/ohne JS/reduzierte Bewegung sofort Endwert);
  (2) weicher Übergang bei neuen Daten mit Livewire (Balken/Ringe/Segmente gleiten von alter zu neuer Form, Linien nur bei gleicher Punktzahl;
  größter Brocken); (3) Docs-Vorschau-Karte `previews/chart.blade.php` mit Donut oder Balken+Linie statt flacher Fläche (sehr klein).
- Offen (alt): Schritt 4 Zahl in der Mitte zählt hoch, weicher Übergang bei neuen Daten (Livewire); Docs-Vorschau-Karte (previews/chart) evtl. mit Donut.

### Neue Docs-Gruppe "KI" (Nutzer 15.12., Vorbild HeroUI Pro AI-Komponenten; nur Beschreibungen als Vorbild, eigener Code und eigene Optik)
Gewünscht: Agent Progress, Approval Card, Chain of Thought, Chat Attachment, Chat Conversation, Chat List View, Chat Loader, Chat Message,
Chat Message Actions, Chat Source, Chat Tool, Code Block, Loader, Markdown, Model Selector, Prompt Input, Prompt Suggestion, Reasoning, Text Shimmer.
**Phase 1 erledigt (15.12.): text-shimmer, loader, chat-loader, chat-message + chat-message-actions, chat-source + chat-sources, prompt-suggestion(+item), chat-list-view(+item); Ordner blade/components/ai/, src/components/ai/ai.css; Docs-Gruppe KI; Avatar zeigt Großbuchstaben-Kürzel (KI) ganz. Vorhanden und wiederverwendbar: trace (Schritte mit Status) für Chain of Thought.**
**Phase 2 erledigt (15.12.): reasoning + chain-of-thought(+step), agent-progress(+task), chat-tool(+group), approval-card; JS src/components/ai/ai.js (autoCollapse beobachtet data-status, approval); Ereignisse milled-approval, milled-approval-dismiss, milled-chat-action, milled-prompt. Phase 3 und Galerie-Bildschirm KI-Chat sind erledigt, Phase 4 (Markdown) ebenfalls.**
Geplante Phasen (Blade + Alpine, Zustand kommt per Prop `status` vom Server/Livewire; Streaming per Livewire `wire:stream`; a11y: aria-busy,
role=log/aria-live polite, reduzierte Bewegung, de/en-Texte):
1. Basis: text-shimmer, loader (sparkle/dots/pulse/infinity), chat-loader, chat-message (+ chat-message-actions), chat-source(s), prompt-suggestion, chat-list-view.
2. Denken/Agent: reasoning + chain-of-thought, agent-progress, chat-tool (+ Gruppe), approval-card.
3. Eingabe: prompt-input (Textarea wächst, Senden-Zustände, Toolbar, Anhänge, Warteschlange, Drag&Drop) + chat-attachment (+ Gruppe), model-selector, chat-conversation (Stick-to-bottom, Scroll-Knopf).
4. **Erledigt (15.12.): Markdown** als <milled:markdown> mit PHP-Klasse Milled\Markdown (blade/Markdown.php, league/commonmark aus Laravel, GitHub-Variante: Tabellen, Durchgestrichen, Aufgabenlisten): HTML entfernt, unsichere Links entschärft, externe Links mit noopener im neuen Tab, Codeblöcke als <milled:code-block> mit Sprache als Titel, Streaming repariert offene Codeblöcke/Inline-Code/Fett und hängt einen Cursor an. Code-Block konnte Kopieren und Sprache schon. Offen: Tippmaschinen-Effekt auf dem Client (bewusst nicht gebaut: Livewire-Streaming reicht), Token-Feld (@/Befehle) und Warteschlange sortieren im Prompt Input, Bilder-Stapel bei Anhängen.
Dazu: Gruppe "KI" in config/milled-docs.php (Familien), Mini-Vorschauen, Galerie-Bildschirm "KI-Chat", Tests. Existiert schon: code-block, avatar, badge, skeleton, kbd, accordion, popover, select-menu.

**Danach (Nutzer 15.12.): Widget und Map** als weitere Inhaltselemente (Vorbild https://heroui.pro/docs/react/components/widget und .../map; vorher die Seiten lesen, Karten-Technik klären: ohne externe Kartenkacheln/Tracker, DSGVO).

### Weitere Wünsche (Nutzer 15.12., festgehalten, noch nicht umgesetzt)
- **Action Bar** (https://heroui.pro/docs/react/components/action-bar): schwebende Leiste für Kontextaktionen, z. B. Sammelaktionen bei Auswahl in
  Tabellen/Listen: erscheint animiert (open), Teile Prefix (Anzahl als Badge), Content (Knöpfe), Suffix (z. B. Auswahl aufheben), Trenner dazwischen;
  Responsive: Beschriftungen unter 640 px nur noch für Screenreader (Knöpfe werden Icon-Knöpfe). Soll mit der Tabelle zusammenspielen (Auswahl -> Leiste).
  Ideen für Milled: `<milled:action-bar :open>` mit `prefix`/`suffix`-Slots, an den Zustand der Tabelle gekoppelt (Ereignis `milled-table-selection`),
  position fixed unten mittig, aria-live für die Anzahl.
- **Tabellen** (Vorbild https://heroui.pro/docs/react/components/data-grid; Milled-`table` erweitern, kein neues Paket): (1) **Zeilen auswählen**
  (Einzel- und Mehrfachauswahl, Checkboxen mit „Alle auswählen“ im Kopf, ausgewählte Zeile hervorgehoben, Ereignis/Zustand für die Action Bar);
  (2) **Zebra-Streifen** (strip, jede zweite Zeile getönt) und (3) **grau getönter Tabellenkopf** als Optionen (Props z. B. `striped`, `header="gray"`).
  Weitere Fähigkeiten des Vorbilds zur Auswahl für später: Sortieren (haben wir), Spaltenbreite ziehen, fixierte (pinned) Spalten, Spalten ein-/ausblenden,
  Zeilen per Drag&Drop umsortieren, Suche/Filter/Seiten (teils vorhanden über table-filter und pagination), Laden nachladen.

### Plan für morgen (vom Nutzer)
1. **Nutzer prüft jede Komponente** in verschiedenen Browsern und Geräten und meldet Funde → einzeln beheben, je mit Test/Commit.
2. **Architektur-Entscheidung (15.12., mit Nutzer erörtert, noch NICHT beschlossen; Nutzer: Vue/React/Next "vielleicht irgendwann", Vertrieb später kommerziell/mit Lizenz):**
   Empfehlung: **ein Repository, Ordner getrennt** `packages/ui` (CSS, Tokens, Presets, Icons, Alpine; kennt kein PHP) und `packages/laravel`
   (Blade, lang, PHP-Klassen, ServiceProvider, Installer). **Ausgeliefert wird für Laravel ein einziges Composer-Paket** (Build-Schritt kopiert den
   fertigen Kern hinein; Lizenzprüfung über Composer wie bei Flux Pro; privates npm für Käufer vermeiden). Später kann aus `packages/ui` ein
   eigenes npm-Paket für Vue/React entstehen; Komponenten müssten dort trotzdem neu geschrieben werden (Kern spart nur Design/Verhalten).
   Verworfen: reine Spaltung "Blade im npm, PHP-Funktionen im Composer" (Blade ist selbst PHP, Laravel-Nutzer müssten zwei Pakete installieren)
   und ein reines Composer-Paket ohne Ordnertrennung (erschwert späteres Vue/React). Aufwand Umbau ca. 0,5 bis 1 Tag; vor Beginn Nutzer bestätigen lassen.
   Details zum Composer-Teil siehe nächster Punkt.
2b. **Milled als Composer-Paket (Nutzer fragte, Empfehlung: ja, wie Flux; vor den PHP-Klassen umsetzen):**
   - ServiceProvider mit Package Discovery statt `require …/register.php` (Komponenten, Kurzschreibweise, Sprachen, Icons);
     `config/milled.php` als eine Quelle für Preset-Code und Icon-Set (ersetzt `Icons::presetUsing`-Zeile und doppelten Code im <head>).
   - `php artisan milled:install` / `milled:status` statt `npx milled` (Logik und Tests aus `bin/lib/patch.mjs` übertragen).
   - CSS: `@import` + `@source` auf den Paketpfad in `vendor/`; JS: Alpine-Plugin per Pfad aus `vendor/` in `app.js` (Vite baut mit).
   - `package.json` bleibt nur zum Entwickeln (JS-Tests, `build:icons`). Host-App bindet Milled per Composer-Pfad-Repository ein.
   - Paket-Tests mit Orchestra Testbench; Docs-Seite Installation und README umstellen. Vorher kurz Paketnamen (z. B. vendor/milled) klären.
3. **Überlegen: PHP-Klassen**, damit Komponenten direkt aus PHP nutzbar sind (Nutzer nannte Data Tables, Toast, Autocomplete,
   Pagination, Filter, Alert). Erste Überlegungen (noch nicht abgestimmt, Vorschlag morgen vorstellen):
   - **Toast:** `Milled\Toast::success('Gespeichert')` aus Controllern (Session-Flash, der `<milled:toast-container>` beim nächsten
     Laden zeigt) und aus Livewire (`$this->dispatch('milled-toast', …)` als Trait `WithToasts`). Größter Nutzen, wenig Aufwand.
   - **Alert / Flash-Meldungen:** gleiche Mechanik wie Toast, aber als `<milled:flash />` an fester Stelle (Erfolg/Fehler nach Formularen,
     auch Validierungsfehler zusammengefasst).
   - **Data Table:** Klasse `Milled\Table` (Spalten, sortierbar, durchsuchbar, Filter, Formatierer für Datum/€/Badges) aus einem
     Eloquent-Query oder einer Collection; Ausgabe über `<milled:table :table="$table" />`; serverseitig sortieren/filtern/blättern
     per Query-String, mit Livewire-Variante (Trait `WithMilledTable`). Größter Brocken, vorher Umfang abstimmen.
   - **Pagination:** `<milled:pagination>` kann schon Laravel-Paginator; evtl. `->links('milled::pagination')` als View registrieren,
     damit `$users->links()` direkt Milled nutzt.
   - **Filter (table-filter):** Filterdefinitionen in PHP (Select, Datum von/bis, Suche), die auf ein Query angewendet werden
     (`$filters->apply($query)`), gekoppelt an Data Table.
   - **Autocomplete:** Server-Quelle als kleine Schnittstelle (`Milled\Autocomplete\Source` mit `search(string $q): array`), Route
     oder Livewire-Methode; heute schon `filter=server` mit Livewire-Demo (`components/docs/⚡ort-suche.blade.php`).
   - Wo die Klassen liegen: Paket ist ein npm-Paket mit Blade-Ordner; PHP-Klassen wie `blade/Icons.php` per `require_once` aus
     register.php laden, oder (sauberer) ein kleines Composer-Paket bzw. PSR-4 über die App → morgen entscheiden.
   - **Nutzer fragte, wie Flux es macht** (Antwort gegeben): Flux ist ein Composer-Paket, daher `use Flux\Flux; Flux::toast(heading:,
     text:, variant:, duration:, link:, action:)` aus Livewire, `$flux.toast()` / `window.Flux.toast()` in JS, `<flux:toast />` mit
     `@persist('toast')` im Layout. **Vorschlag Milled:** `use Milled\Milled; Milled::toast(...)` gleich aufgebaut, zusätzlich aus
     Controllern per Session (nach Redirect sichtbar), dazu `$milled.toast()` als Alpine-Magic. Empfehlung: Milled bekommt zusätzlich
     eine `composer.json` (PSR-4 `Milled\`), damit Editor/Prüfwerkzeuge die Klassen kennen; CSS/JS weiter über npm.
     Heute vorhanden: `window.milledToast({title, variant})`, Ereignis `milled-toast`, `<milled:toast-container />`.
4. **KI-Unterstützung (vom Nutzer gewünscht, ganz am Ende nach Prüfung und PHP-Klassen):**
   - **Skill** für KI-Assistenten (z. B. `.ai/skills/milled/SKILL.md` bzw. Boost-Format), damit eine KI Milled richtig nutzt:
     Kurzschreibweise `<milled:…>`, Komponenten mit Props/Slots (Quelle: Kommentare der Blade-Dateien, `ComponentApi`),
     Presets und Codes, Icons und Sets, Toast/PHP-Klassen, Regeln (gleiche Höhen, Barrierefreiheit, deutsche Texte), typische Muster
     aus der Galerie. Am besten aus den Docs erzeugt, damit er nicht veraltet.
   - **MCP-Server** für Milled (Tools z. B. Komponente suchen, Props/Slots/Beispiele einer Komponente liefern, Icon suchen,
     Preset-Code erzeugen/erklären, Galerie-Bildschirm als Vorlage holen). Umfang und Technik (Laravel MCP, eigenes Paket) dann klären.
5. Offen von früher: voller axe-Lauf über alle Docs-Seiten; nach `view:clear` bricht der erste Aufruf schwerer Seiten (Startseite,
   Docs-Übersicht) manchmal ab (nur lokal beim ersten Kompilieren).

**Für später (vom Nutzer zurückgestellt):**
- **Farben als OKLCH statt Hex** (wie die Standardpalette von Tailwind v4). Stand: Milled nutzt überall Hex (`theme.css`, `presets.json`);
  Hex ist in Tailwind v4 weiter voll erlaubt. Die Kontrastprüfung, die eigene Akzentfarbe und `readableAccent()` rechnen mit Hex,
  in JS (`src/lib/preset.js`, `src/lib/color.js`) und gleich in PHP (`blade/components/preset.blade.php`).
  Wege: (a) leicht: CSS-Ausgabe als OKLCH, intern weiter Hex; (b) komplett: Werte auf OKLCH umstellen, Rechnungen in JS und PHP
  mit Umrechnung. Nutzen: vor allem kräftigere Akzente auf P3-Bildschirmen, sonst kaum sichtbar. Empfehlung war: bei Hex bleiben.

**Standard-Preset „Milled“ (Code `m1583106`):** aus dem Logo (`doc/Logo/`): Grundton Graphit (hell: Span `#f4f3ef` / Graphit `#111114`, dunkel umgekehrt), Akzent Milled-Petrol `#2f7f73` (dunkel `#5fb3a5`), Text Inter, Überschriften Inter Tight, Radius rund, Dichte normal. `theme.css` enthält dieselben Werte; neue Optionen stehen in `presets.json` hinten, alte Codes (z. B. Eisblau `m1003100`) bleiben gültig. `<milled:preset code="default">` gibt das Standard-Preset samt Schriften aus.

**Ordnerstruktur (neu):** Blade, CSS und JS sind gleich sortiert in `elements/` (Grundbausteine), `components/` (zusammengesetzte Teile) und `layout/` (Seitengerüst); zusammengehörige Teile haben einen Unterordner (z. B. `blade/components/table/`, `src/components/table/table.css` + `table.js`). Die Blade-Namen bleiben unverändert (`<milled:table-filter>`), weil `blade/paths.php` jeden Ordner registriert. Icons: `blade/elements/icon/`, Flaggen: `src/elements/flags.css`. CSS-Reihenfolge in `src/index.css` entspricht der früheren Reihenfolge (jeder frühere Abschnitt ist eine eigene Datei). Ältere Einträge unten nennen noch die alten Pfade.

**M0–M9 sind fertig (Version 0.1.0), M10 (Host-Layout von Flux auf Milled) ist offen und wartet auf Freigabe.**
- Paket: `milled/` (eigenes Git-Repo, `origin` = milled-ui, **nichts gepusht**). Host: Laravel-Starterkit im Ordner darüber (eigenes Repo, ignoriert `/milled/`).
- Umfang: ~95 Blade-Komponenten (`milled/blade/components/`), CSS je Bereich (`src/components/*.css`), Alpine-Logik (`src/components/*.js`), reine Hilfsfunktionen mit Tests (`src/lib`, `test/`), 68 Heroicons-Komponenten (`blade/components/icon/`).
- Docs: `/dashboard/docs` (Route `docs`, Verzeichnis `config/milled-docs.php`, Seiten `resources/views/docs/pages/{name}.blade.php`, Rahmen `resources/views/docs.blade.php`). Eine Seite je Komponente; Eigenschaften werden automatisch aus dem Kommentar der Komponente gelesen. Vorschau-Schalter Automatisch/Hell/Dunkel.
- Themes: Hell (Eisblau) und Dunkel (Graphite) in `src/theme.css`; dunkel bei `.dark`, `.milled-dark`, `data-milled-theme="dark"`; hell erzwingen mit `.milled-light`.
- Tests: Host `php artisan test` (139 grün; 2 als „risky“ markiert, nicht untersucht), Paket `npm test` in `milled/` (41 grün). Pint ist sauber.
- Eigenheiten: Prop-Name `errors` ist in Blade belegt → Komponenten nutzen `messages`. `@php(...)`-Kurzform in Komponenten vermeiden (Blaze/Compile-Fehler), stattdessen `@php … @endphp`. In Docs-Codebeispielen `<`, `>`, `"` als Entities und `:attr` als `&#58;attr` schreiben.
- Prüfen ohne Herd-Preview: Chrome headless über ein Hilfsskript (lag nur im Temp-Ordner, nicht im Repo).
- Offen: M10 starten, Schriftdateien einbinden, Feinschliff im Browser.

## 1. Projektziel
Wiederverwendbares NPM-Paket **Milled** (`@local/milled`) für den TALL-Stack (Tailwind v4, Alpine.js, Laravel, Livewire, Flux UI).
Es soll den kompletten Umfang von **Flux UI (Free) + Flux UI Pro** im Design des Mullion-Kits (Quelle: `https://www.dixi.agency/kit`, Entwürfe in `doc/entwuerfe/`) bereitstellen.

### Richtungsentscheidung (vom Nutzer)
- Das Design von dixi.agency/kit ist **nur Orientierung**, keine 1:1-Kopie. Milled bekommt eine **eigene, abgewandelte Gestaltung** (eigene Tokens, eigene Formen).
- Zusätzlich zu den Flux-Overrides sollen **eigene Inhaltselemente** auf Basis von Flux UI entstehen (welche genau: offen, siehe Abschnitt 8, Frage 9).
- Damit ist die Lizenzfrage (Frage 1) entschärft: keine Übernahme von Mullion-Assets oder -Code, nur Inspiration.

- **Eigenständig, ohne Flux:** Milled hat **keine Abhängigkeit** zu Flux UI oder Flux UI Pro. Keine `<flux:...>`-Komponenten, keine `[data-flux-*]`-Overrides, keine Stub-Kopien. Alle Komponenten (Button, Input, Modal, Datepicker, Chart …) werden **selbst** gebaut (Tailwind v4 + Alpine.js, optional Blade). Der Flux-Umfang dient nur als **Checkliste**, welche Komponenten es geben soll. Der installierte Flux-Code im Host-Projekt wird nur zum Nachschlagen von Lösungsansätzen gelesen, **nie kopiert** (Flux Pro ist lizenziert).
- Konsequenz: Abschnitt 4c (Flux-Strategie) und Frage 8 sind **hinfällig**; die Ordnerstruktur und der Meilensteinplan werden angepasst (kein `[data-flux-*]`-CSS, stattdessen eigene `.milled-*`-Klassen bzw. Blade-Komponenten).

### Dokumentationsseite (Wunsch des Nutzers)
- Es soll eine **Dokumentationsseite** geben, auf der **alle Elemente mit allen Variationen** zu sehen sind. Sie darf im **Dashboard** des Host-Projekts liegen.
- Host-Projekt: Laravel-Starterkit mit Livewire, Route `dashboard` (`resources/views/dashboard.blade.php`, Layouts in `resources/views/layouts/app/`). Das Host-Projekt nutzt selbst Flux; das ist unabhängig vom Paket.
- Geplante Umsetzung (wartet auf Freigabe): Route `/dashboard/docs` hinter Login, Link in der Dashboard-Navigation, Seite zeigt je Komponente Live-Beispiele (alle Varianten, Größen, Zustände, Light/Dark) mit kopierbarem Code. Das Paket wird im Host per `npm install ./milled` (lokale Verknüpfung) eingebunden. Das ändert `package.json` des Host-Projekts → vorher Freigabe einholen.
- Jede neue Komponente wird ab M2 **gleichzeitig** in der Doku-Seite mit allen Variationen angelegt (ersetzt den separaten Playground als Haupt-Testseite; der Playground bleibt als Notlösung ohne Laravel).

## 2. Arbeitsregeln (Kurzfassung)
- Nichts raten: Bei Unklarheit stoppen und fragen.
- Jeden Zwischenstand testen und mit **deutscher** Commit-Message committen.
- Doku und Code-Kommentare auf **Deutsch**, einfach erklärt (*was* und *warum*).
- Kein Push ohne ausdrückliche Anweisung.
- Dieses Verzeichnis `milled/` ist ein **eigenes Git-Repo** (`origin` = `https://github.com/DePepisto1011/milled-ui.git`). Das Laravel-Host-Projekt darüber ignoriert `/milled/`.

- **Abstände (Regel, 22.12.):** 4-px-Raster als festes Fundament für alles in Komponenten (Buttons, Karten, Formulare, Innenabstände), Tokens `--milled-space-1` bis `-16` (4, 8, 12, 16, 20, 24, 32, 40, 48, 64 px) in `theme.css`. Zwischen großen Inhaltsblöcken (Abschnitte, Seitenränder) darf nach Augenmaß mit größeren Sprüngen gearbeitet werden: `--milled-space-24` (96) und `-36` (144; liegt auch in der Fibonacci-Reihe). Jeder padding/margin/gap nimmt diese Werte (1 px Linien ausgenommen). Abstand zwischen Gruppen mindestens doppelt so groß wie innerhalb; der seitliche Innenabstand ist nur bei Buttons doppelt so groß wie oben/unten; alles andere (Alert, Karte, Fuß, Kacheln) hat rundum gleichen Innenabstand, Alert 16 px (Button nach Tailwind-Art, Innenabstand legt die Größe fest: xs 4/8, sm 8/16, md 8/16, lg 12/24 bei Höhe 24/32/40/48 und Zeilenhöhe 16/16/24/24; Schrift 12/13/14/16); quadratische Elemente (Icon-Button) rundum gleich. Dichte verschiebt um eine Stufe. Quellen: Owl-Listener spacing-system, jakubkrehel better-layout. Wird je Komponente beim Durchgehen angeglichen (Audit: ca. 155 Stellen außerhalb des Rasters, Stand 22.12.; Skript audit.cjs im Scratchpad).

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

## 4c. Erkenntnisse aus Flux (installiert im Host-Projekt)
- Installiert: `livewire/flux` 2.22.0, `livewire/flux-pro` 2.22.0, Livewire 4.4.12, Blaze 1.0.21.
- Quellen zum Nachschlagen (nur lesen, nicht kopieren): `vendor/livewire/flux/stubs/resources/views/flux/` (Free) und `vendor/livewire/flux-pro/stubs/resources/views/flux/` (Pro).
- **Free:** avatar, badge, breadcrumbs, button, callout, card, checkbox, icon, input, item, menu, modal, navbar, navlist, navmenu, otp, radio, select, sidebar, skeleton, table, toast, tooltip.
- **Pro:** accordion, autocomplete, calendar, carousel, chart, color-picker, command, composer, date-picker, datetime-picker, editor, file-item, file-upload, kanban, phone, pillbox, popover, select, slider, tab, time-picker, timeline.
- Flux-Theme-Variablen in `vendor/livewire/flux/dist/flux.css` (`@theme`): `--color-accent`, `--color-accent-content`, `--color-accent-foreground`, `--flux-card-radius`, `--flux-card-inset-radius`. Diese sind unser Einstiegspunkt.
- **Wichtig:** Flux-Komponenten stylen sich über **Tailwind-Utility-Klassen direkt im Blade-Stub** (z. B. Button), nicht über eigene CSS-Klassen. Reine Variablen reichen daher nicht für die Milled-Optik (Pillen, Verlauf-Borders, Glas). Overrides müssen über `[data-flux-*]`-Selektoren (ungeschichtetes CSS schlägt Tailwind-Layer) oder über veröffentlichte Stubs erfolgen. → Entscheidung offen (siehe Frage 8).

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

## 5b. Vorschlag: Eigene Inhaltselemente (wartet auf Freigabe)
Aufbauend auf den Basis-Komponenten (M2–M7). Jedes Element mit Varianten (Größe, Zustand, Light/Dark).
- **Seitenaufbau:** Hero (zentriert / geteilt / mit Bild), Feature-Grid, Feature-Liste mit Icons, Logo-Leiste, Statistik-Leiste, CTA-Banner, Footer, Navbar-Header.
- **Überzeugen:** Pricing-Tabelle (2–4 Pläne, Monat/Jahr-Umschalter), Testimonial (einzeln / Karussell), FAQ (Accordion), Vergleichstabelle, Team-Karten.
- **Dashboard:** Stat-Card (mit Trend), Aktivitäts-Feed, Status-Liste mit Pills, Timeline, Fortschritts-Karte, Empty State, Alert-Karte mit Aktion.
- **Formular-Muster:** Login/Registrierung-Karte, Newsletter-Formular, Kontaktformular, Einstellungs-Sektion, Wizard/Stepper.
- **Inhalt:** Blog-/Artikel-Karte, Medien-Karte, Code-Block mit Kopieren-Button, Callout/Hinweisbox, Breadcrumb-Kopfbereich (Titel + Aktionen).

## 6. Meilensteine (Vorschlag – wartet auf Freigabe)
| # | Meilenstein | Inhalt |
|---|---|---|
| M0 | Fundament | `package.json`, `README.md`, Build/Test-Setup, Playground-Grundgerüst, `.gitignore` |
| M1 | Theme & Tokens | `theme.css`: Farben, Fonts, Radien, Schatten, Light (Frost) + Dark (Graphite), Akzent zentral austauschbar |
| M2 | Actions | Buttons (alle Varianten), Button-Group, Dropdown, Context-Menu, Command-Palette |
| M3 | Formulare | Input, Textarea, Select, Autocomplete (früher Combobox), Checkbox, Radio, Switch, Slider, OTP, Labels, Fehler |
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
- [x] **M0 Fundament:** `package.json` (@local/milled, Exports css/js/theme.css, Peer tailwindcss ^4 + alpinejs ^3), `src/theme.css` (leer, bis M1), `src/index.css`, `src/index.js` (Alpine-Plugin), `playground/` (index.html, playground.css, serve.mjs), `README.md`.
  - Getestet: `npm run build:playground` läuft fehlerfrei (Tailwind 4.3.5); alle Playground-Dateien werden vom Server mit 200 ausgeliefert.
  - Einschränkung: Der Herd-Preview kann Seiten auf `localhost:4173` nicht auslesen (Cross-Origin). Visuelle Tests im Playground daher im eigenen Browser unter http://localhost:4173 (nach `npm run serve:playground`) oder später über eine Host-Seite.

- [x] **Docs-Gerüst im Host** (Nutzer hat freigegeben): `npm install ./milled` (Junction `node_modules/@local/milled`, Eintrag `"@local/milled": "file:milled"` in Host-`package.json`), `@import '@local/milled/css'` + `@source '../../milled/src'` in `resources/css/app.css`, Route `dashboard/docs` (Name `docs`, hinter `auth`+`verified`), View `resources/views/docs.blade.php` mit Platzhalter-Abschnitten, Sidebar-Link „Milled Docs“, Test `tests/Feature/MilledDocsTest.php` (grün), `npm run build` fehlerfrei.
  - Hinweis: Der Preview zeigt wegen Login nur die Anmeldeseite; die Seite selbst ist per Feature-Test geprüft.
  - Hinweis: Die Docs-Seite sitzt im Flux-Layout des Hosts. Milled-Komponenten dort dürfen keine Flux-Klassen/Variablen voraussetzen (Isolation beachten, z. B. eigene Variablen-Präfixe `--milled-*`).

- [x] **M1 Theme & Tokens** (Nutzer: „genauso umsetzen, Änderungswünsche später“): `src/theme.css` mit `@theme static`, Präfix `milled`:
  - Farben: bg `#F4F6F9`, surface `#FFFFFF`, sunken `#EAEEF3`, line `#DDE3EA`, ink `#101827`, muted `#5B6676`, accent `#3B82F6`, accent-hover `#2563EB`, accent-contrast `#FFFFFF`.
  - Radien: pill 999px, card 20px, input 12px. Schatten: soft, raised (ohne negativen Spread). Schriften: Inter / JetBrains Mono (nicht mitgeliefert, mit System-Rückfall).
  - Utilities daraus: `bg-milled-*`, `text-milled-*`, `rounded-milled-*`, `shadow-milled-*`, `font-milled-*`.
  - Docs-Abschnitt „Theme & Tokens“ zeigt Farben, Radien, Schatten und Schriften. Test grün, Build enthält alle Utilities.
  - **Bekannter Darstellungsfehler (nur Preview-Screenshot):** Elemente mit `box-shadow` werden im Herd-Preview falsch gezeichnet (Schatten „innerhalb“ der Karte, weißes Kästchen). Tritt auch mit Tailwinds eingebautem `shadow-md` auf → Renderer-Eigenheit, kein Token-Fehler. Im normalen Browser prüfen.
  - Dark-Mode (Graphite `#0E1116`) und Schriftdateien folgen später.

- [~] **M2 Actions (in Arbeit):** Button + Button-Gruppe fertig (`src/components/button.css`, `blade/components/button*.blade.php`, Blade-Namespace `<milled:...>` über `Blade::anonymousComponentPath` im Host-`AppServiceProvider`, neues Token `danger`), Docs-Abschnitt „Actions & Menüs“, Tests `MilledButtonTest` (6) + `MilledDocsTest` grün. **Offen in M2:** Dropdown, Context-Menu, Command-Palette (Alpine). Phasenplan liegt in `doc/phasenplan.md`.
  - Hinweis: Der Preview-Screenshot schlägt auf der Docs-Seite mit `IndexSizeError: setEnd` fehl (Werkzeugfehler, Seite selbst rendert laut Text-Abruf vollständig). Visuelle Prüfung der Buttons daher offen → im normalen Browser prüfen.

## Neue Anforderung (Nutzer)
- **M10:** Am Ende soll das komplette Layout und alle Menüs des Host-Projekts von Flux auf Milled umgestellt sein (siehe `doc/phasenplan.md`, M10). Flux-Entfernung nur nach ausdrücklicher Freigabe.

## 8. Offene Fragen
9. **Eigene Inhaltselemente:** Welche Bausteine genau (z. B. Hero, Feature-Grid, Pricing, Stat-Card, FAQ, CTA, Testimonial, Dashboard-Shell)? Als Blade-Komponenten (`<milled:...>`)? Welche Abweichung vom Vorbild ist gewünscht (Farbe, Schrift, Formen)?
1. ~~Lizenz~~ (entschärft, siehe Richtungsentscheidung). Ursprünglich: Mullion ist kommerziell (Weitergabe als UI-Kit/Theme untersagt). Nur privat/eigene Projekte, oder Weitergabe? Lizenz vorhanden?
2. **Akzentfarbe:** Welcher exakte Hex für Limette (Light + Dark)? Marketingseite nutzt Blau `#3D55F0`, Entwürfe zeigen Limette.
3. **Schriftart:** Welche Sans-Schrift und welche Mono-Schrift exakt? (Entwürfe ≠ Geist)
4. **Dark-Mode „Graphite“:** Es gibt keinen Entwurf dazu – Screenshots nötig.
5. ~~Flux Pro~~ → erledigt: Flux + Flux Pro 2.22.0 sind im Host-Projekt installiert und dienen als Referenz.
10. **Bereitstellung (neu, wegen „ohne Flux“):** Nur CSS-Klassen + Alpine (framework-unabhängig), oder zusätzlich Blade-Komponenten (`<milled:button>`)? Livewire-Kompatibilität gewünscht (`wire:model`)?
8. ~~Strategie Flux-Overrides~~ → hinfällig. Ursprünglich: Nur CSS-Overrides über `[data-flux-*]` (bleibt update-sicher, aber begrenzt) oder zusätzlich eigene Blade-Stubs/Komponenten? Empfehlung: CSS-Overrides als Standard, eigene Stubs nur dort, wo CSS nicht reicht (z. B. Glas-/Beam-Button).
6. **Komponenten ohne Vorlage** (Modal, Toast, Datepicker, Editor, Tooltip usw.): Screenshots aus dem Live-Preview nötig, sonst entscheide ich nicht selbst.
7. Meilenstein-Plan (Abschnitt 6) bestätigen/anpassen.

## 9. Nächster geplanter Schritt
**Richtung vom Nutzer:** Gestaltung **hell und kühler** (Standard = hell). Docs-Einbindung im Host **freigegeben**. Liste der Inhaltselemente (Abschnitt 5b) wartet noch auf Bestätigung/Streichungen.

M1 ist fertig. Nächster Schritt: **M2 Actions** (Buttons in allen Varianten/Größen/Zuständen, Button-Group, Dropdown, Context-Menu, Command-Palette) – jeweils zugleich in der Docs-Seite. Zuvor die Button-Varianten (primary, secondary, ghost, danger, icon) kurz mit dem Nutzer abstimmen.
Kontext-Reset ist jetzt sinnvoll (Meilenstein abgeschlossen).


## Nachtrag: Beschreibungsliste, Barrierefreiheit, neue Komponenten
- Description List, Eigenschaften-/Slots-Tabellen aus den Komponenten-Kommentaren (app/Support/ComponentApi.php).
- Barrierefreiheits-Durchgang (axe-core hell/dunkel ohne Verstöße); Akzent #2563eb, Erfolg #15803d, Warnung #b45309 für AA-Kontrast.
- Timepicker als Liste (step, min, max, mode=columns), Code-Block copyable, Input variant/readonly.
- Neu: Toggle, Item (+Gruppe), Carousel (+Folie, Steuerung), Phone, Color Picker (src/components/extras.*, lib/color.js, lib/phone.js).
- Navbar erweitert: aktuelle Seite automatisch, Icons, Badges (Farbe/Variante), Dropdown-Auslöser, collapsible, sticky, flat, align, vertical; Sidebar-Gruppe expandable.
- Hinweis: Vorschau-Skripte nutzen public/hot (Vite); ohne hot wird der Build aus public/build verwendet.

## M10 (Teil 1 und 2 erledigt)
- Host-Layout (Sidebar, Mobil-Drawer, Benutzermenü, Logo) und alle Auth-Seiten/-Layouts laufen auf Milled (host: components/text-field, partials/app-nav, app-links).
- Neu: Flag (flag-icons, src/flags.css via tools/build-flags.mjs), Link, Select-Platzhalter/Variante; Docs-Block mit mehreren Code-Beispielen (Trennzeile ---).
- OFFEN (Teil 3): Einstellungsseiten (profile, security, appearance, delete-user-*, two-factor-*, passkey-registration) nutzen noch Flux (Toasts über Flux::toast, Modals über flux:modal). Dafür Modal mit wire:model (x-modelable) und Toast per dispatch('milled-toast') nötig. Danach Flux-Pakete nur mit ausdrücklicher Freigabe entfernen.

## M10 Teil 3 erledigt
- Einstellungsseiten (profile, security, appearance, delete-user, 2FA, Recovery-Codes, Passkeys) und alle Layouts laufen ohne Flux-Komponenten. Toasts per dispatch('milled-toast'), Modals per wire:model/x-model, Hell/Dunkel per partials/appearance (localStorage 'appearance').
- Flux-Pakete sind noch installiert (Entfernen nur nach ausdrücklicher Freigabe); host resources/views/flux/* sind jetzt ungenutzt.

## Layout-Gerüst
- Neu: x-milled::layout (sidebar/header/mobile-Slots, inset, container, collapsible), main, sidebar-toggle, sidebar-search; Host-App nutzt das Layout. Buttons: Innenabstand 0.875rem/1.5rem bei 0.875rem Schrift (em-Verhältnis), Höhe ergibt sich aus Padding.

## Presets
- src/presets.json (Grundton, Akzent, Radius, Dichte, Schrift, Überschriften), src/lib/preset.js (Code m1+6 Zeichen Basis36, presetCss, Bunny-Fonts-URL, getestet), Blade <milled:preset code scope fonts> (gleiche Logik in PHP), Alpine milledPresetBuilder.
- Neue Tokens: --milled-density (Buttons, Felder, Toggles, Nav-Items), --font-milled-heading (Titel der Komponenten, Klasse milled-heading).
- Host: Seite /dashboard/presets (resources/views/presets.blade.php + presets/preview.blade.php), Docs übernehmen ?preset=. Standard-Preset ist noch Eisblau (m1003100); der Nutzer will später ein anderes festlegen.

- Preset übernehmen: POST/DELETE dashboard/presets/apply setzt/entfernt Cookie milled_preset; partials/head bindet <milled:preset> damit ein. Neu: setting-picker/setting-list/setting-swatch, nav-group (flyout in eingeklappter Sidebar), Sidebar z-index 30.

## Architektur (entschieden und umgesetzt, 15.12.)

Ein Repository (GitHub `milled-ui`), zwei Pakete:

- `packages/ui` = **@milled/ui** (npm): CSS, Tokens, Presets (`src/presets.json`), Icons (SVG), Alpine-Verhalten; ohne PHP und ohne Framework-Bindung. JS-Tests: `cd packages/ui && npm test`.
- `packages/laravel` = **milled/laravel** (Composer): Blade-Komponenten (`resources/views/{elements,components,layout}`), Texte (`lang/{de,en}`), `MilledServiceProvider` (Auto-Discovery: Komponenten, Kurzschreibweise `<milled:…>`, Texte), `Components` (Ordnerliste), `Ui` (findet @milled/ui: config `milled.ui_path`, `../ui` im Repo, `node_modules/@milled/ui`, `ui/` im Paket), `Icons`, `Markdown`.
- Die Website (Docs, Galerie, Statistik) ist das Host-Projekt `milled-nodepackage` in einem eigenen Repository ohne Remote; es bindet die Pakete per Pfad ein: `composer.json` Pfad-Repository `milled/packages/laravel` (Verknüpfung, Änderungen gelten sofort), `package.json` `"@milled/ui": "file:milled/packages/ui"`, `app.css` `@source '../../milled/packages/laravel/resources/views'`.
- Der Umzug geschah mit Dateiumbenennungen (Historie über `git log --follow` erhalten), Zweig `umbau-pakete`.
- Offen: `php artisan milled:install` (löst den alten Node-Installer `packages/ui/bin` ab), Release-Weg (Abbild von @milled/ui in `packages/laravel/ui` für Archive ohne node_modules, Packagist/privates Composer-Repository, npm-Veröffentlichung), danach PHP-Klassen (Toast zuerst, Table, Alert, Pagination, Autocomplete-Quelle).

## Tabellen und Action Bar (erledigt 15.12.)

- `<milled:table>` hat jetzt `selectable="multiple|single"` (Kästchen je Zeile via `<milled:tr key="…">`, im Kopf „Alle sichtbaren auswählen“ mit Zwischenzustand), `id`, `striped`, `header="gray"`, `sticky-header` mit `max-height` und den Slot `footer`. Die Auswahl meldet `milled-table-selection { id, keys, count }` an window, `milled-table-clear { id }` hebt sie auf. Reine Logik in `lib/table.js` (toggleSelection, selectionState, toggleVisible, stripePattern), getestet.
- `<milled:action-bar for="tabellen-id">` (Fixiert am Fensterrand oder `placement="inline"`; Slots prefix/default/suffix; Ereignis `milled-action-bar { id, open }` für Handsteuerung; Beschriftungen mit Klasse `milled-action-bar__label` werden unter 640 px zu Icons). Docs-Seite „Action Bar“ in der Gruppe „Actions & Menüs“.
- Noch offen aus dem Data-Grid-Vorbild: Spaltenbreite ziehen, Spalten fixieren per Option, Zeilen per Drag umsortieren (es gibt `sortable`), Baumzeilen, Endlos-Laden, Virtualisierung. **PHP-Klasse erledigt:** `Milled\Table\Column` (make, sortable, filterable, hidden, hideable, rowHeader, align, class, format, sortBy, filterBy, badge, cell; Arrays gehen auch) und `<milled:data-table :columns :rows row-key …>` (baut aus Spalten und Daten die Tabelle mit Filtern, Badges, Auswahl); Docs: Block „Aus Spalten-Definitionen (PHP)“ auf der Tabellen-Seite. Offen bei den PHP-Klassen: Alert, Pagination `links()`, Autocomplete-Quelle.

## PHP-Klassen Teil 2 (erledigt 15.12.)

- **Alert/Flash:** `Milled::alert($message, title:, variant:, dismissible:)` merkt einen Hinweis in der Session vor, `<milled:flash />` zeigt ihn einmal (SSR, ohne JS lesbar, schließbar) und fasst Validierungsfehler der Seite (`errors`, `errors-title`, `bag`, `messages`) in einem danger-Alert zusammen. In Livewire gehört `<milled:flash />` in die Ansicht der Komponente. Docs-Seite „Flash“.
- **Pagination:** Ansichten `milled::paginator` und `milled::paginator-simple` (Ordner `resources/pagination`, eigener Name, damit sie nicht mit der Komponente `pagination` kollidieren) und `Milled::usePagination()` (setzt Paginator::defaultView/defaultSimpleView), danach nutzt `$users->links()` Milled.
- **Autocomplete-Quelle:** `Milled\Autocomplete\Source` (abstrakt: search(), options(), limit(), normalize(), using()), `ListSource` (feste Liste, ohne Umlaut-Unterschiede, Anfang zuerst), `QuerySource` (LIKE mit Escape-Zeichen !, starts()), `ClosureSource`; `Route::milledAutocomplete($uri, $quelle|Closure, minChars)` liefert JSON. Neuer Modus `<milled:autocomplete filter="remote" url="…" param debounce>` holt die Vorschläge selbst (Pause, Abbruch veralteter Anfragen, Text nie als HTML); lib/forms.js: normalizeSuggestions, suggestionUrl.

## Widget und Map (erledigt 15.12.)

- **Widget:** `<milled:widget title description flush heading>` mit Slots legend, actions, footer und `<milled:widget-legend-item color>`; Rahmen in der Sunken-Farbe mit abgesetzter Inhaltsfläche. Die Diagrammpalette (`--milled-chart-1…5`) gilt jetzt auch im Widget, damit die Legende dieselben Farben nennt.
- **Map (eigene SVG-Karte, keine Kacheln, kein Fremdserver):** Daten aus Natural Earth (gemeinfrei) als `packages/ui/maps/world.json` (110 m, 119 KB) und `europe.json` (50 m, zugeschnitten, 196 KB), erzeugt mit `node tools/build-maps.mjs` (Mercator-Einheiten, x 0…1000). `Milled\Map\Projection` (project, view, viewBox, percent, ratio) und `Atlas` rechnen auf dem Server genau wie `lib/map.js` im Browser; Markierungen stehen deshalb schon ohne JS richtig. Bausteine: `<milled:map region center zoom max-zoom ratio highlight controls interactive label>`, `map-marker` (latitude, longitude, label, name, tooltip, color, pulse, open, Slot = Fenster), `map-route`, `map-arc`. Bedienung: Ziehen, Zoom-Knöpfe, + − 0 und Pfeile bei Fokus, Strg+Mausrad, Doppelklick, Vollbild, Esc schließt Fenster.
- **Grenzen der Karte:** Übersichtskarte (Länder, keine Straßen und Orte); jede Karte liefert 120–200 KB SVG im HTML (bei mehreren Karten pro Seite überlegen: Pfade einmal in `<defs>`). Nicht gebaut aus dem HeroUI-Vorbild: Cluster-Ebene, Heatmap, Locate-Knopf, ziehbare Markierungen, Kompass, Stile je Hell/Dunkel (die Karte nutzt die Tokens und folgt dem Theme von selbst).
- **Beim Arbeiten gelernt:** In Alpine ist `this.$el` in einer Methode das Element, das sie auslöste (z. B. der Knopf), nicht die Komponente; Wurzelelement in `init()` merken. Läuft `vp dev` (Vite-Server), nimmt er neue CSS-Dateien aus dem verknüpften Paket manchmal erst nach einem Berühren von `resources/css/app.css` auf.

## STAND 15.12.2026 (Ende) – hier weitermachen

**Verweis:** Dieser Abschnitt ist der neueste Stand und geht dem Abschnitt „Stand 10.12.“ oben vor. Version 0.4.0, nichts gepusht. Tests: Pest 383 grün (2 übersprungen, 4 „risky“ durch Blade::render mit benannten Slots), JS 136 grün. Beide Repos committet (Host `2935d30`, Paket `milled/` auf `main`).

**Heute zuletzt erledigt:**
- Reihenfolge abgearbeitet: KI → Markdown → Tabellen + Action Bar → PHP-Klassen → Widget/Map. Alles dokumentiert (Docs-Seiten, Vorschauen, Tests).
- `php artisan milled:warm` (`Milled\Console\WarmCommand`): kompiliert alle Vorlagen und Milled-Komponenten vorab. Ursache der langsamen ersten Seite nach `view:clear`: `view:cache` bildet unter Windows andere Pfade (Hash) als der View-Finder. Lokal läuft es automatisch nach `view:clear` (Listener in `AppServiceProvider`). Auf Linux-Produktion genügt vermutlich `view:cache` (nicht geprüft). Messung: erste Seite nach `view:clear` danach 0,4–1,4 s, Map 3,4 s.
- Footer-Widget `partials/load-stats` (Ladezeit und Seitengröße per Performance-API, Alpine) rechts gegenüber vom Copyright; dafür neuer Slot `bottom` im Footer (`layout/footer.blade.php`, CSS `layout/footer.css`).

**Nächste Schritte (Vorschlag, Reihenfolge offen, Nutzer entscheidet):**
1. **Ladezeit der Map-Seite:** Pfade pro Seite nur einmal in `<defs>` + `<use>` (Seite 1,17 MB → ca. 0,4 MB); danach Kartendaten vereinfachen; prüfen, warum alle Docs-Seiten 300–460 KB HTML haben; Footer-Widget zeigt 5,4 MB Gesamtgröße (unkomprimiert), Ursache der großen Dateien klären (Schriften/JS/CSS 324 KB). Gzip/Brotli in Produktion.
2. **Release-Weg (braucht Entscheidungen des Nutzers):** Dienst für privates Composer-Repo und privates npm mit Token, Versionierung/Changelog, Automatik (Abbild per `node tools/sync-ui-image.mjs` bauen, testen, beide Pakete hochladen), Lizenzprüfung (Token ist nur Zugang, kein Lizenzmodell).
3. Offene Frage an den Nutzer: Standard-Loader von Reasoning bleibt `sparkle` oder wird `grid` (HeroUI-Standard)?
4. Rest HeroUI-Vergleich: Model Selector, Prompt Suggestion, Chat List View, Chat Loader; Token-Feld `@`/`/`, Queue umsortieren, Bilderstapel.
5. Tabellen-Rest: Spaltenbreite ziehen, Pin-Option, Zeilen per Ziehen ordnen, Baumzeilen, Nachladen, Virtualisierung.
6. Charts Schritt 4 (Zahl zählt hoch, weicher Übergang mit Livewire), OKLCH-Farben, Durchsicht jeder Komponente durch den Nutzer, ganz am Ende Skill + MCP für KI. Offen: vollständiger axe-Lauf, Abbruch der ersten Anfrage nach `view:clear` (durch milled:warm voraussichtlich behoben, beobachten).

**Nachtrag 15.12. (abends, noch nicht committet):**
- Lighthouse mit Build + HTTPS: 100/100/100/100 (SEO war 91: fehlte die Meta-Beschreibung, jetzt in `partials/head.blade.php`, optional `$description`). Dev-Server (`public/hot`) verfälscht die Messung; vor Lighthouse `npm run build` und `npm run dev` beenden.
- **Sprungnavigation** `<milled:toc>` (Docs-Seite "Sprungnavigation", Gruppe Layout & Navigation): `blade/components/toc/toc.blade.php`, `src/components/toc/toc.{js,css}`, `src/lib/toc.js` (slugify, uniqueId, activeIndex; Test `test/toc.test.js`). Liest Überschriften eines Bereichs (target/selector), vergibt fehlende ids, markiert den gelesenen Abschnitt beim Scrollen, `aria-current="location"`. In den Docs rechts ab `xl` (`docs.blade.php`), Überschriften tragen `data-toc` (Docs-Block, Eigenschaften, bei Familien die Teile, Installation, Theme, Icons). Test `tests/Feature/MilledTocTest.php`.
- **Syntax-Hervorhebung** im Code-Block: neue Klasse `Milled\Highlighter` (`src/Highlighter.php`, regelbasiert, Server), Sprachen html/blade, css, js/ts, php, json, bash; sonst die allgemeine Einfärbung. Neue Klassen `milled-code__keyword|tag|attr|number|function|variable` (Palette in `code-block.css`, hell und dunkel, Kontrast >= 4,5:1; `rule` = violett). Docs-Seite Code Block hat den Block "Sprachen". Test `tests/Feature/MilledHighlighterTest.php`.
- **ÜBERHOLT, siehe "Farbrollen" unten (zweite Farbrolle, Nutzer 15.12.):** Akzent ist heute zugleich Primärfarbe (56 CSS-Dateien nutzen `--color-milled-accent`). Kundenfall Kröner Dichtungstechnik (Blau + Gelb): Akzent soll nicht die Primärfarbe sein. Vorschlag: zusätzliche Rolle `secondary` (Tokens `--color-milled-secondary`, `-hover`, `-contrast`, `-text`), optional im Preset (Code-Anhang nur bei Abweichung), Kontrastprüfung wie beim Akzent, Button/Badge/Progress/Chart/Link mit `variant="secondary"` bzw. `color="secondary"`. Noch nicht begonnen, Rückfragen offen.

**Farbrollen (15.12. abends): Primary, Secondary, Accent wie üblich.**
- Phase 1 (committet, Paket `734fb56`, Host `c36dedb`): die bisherige "accent"-Farbe heißt jetzt **primary** (`--color-milled-primary*`, Utility `bg-milled-primary`, Badge/Progress/Loader/Nav-Badge-Variante `primary`, Preset-Schlüssel `primary`, `customPrimary`, `CUSTOM_PRIMARY`, `readablePrimary` …). Preset-Codes unverändert gültig (gleiche Reihenfolge). **Secondary** bleibt die graue Button-Variante.
- Phase 2 (noch nicht committet): neue **Akzentfarbe** `--color-milled-accent` (+ `-hover`, `-contrast`, `-text`), sparsam gedacht, Standard = Primärfarbe (`@theme static` zeigt per `var()` auf primary; das Preset gibt die Werte immer ausdrücklich aus, damit Bereiche mit eigenem Preset nichts erben). Preset-Anhang **`x`** ganz am Ende: `x<Index>` (Liste `accent` in `presets.json`, Index 0 = "Wie die Primärfarbe", Standard) oder `xz<6 Hex>` für eine eigene Farbe, z. B. `m15z31061d4ed8xzf5c400` = blaue Primär + gelbe Akzentfarbe. JS: `lib/preset.js` (`CUSTOM_ACCENT`, `customAccent`), PHP-Spiegel `components/preset.blade.php`. Varianten `accent` bei Button, Badge (auch solid), Progress, Loader, Sidebar-Nav-Badge, Progress-Card. Preset-Baukasten: Zeile "Akzentfarbe" mit eigener Farbe und Kontrastprüfung (`resources/views/presets/custom-color.blade.php`, `components/preset.js`), Zufall lässt sie beim Standard. Docs: Button, Badge, Theme. Tests: `MilledPresetTest`, `preset.test.js`, `MilledThemeTest` (var()-Tokens sind vom Dunkel-Test ausgenommen).
- Akzent-Durchgang (15.12. spät): `tone="accent"` bei Card, Widget, Pricing-Plan (nur mit featured), CTA-Banner, Feature-Grid und Feature, Timeline-Eintrag; `variant="accent"` bei Alert und Callout; `eyebrow-variant` (Hero), `category-variant` (Article-Card), `badge-variant` (Nav-Link, Handy-Eintrag); Chart-Prop `colors` (["primary","accent", CSS-Farbe], Reihen 1 bis 5; Klasse `Milled\ChartPalette`, prüft die Werte, auch für Radar und Donut). Docs-Blöcke bei Button, Badge, Card, Widget, Pricing, CTA, Hero, Article-Card, Nav-Menü, Feature-Grid, Alert, Callout, Timeline, Chart, Progress. Tests `MilledAccentTest`. Bewusst bei der Primärfarbe geblieben: alles Bedienbare (Fokus, Links, Tabs, aktive Navigation, Eingaben, Auswahlzustände).
- **Search** (16.12., Vorbild: Such-Overlay mit "Keine Ergebnisse gefunden" und Tastaturhinweisen): `<milled:search>` (`blade/components/search/search.blade.php`, `src/components/search/search.{js,css}`, `src/lib/search.js` mit Tests `test/search.test.js`). Overlay oben, Eingabe (Combobox), Treffer aus `items` oder von `source` (JSON `?q=`, Pause 150 ms, Abbruch alter Abfragen, nur sichere Adressen), Gruppen, `action` für Enter ohne Auswahl, Slot für Einstiegsinhalt, Kurzbefehl `"/"` oder `"mod+k"`, Ereignis `milled-search-open` (mit `name`), Fokus-Falle, Scroll-Sperre, Ansage der Trefferzahl; Texte de/en (`milled.search.*`). Host: Route `docs-api/suche` (`App\Support\SiteSearch`, Docs + Seiten, umlautfrei), Such-Knopf in der Kopfzeile (`layouts/site.blade.php`, Taste "/"), Docs-Seite "Search" mit Vorschau. Tests `MilledSearchTest`. Im Herd-Preview lässt sich das Overlay nicht per Screenshot prüfen (Klicks greifen nicht); geprüft mit echtem Chrome über CDP (Skript lag nur im Temp-Ordner).
- **Eine Suche statt zwei (16.12., Korrektur auf Nutzerhinweis):** Die alte Docs-Palette (`<milled:command name="docs-suche">` in `docs.blade.php`) ist entfernt. Strg/Cmd + K, `/`, der Kopfzeilen-Knopf und das Suchfeld der Seitenleiste (`<milled:sidebar-search event="search" target="site">`, neue Prop `event`) öffnen dieselbe `<milled:search name="site">` aus `layouts/site.blade.php` (`shortcut` kann Liste/Komma sein: `['/', 'mod+k']`; auf der Docs-Seite "Command" bleibt Strg+K der Beispiel-Palette). Die Command-Palette bleibt als Komponente für Aktionen/Befehle bestehen. `SiteSearch` kennt auch "Übersicht".
- **Scroll-Sperre ohne Sprung (16.12.):** Modal, Drawer und Suche sperren über `src/lib/scroll-lock.js` (`lockScroll`/`unlockScroll` mit Zähler). Sie misst die Breite des Scrollbalkens und hält den Platz frei (`scrollbar-gutter: stable` über die Klasse `milled-scroll-lock--gutter`, in älteren Browsern Innenabstand über `--milled-scrollbar-gap`). Echter Chrome: ohne Gutter sprang der Inhalt um 7,5 px, mit Gutter bleibt er stehen. Test `test/scroll-lock.test.js`.
- **Prüfseite ohne Scrollbalken:** `/dev/ohne-scrollbalken` (nur lokal und in Tests, `resources/views/dev/short-page.blade.php`): passt in das Fenster; Modal und Suche dürfen dort nichts verschieben. Echter Chrome: scrollH = innerH, kein Gutter, Inhalt bleibt bei beiden Overlays an derselben Stelle (die Seite mit Balken springt ohne Gutter um 7,5 px, mit Gutter nicht).
- **Handy-Menü: zwei Arten mit Fachbegriffen (16.12.):** `<milled:mobile-nav variant="drilldown">` (Standard, Unterebenen gleiten seitlich herein) und `variant="accordion"` (Akkordeon-Menü nach dem Vorbild kroener-dichtungstechnik.de: Gruppen klappen mit Plus/Minus auf, geöffnete Gruppe in der Primärfarbe, Unterpunkte als helle Zeilen mit 2 px Abstand; Gruppe mit `href` = Titel ist Link, nur Plus/Minus klappt; `open`; zu = `inert`). `<milled:site-header toggle-variant="primary">` macht den Menü-Knopf zum runden Farbknopf. **Button-Hover `hover="fill"`**: Hover-Farbe schiebt sich von links über den Button (::before, nicht bei disabled/loading, nicht bei reduzierter Bewegung). Tests `MilledMobileNavTest`; in Chrome geprüft (Aufklappen, inert, Hover-Breite 0 -> 100 %). Aktive Seite (`aria-current`) im Akkordeon: Balken links (4 px, Primärfarbe) + zarte Tönung, gleiche Schrift wie alle Zeilen; ruhiger Hover: alle Teile einer Zeile wechseln gleich schnell (0,12 s), der 2-px-Abstand der Unterpunkte ist ein `border-top` (keine tote Zone, in Chrome mit 191 Messpunkten geprüft). Demo-Inhalte sind Milled-Menüpunkte (Start, Komponenten, Galerie, Mehr). Offen: Vollbild-Overlay mit gesperrtem Scrollen wie bei Kröner gibt es noch nicht (Menü liegt im Header-Slot `mobile`).
- **Menu Toggle (16.12.):** eigenes Element `<milled:menu-toggle icon="three-lines|two-lines|dots" variant size open controls label label-open x-model>` (`blade/elements/menu-toggle.blade.php`, `src/elements/menu-toggle.css`): Symbol wird beim Öffnen zum Kreuz (CSS-Transform, bei reduzierter Bewegung ohne Animation), eigener Zustand `milledOpen` mit `x-modelable` (so kein Namenskonflikt mit `open` des Headers), aria-expanded/-label wechseln. Der Site-Header nutzt ihn (neue Prop `toggle-icon`, `toggle-variant`). Docs-Seite 'Menu Toggle' mit Vorschau, Tests in `MilledMobileNavTest`; in Chrome geprüft (alle drei Symbole, x-model-Kopplung, Header im 390-px-Fenster inkl. Escape).
- **Menu-Toggle-Beispiel barrierefrei (16.12., Hinweis des Nutzers):** Menüs über dem Inhalt gehören mit `<template x-teleport="body">` ans Ende des body (kein overflow/z-index der Umgebung), mit `aria-label`, `aria-controls` am Knopf, `x-show` + `x-cloak`; Der Knopf schließt mit Esc (auch bei Fokus im Menü) und holt den Fokus zurück. `[x-cloak] { display: none !important }` steht jetzt in `base.css` (Grundregel, vorher versteckt im Dropdown-CSS). In Chrome geprüft: Menü liegt im BODY, z 50, aria-controls löst auf, Esc schließt, Fokus zurück beim Knopf.
- **Docs-Beispiele des Handy-Menüs (16.12.):** `x-docs.menu-demo` (`resources/views/components/docs/menu-demo.blade.php`): Handy im Seitenverhältnis 9 : 19,5 (20 rem breit, 693 px hoch), Kopfzeile mit Menu Toggle (x-model), dahinter eine Beispielseite, das Menü liegt als Fläche darüber (`--milled-mobile-nav-height: 100%`) und scrollt in sich; vier Beispiele (Drilldown, geschachtelt, Einträge, Akkordeon) mit je anderem Symbol. In Chrome geprüft: auf/zu, Menü passt in den Rahmen.
- **Unschärfe hinter Overlays:** `.milled-overlay` (Modal und Drawer), `.milled-command-backdrop` und `.milled-search-backdrop` nutzen `backdrop-filter: blur(var(--milled-overlay-blur, 6px))` (mit -webkit-), bei "weniger Transparenz" im System ohne Unschärfe und etwas dunkler. Mehr abgedunkelte Hintergründe gibt es nicht.
- **Nutzer prüft am 16.12. jede Komponente und notiert Funde → erster Korrekturlauf vor dem Weitermachen.**
- Noch offen dazu: Docs-Seiten Loader/Link nennen `accent` noch nicht; Galerie/Startseite zeigen noch kein Beispiel mit gelber Akzentfarbe; der JSON-Import alter Presets mit `"accent": "rose"` wird nicht mehr als Primärfarbe gelesen (nur Codes sind rückwärtskompatibel); Screenshot der Presets-Seite im Herd-Preview schlägt mit "Error parsing CSS component value" fehl (Ursache nicht geklärt, Seite selbst läuft).

**Arbeitsweise-Erinnerung:** Immer Deutsch; nicht pushen ohne Auftrag; nach jedem Schritt `vendor/bin/pint --dirty --format agent`, `php artisan test --compact`, `node --test test/` in `milled/packages/ui`, beide Repos committen, MEMORY.md aktualisieren. PowerShell-Fallen: Skripte als .mjs schreiben und mit node laufen lassen (Umlaute, typografische Anführungszeichen, BOM).

## Aufräumlauf (Audit)
- Erledigt: Anpassen-Schalter nutzt <milled:switch> (Kanban, Widget-Raster; Extra-CSS gelöscht); Kanban teilt Drag-Attribute; Navbar nutzt menu-toggle; menu-item/command-item je ein Element; lib/storage.js (shell, table); Test rendert alle Docs-Seiten.
- Offen (nur nach Rückfrage, berühren viele Seiten): gemeinsame Panel-Optik, setting-picker/model-selector auf select-menu-Logik (setting-picker überspringt gesperrte Optionen nicht), Esc/Klick-außerhalb, card/widget, Hinweisboxen, Icon-Kästchen, Overlay-Basis, modal/drawer + Schließen-Knopf.

- Panel-Optik: Klasse .milled-panel (components/panel.css, Vorbild Select-Menü: Feld-Radius, Rahmen, raised-Schatten) an Dropdown, Context-Menu, Select-Menü, Setting-Picker, Popover, Autocomplete, Phone, Color-, Date-, Time-Picker, Model-Selector; Position/Breite/Ebene bleiben je Komponente. Nav-Mega-Menü bewusst ausgenommen (grosse Fläche, Card-Radius).

- Modell-Auswahl: nutzt lib/select-menu.js (Suche ohne Akzente, gesperrte Modelle per disabled werden bei Pfeiltasten uebersprungen); gewaehltes Modell als Pille wie aktiver Sidebar-Eintrag (kein Haken mehr).
- Prompt-Input: voice (Mikrofon-Knopf neben Senden, gedrueckt halten = aufnehmen, Loslassen = fertig; Web Speech API, lib/voice.js, Ereignisse milled-prompt-voice-start/-end, voice-lang).

- Spracheingabe: Wellenanzeige unten in der Karte (48 Balken, echter Mikrofonpegel per AudioContext/AnalyserNode, lib/voice.js levelsFromBytes); ohne Mikrofonzugriff ruhige Idle-Animation.

- Wellenanzeige nach Vorlage: in der Werkzeugzeile zwischen Aktionen und Knoepfen, symmetrisch (49 Striche, Mitte am hoechsten, Huellkurve), 2px-Striche in Textfarbe. Hinweis: Vite sieht Aenderungen im verlinkten @milled/ui-Paket teils nicht; dann ai.css bzw. resources/css/app.css anfassen (touch).

- Directive x-milled-dismiss="open" (lib/dismiss.js, in index.js registriert): meldet Esc/Klick aussen als Ereignis milled-dismiss { reason, returnFocus }; Modifier .window .stop .escape .outside. Umgestellt: Dropdown, Context-Menu, Popover, Select-Menue, Setting-Picker, Phone, Color-, Date-, Time-Picker, Nav-Menue. Offen (eigene Logik, nicht angefasst): Modal, Drawer, Search, Command, Autocomplete, Sidebar-Flyout, Widget, Navbar, Menu-Toggle, Action-Bar, Map.
- Docs-Seite nav-menu heisst in der Oberflaeche einheitlich 'Mega-Menü' (Komponente bleibt <milled:nav-menu>).

- Docs-Gruppe 'Layout & Navigation' geteilt: 'Navigation' (Breadcrumbs, Handy-Menü, Mega-Menü, Menu Toggle, Navbar, Pagination, Sidebar, Site Header, Sprungnavigation, Topbar) und 'Layout' (Rest).


## Map auf MapLibre umgebaut (Vorlage HeroUI Pro)
- <milled:map> ist jetzt MapLibre GL (maplibre-gl ^6.22, BSD-3, Abhaengigkeit von @milled/ui, per dynamischem Import lazy geladen, eigener Chunk) mit OpenFreeMap-Stilen (Positron hell / Dark, ohne Schluessel; tiles.openfreemap.org). Die SVG-Laenderkarte (Atlas.php, Projection.php, build-maps.mjs, ui/maps) ist entfernt.
- Teile: map (center, zoom, min/max-zoom, pitch, bearing, style, styles, theme, ratio, height, controls, tools, interactive, cooperative, label), map-marker, map-popup, map-route, map-arc, map-cluster-layer. Blade rendert nur versteckte Datenelemente (data-milled-map-item), map.js baut Marker/Popups/Layer.
- Hell/Dunkel: lib/map.js resolveTheme (Klasse dark / data-(milled-)theme, NICHT die Systemeinstellung, wie der Milled-Look); setStyle bei Wechsel, Ebenen kommen per style.load neu.
- Datenschutz: Browser laedt Stile/Kacheln von openfreemap.org (IP geht dorthin) -> Hinweis in Docs; eigener Stil per style/styles oder Selbsthosting. Namensnennung (MapLibre) Pflicht, automatisch.
- Pruefung: Chrome-CDP mit --use-angle=swiftshader --enable-unsafe-swiftshader (WebGL headless); Produktions-Build (vp build) getestet, Worker als ?url-Asset.

- Map Handy: min-height 15rem, Namensnennung klappt nach dem Laden zu (details), Vollbild 100vh; Handy-Pruefung (390px) ohne Ueberlauf.


## Card zusammengelegt (article-card, media-card, widget)
- <milled:card> ist die eine Karte: image/image-position (top|bottom|start|end|cover)/image-ratio, slot media, href (Titel-Link ueberspannt die Karte, Buttons darin bleiben bedienbar), category/date/author (Artikel), legend/actions/controls/footer/meta/header-Slots, inset (Widget-Look), tag (div|section|article|li), frame/glow/tone/flush wie bisher.
- Der Inhalt bestimmt die Darstellung: .milled-card ist ein Container (container: milled-card / inline-size); Bild start/end steht nur ab 30rem Kartenbreite neben dem Text, schmale Karten (<22rem) haben kleinere Abstaende, breite (>=48rem) groessere. Widget-Raster nutzt @container (>=40rem Rasterbreite) statt @media.
- article-card und media-card sind entfernt (Blade, CSS, Docs-Seiten, Vorschauen); Widget bleibt als duenne Huelle um card inset (span/resizable/name/spans, Raster, Anpassen-Modus) und behaelt die Klassen .milled-widget*, die das Raster braucht. Card-Optik des Widgets steckt in layout/card.css.
- Blade-Stolperstein: @endisset direkt hinter </x-slot:...> in derselben Zeile wird nicht kompiliert; Slots auf eigene Zeilen setzen. Ein Attribut-Bag in einem Komponenten-Tag muss $attributes heissen ({{ $attributes }}).


## Hinweisboxen zusammengelegt (alert, callout, alert-card, toast)
- <milled:alert> hat appearance box|bar|card (bar = frueher callout, card = frueher alert-card), variant info|accent|success|warning|danger (Aliase note=info, tip=success), icon, dismissible, actions-Slot. callout und alert-card sind entfernt (Blade, CSS, Docs, Vorschauen); der Toast ist ein schwebendes Alert (.milled-alert--floating, Klasse milled-toast bleibt als Hook), mit Symbol je Variante.
- Statusfarben: neues Token --color-milled-info (Blau, hell #2563eb / dunkel #60a5fa, plus -contrast und -text), Warnung jetzt Gelb (hell #ca8a04, dunkel #eab308), Erfolg gruen, Fehler rot; Info ist nicht mehr die Primaerfarbe des Presets.

- Statusfarben sind feste Theme-Tokens wie bei Bootstrap (info blau, success gruen, warning gelb, danger rot; je Farbe, -contrast, -text; hell und dunkel in theme.css). Variante info gibt es jetzt auch bei badge, progress, sidebar-nav-item-badge und loader; gefuellte Badges nutzen --milled-badge-contrast (auf Gelb dunkler Text). Theme-Seite hat den Abschnitt Statusfarben (Klassen muessen ausgeschrieben sein, Tailwind erzeugt keine zusammengesetzten Namen).

## STAND 18.12.2026 - Mehrsprachigkeit: Schritt 1 erledigt, Schritt 2 BEWUSST HINTEN ANGESTELLT
- **Zwei Arten von Texten, getrennt gehalten:**
  1. *Komponenten-relevant, wird mit dem Paket ausgeliefert:* `packages/laravel/lang/{de,en}/milled.php` (Blade/PHP, Aufruf `__('milled::milled.gruppe.schluessel')`) und `packages/ui/src/lib/i18n.js` (Meldungen im Browser, Aufruf `t('gruppe.schluessel', {...})`). **Erledigt**: alle Komponenten sind zweisprachig (de, en), 7 Komponenten mit festem Deutsch umgestellt (kanban, kanban-column, kanban-card, widget, widget-column, widget-grid, announcement-bar). Waechter-Tests: `tests/Feature/MilledTranslationsTest.php` (gleiche Schluessel in de und en, kein fester deutscher Text in Komponenten, englische Ausgabe) und `packages/ui/test/i18n.test.js`. Neue Komponente = Texte in BEIDE lang-Dateien (und i18n.js bei JS-Meldungen), sonst schlaegt der Test an.
  2. *Seiten-relevant, nur fuer diese Website (nicht ausgeliefert):* Startseite, Kopf-/Fusszeile, Menues, Presets, Lizenzen, Galerie-Titel, Anmeldung/Einstellungen, Docs. **Noch deutsch fest im Quelltext** (site 10 Dateien, docs 225 Dateien, gallery 17, presets 3; 0 Aufrufe von __()). Anmeldung/Einstellungen nutzen `__()` mit englischen Schluesseln und `lang/de.json` (118 Eintraege), `lang/en.json` fehlt.
- **Plan fuer Schritt 2 (Reihenfolge):** (1) Oberflaeche der Website in `lang/{de,en}/site.php`; (2) `lang/en.json` fuer Anmeldung/Einstellungen; (3) Verzeichnis der Docs (Titel, Beschreibungen aus `config/milled-docs.php`) in `lang/{de,en}/docs.php`; (4) die 225 Docs-Seiten, je Seite eine Sprachdatei `lang/{de,en}/docs/<seite>.php`, `x-docs.block` bekommt eine feste `id` (aus dem deutschen Titel), damit Sprungmarken wie #drilldown-menu stabil bleiben; Beispielinhalte in Demos (z. B. "Kontakt", "Anmelden") sind Beispieldaten und bleiben zunaechst deutsch. (5) Kommentare am Anfang der Komponentendateien (Quelle der Eigenschaften-Tabelle in den Docs) sind Entwicklerdokumentation, spaeter entscheiden.
- **Sprachwechsler fertig:** `<milled:language-switcher>` (Menue/Knopfgruppe mit Flaggen), `Route::milledLocale('sprache')`, Middleware `Milled\Http\Middleware\SetLocale` (Cookie `milled_locale`), `Milled\Locale` (config `milled.locales`, `milled.locale_labels`). In der Kopfzeile und im Handy-Menue eingebaut. Solange Schritt 2 offen ist, aendert er nur die Texte der Komponenten.
- Offen (Entscheidung Nutzer): Meldungen von `milled:install` / `milled:warm` sind deutsch (Entwickler-Ausgabe).

## STAND 18.12.2026 - Skeleton / Ladezustaende (Plan, noch nichts gebaut)
- Idee des Nutzers: Komponenten bringen, wo es noetig ist, einen eigenen Skeleton-Ladezustand mit; bei langsamen Inhalten erst Skeleton, dann Inhalt. Am Markt ist ein Skeleton-Baustein Standard (shadcn, Flux, HeroUI, Mantine), Livewire hat `lazy` + `placeholder()`; **selten** ist ein passender Ladezustand je Komponente (gleiche Form/Groesse wie der Inhalt) fuer Blade/Livewire/Alpine -> Mehrwert.
- Bestand (Audit 18.12.): von 190 Komponenten kennen nur 6 einen Ladezustand: button (loading, aria-busy), chat-conversation (loading-prop, aria-busy), chat-loader (skeleton), markdown (aria-busy), reasoning (aria-busy), skeleton (Element: lines, circle, width, height; Schimmern mit prefers-reduced-motion aus).
- Plan: einheitliche Eigenschaft `loading` an passenden Komponenten (Skeleton in Form und Groesse des Inhalts, Container aria-busy="true", Skeleton aria-hidden, Schimmern aus bei reduzierter Bewegung, Hoehe gleich = kein Layout-Sprung); optional Wrapper `<milled:lazy>` fuer Livewire/Alpine. Erste Runde (Vorschlag): card/widget, table/data-table, chart, avatar, item/Liste, stat-card; danach map, kanban, activity-feed, timeline, chat-message, setting-list, comparison-table. Nicht noetig: button-aehnliche und Eingabe-Elemente (switch, badge, kbd ...). Docs-Block "Ladezustand" je Komponente, Tests fuer aria-busy, gleiche Hoehe, Umschalten.

## STAND 18.12.2026 - Ideen zum Merken (Nutzer will dazu noch recherchieren, NICHT umsetzen ohne Ruecksprache)

### A) Skeleton: Groessen ohne Messen (Ergaenzung zum Skeleton-Plan oben)
- Frage des Nutzers: Macht es Sinn, wenn die Skeletons Texthoehen/Inhalte nicht dynamisch erkennen? Antwort/Empfehlung: **Kein Messen des echten Inhalts als Standard** (der Inhalt ist beim Skeleton noch nicht da; verstecktes Vorab-Rendern kostet genau das, was das Skeleton ersparen soll; Flackern; schlecht mit SSR und Livewire-`loading`).
- Stattdessen "dynamisch" ueber **Design-Werte**: Zeilen in `1lh`, Breiten in `ch`/`em`, Hoehen aus `--milled-control-*` mal `--milled-density`, Rundungen aus den Radius-Tokens -> das Skeleton folgt Schrift, Dichte und Radius des Presets automatisch (lh/ch in allen aktuellen Browsern).
- Weitere Bausteine: (1) Form des Inhalts nachbilden (Tabelle: Kopf + Zeilen, Card: Titel + Text, Chart: Flaeche + Achse); (2) erwartete Menge per Prop (`rows`, `lines`, Mindesthoehe); (3) **optional** "letzte Groesse merken" (Prop `name`, Hoehe/Zeilenzahl in sessionStorage, beim naechsten Besuch genutzt) = aus echten Daten ohne Messen beim ersten Mal. Grenze: bei sehr unterschiedlich langen freien Texten bleibt ein Sprung moeglich.
- Nutzer recherchiert dazu noch (Stand der Technik, z. B. Auto-Skeletons aus dem DOM, content-visibility/contain-intrinsic-size).

### B) Seiten-Ladezeit anders optimieren: nur laden, was gebraucht wird (Ideen, zu recherchieren)
- Gedanke des Nutzers: Das Paket soll etwas mitliefern, das die Ladezeit senkt, z. B. **nur den sichtbaren Bereich laden/rendern** und den Rest nachziehen.
- Messwerte vom 18.12.2026 (HTML-Groesse, lokal): Startseite ca. 314 KB, /docs/button ca. 403 KB, /galerie ca. 687 KB, /galerie/analytics ca. 205 KB; Docs-Seiten allgemein 300-460 KB HTML (siehe auch Aufgabe "Map-Seite" weiter oben, Footer-Widget zeigt Seitengroesse). Lighthouse steht bei 100/100/100 (Meilenstein), also Feinschliff, keine Not.
- Kandidaten (nur Ideen): (1) `content-visibility: auto` + `contain-intrinsic-size` fuer Bereiche unterhalb des sichtbaren Teils (rendern erst beim Scrollen; mit Skeleton-Groessen aus A abstimmen); (2) Livewire `lazy` / eigener `<milled:lazy>`-Wrapper mit Alpine `x-intersect`: Inhalt unterhalb des Sichtbaren erst bei Annaeherung per Anfrage nachladen; (3) schwere JS-Teile (map/MapLibre, chart, editor, code-block Highlighter) per dynamischem import() erst laden, wenn die Komponente im Sichtbereich ist; (4) Bilder/iframes `loading="lazy"`, `decoding="async"`, feste Groessen gegen Layout-Sprung; (5) die Mega-Menues stecken doppelt im HTML (Desktop-Panel + Handy-Menue, viele Inline-SVG-Icons) -> Menue-Inhalt erst beim Oeffnen nachladen oder Icons per `<use>`-Sprites; (6) Icons als Sprite statt je Vorkommen eingebettet; (7) CSS in Teilen je Komponente laden statt eines Pakets (Tailwind-Ausgabe ca. 376 KB roh); (8) Schriften: nur benoetigte Schnitte vorladen (preload bereits fuer 3 Instrument-Sans-Dateien). Die Docs-Seiten mit sehr vielen Vorschauen koennten ihre Vorschauen unterhalb des Sichtbaren lazy rendern.
- Wichtig vor jeder Umsetzung: erst messen (Lighthouse/Trace, HTML-Groesse, LCP/CLS/INP), dann nur das tun, was messbar hilft; auf Barrierefreiheit achten (Inhalt muss auch ohne JavaScript und fuer Suchmaschinen/Screenreader erreichbar bleiben, nicht nur per Scroll-Nachladen).

## REIHENFOLGE DER OFFENEN THEMEN (Stand 18.12.2026, vom Nutzer festgelegt)
1. Skeleton / Ladezustaende (Plan weiter oben; Runde 1 wartet auf Freigabe: card/widget, stat-card, avatar, item, table/data-table, chart; `<milled:lazy>` noch offen).
2. Mehrsprachigkeit Schritt 2 (Seiten-Texte der Website) - bewusst hinten angestellt.
3. **GANZ ZUM SCHLUSS: Seiten-Ladezeit optimieren** (Abschnitt B oben: nur Sichtbares laden/rendern, lazy, schwere JS-Teile nachladen, Menues/Icons schlanker, CSS/Schriften). Erst nach allem anderen, dann gemeinsam mit Messung (Lighthouse, HTML-Groesse, LCP/CLS/INP) und der Recherche des Nutzers. Die Skeleton-Groessen (Abschnitt A) werden dabei mit `content-visibility`/`contain-intrinsic-size` abgestimmt.

## STAND 18.12.2026 - Teleport fuer Overlays (Phase 1 erledigt, Phase 2 offen)
- **Phase 1 erledigt:** Vollbild-Overlays **modal, drawer, search, command** werden standardmaessig per Alpine `<template x-teleport="body">` ans Ende des body verschoben (Prop `teleport`: `body` | `#id` | `.klasse` | `false`; ungueltige Werte -> body). In echtem Chrome (CDP-Skript) geprueft: Overlay steckt direkt im body, Fokus im Dialog bzw. Eingabefeld, Esc schliesst, Suche zeigt Treffer. Livewire 4 kennt `_x_teleportBack` (wire:-Direktiven in teleportierten Modals finden ihre Komponente). Tests: `tests/Feature/MilledTeleportTest.php`. Vorsicht: In Vorschauen mit eigenem Preset-Bereich (`<milled:preset scope>`) verliert ein Overlay im body die Bereichsfarben -> dort `teleport="false"` oder ein Ziel innerhalb des Bereichs (die Modals der Preset-Seite stehen auf Seitenebene, sind also unkritisch).
- **Phase 2 offen (braucht Entscheidung):** an einen Ausloeser gebundene Panels (dropdown, context-menu, popover, select-menu, autocomplete, phone, setting-picker, date-picker, time-picker, color-picker, model-selector, tooltip, nav-menu-Panel) sind heute `position: absolute` im Elternelement und werden von `overflow`/Stapelkontext der Umgebung abgeschnitten (z. B. ein Select im scrollenden Modal-Body). Teleport braucht hier eine Positionierung (Koordinaten aus dem Ausloeser, Umklappen am Rand, Nachfuehren bei Scroll/Resize). Optionen: (a) gemeinsamer JS-Helfer `milledAnchor` (position: fixed + getBoundingClientRect, flip, ResizeObserver/scroll), (b) native Popover-API (`popover`, Top Layer) + CSS-Anchor-Positioning, falls die Browser-Unterstuetzung ausreicht (vor Entscheidung pruefen), (c) `<dialog>` + showModal() fuer Modal/Drawer (Top Layer ohne Teleport). Zusammen mit dem Laden von Inhalten denken: Inhalt von Overlays optional erst beim Oeffnen rendern (`x-if`, Prop `lazy`), weniger HTML beim Laden und passend zum Skeleton-Plan; Zustand von Formularen geht beim Schliessen dann verloren (Opt-in).

## STAND 18.12.2026 - Ausloeser je Overlay (wie bei Flux) - erledigt
- **Entscheidung des Nutzers:** Wie bei Flux hat **jedes Element seinen eigenen Ausloeser**, der nur den Namen uebergibt; das zu oeffnende Element hat nur den Namen. Eine gemeinsame `<milled:trigger>`-Komponente wurde probiert und wieder entfernt.
- **Komponenten:** `<milled:modal-trigger name>`, `<milled:drawer-trigger name>`, `<milled:search-trigger [name]>`, `<milled:command-trigger [name]>` (ohne Namen heissen Suche "search" und Palette "command") sowie `<milled:modal-close [name]>` und `<milled:drawer-close [name]>` (ohne Namen: schliesst das Fenster, in dem sie stehen). Umschlag `display: contents`, der Knopf bleibt das Bedienelement, `aria-haspopup="dialog"`, ein Link im Umschlag oeffnet statt zu navigieren.
- **Darunter gemeinsame Ereignisse:** `milled-open` / `milled-close` mit `{ name, type }` (name auch als Text oder `{name}` von Livewire `dispatch(name: ...)`; type modal | drawer | search | command begrenzt auf die Art). Alte Ereignisse (milled-modal-open, milled-search-open, milled-command-open) funktionieren weiter. JS: `overlayTarget()` in `dialog.js` (Test `packages/ui/test/dialog.test.js`).
- **Aus PHP:** Trait `Milled\Concerns\ControlsOverlays` (`openOverlay($name, $type = null)`, `closeOverlay(...)`) oder `$this->dispatch('milled-open', name: '...')`. Tests `tests/Feature/MilledTriggerTest.php`; Doku auf den Seiten Modal (Block "Aus PHP und JavaScript oeffnen"), Drawer, Search, Command.
- In echtem Chrome geprueft (CDP-Skript): Trigger oeffnet, Fokus im Dialog, close-Ausloeser schliesst, falsche Art oeffnet nicht, Ereignis als Text/Objekt, Suche mit Eingabefeld-Fokus.
- Dropdown/Popover/Select usw. haben ihren Ausloeser wie Flux schon im Slot "trigger" (Phase 2 des Teleports betrifft deren Positionierung, siehe oben).

## STAND 18.12.2026 - Teleport: Entscheidung des Nutzers (ersetzt "Phase 2" oben)
- **Teleport nur fuer Elemente OHNE direkten Bezug zu einem Ausloeser:** modal, drawer, search, command und das **Handy-Menue des Site-Headers** (alle erledigt). Die an einen Ausloeser gebundenen Panels (dropdown, popover, select-menu, autocomplete, date-/time-/color-picker, tooltip, nav-menu-Panel ...) bleiben bewusst wie sie sind; "Phase 2" (Positionierungs-Helfer, Popover-API) ist damit **gestrichen**.
- **Site-Header-Handymenue:** Prop `teleport` (body | #id | .klasse | false, Standard body). Vorher lag das Menue im Fluss der Kopfzeile: beim Oeffnen wuchs die Kopfzeile von 69 auf 794 px, der Seiteninhalt rutschte um 725 px nach unten (Layout-Sprung). Jetzt ist es ein Overlay (position: fixed, Oberkante = Unterkante der Leiste, Variable `--milled-site-header-bottom`, von der Kopfzeile beim Oeffnen/Scrollen/Resize gesetzt, z-index 39); Klassen `milled-site-header__mobile--overlay` und `--floating` (schwebende Kopfzeile: Karte mit Abstand, runden Ecken, Schatten). Esc und Link-Klick schliessen weiter. Ohne Handy-Menue-Slot ist nichts zu teleportieren. In echtem Chrome geprueft (390 px): Kopfzeile bleibt 69 px, Inhalt springt nicht, auch mit schwebender Kopfzeile.
- Blade-Falle gemerkt: `@if` direkt hinter einem Wort ohne Leerzeichen (`false@if`) wird nicht als Direktive erkannt (`\B@`), das `@endif` danach bricht die Kompilierung ("unexpected endif"). Hilfsskript zum Pruefen: Blade-Datei kompilieren und `php -l` darauf.
- Werkzeug: `cdp.cjs` (Node, steuert echtes Chrome per DevTools-Protokoll: Seite laden, Klicks/JS auswerten, Screenshots) war in dieser Sitzung im Scratchpad, bei Bedarf neu schreiben (WebSocket ist in Node eingebaut).

## STAND 18.12.2026 - Mehrsprachigkeit Schritt 2 (Website und Docs) UMGESETZT
- **Verfahren (Abweichung vom frueheren Plan mit lang/{de,en}/site.php):** Der deutsche Text im Quelltext ist zugleich der Schluessel einer JSON-Uebersetzung: `{{ __('Deutscher Text') }}`, Englisch steht in `lang/en.json` (rund 1.576 Eintraege), Deutsch braucht keinen Eintrag (ohne Eintrag bleibt der Schluessel = Deutsch). Bestehendes `lang/de.json` (englische Schluessel der Auth-/Einstellungsseiten) bleibt; `"Startseite": "Start"` dort sorgt fuer "Start" im deutschen Brotkrumenpfad.
- **Docs-Bloecke:** `x-docs.block` uebersetzt Titel und Beschreibung selbst (`DocsText::t()`); die Seiten brauchen keine Aenderung. Sprungmarken kommen immer aus dem DEUTSCHEN Titel (`DocsText::anchor()`, gleich gebildet wie `slugify` in lib/toc.js), damit `#eintraege` in jeder Sprache gilt. Titel/Beschreibung einer Docs-Seite im deutschen Text zu aendern heisst: den Schluessel in lang/en.json mitziehen (Waechter: `tests/Feature/DocsTranslationTest.php`).
- **Windows-Falle:** `__('Pagination')` findet auf Windows (Dateisystem ohne Gross-/Kleinschreibung) die Datei lang/de/pagination.php und liefert ein Array. Fuer Texte aus Configs/Titeln immer `DocsText::t()` nehmen.
- **Docs-Verzeichnis** (`config/milled-docs.php`, `config/milled-gallery.php`) bleibt deutsch; die Anzeige uebersetzt (docs/index, docs/page, Seitenleiste, Suche `SiteSearch`, `PageSeo`). Preset-Bezeichnungen aus presets.json uebersetzt die Presets-Seite beim Anzeigen.
- **Bewusst noch Deutsch:** Beispielinhalte in Demos und Code-Beispielen; Prop-/Slot-Beschreibungen (Kommentare der Komponentendateien, Quelle der Eigenschaften-Tabellen); `App\Support\Licenses` (Verwendung/Hinweise der Lizenzseite); deutsche Meldungen aus dem JS des Preset-Baukastens; Zahlenformate ("1,5 s", "KW 1"); CLI-Meldungen von milled:install/milled:warm; Gallery-Screens (Beispieldaten).

## STAND 18.12.2026 - Scroll-Area und Einbau in die Layouts
- `<milled:scroll-area>` (components/scroll-area, ui/src/components/scroll-area): natives Scrollen, Leiste hover|always|hidden, Groessen xs-lg (Chrome/Safari ueber ::-webkit-scrollbar, Firefox nur thin/auto), Schatten per mask-image (@property-Laengen, nur wo Inhalt wartet), Pfeil-Knoepfe, stick (Chat), Steuerung ueber `milled-scroll-area-do` (name + action). Reine Rechnung `overflowState()` in scroll-area.js (JS-Tests).
- **Einbau ohne Einpacken:** `milled-scroll-fade` + `x-data="milledScrollFade"` direkt am scrollenden Element gibt vorhandenen Bereichen dieselben weichen Raender (data-up/down/left/right, Resize- und MutationObserver). Eingebaut in: Modal- und Drawer-Inhalt, Handy-Menue-Listen (mobile-nav, mobile-nav-group), Befehlspalette, Suche, Docs-Navigation. NICHT bei Elementen, die selbst einen Hintergrund haben (Maske blendet ihn mit aus): Sidebar, Handy-Menue-Overlay und Akkordeon, Tabellen-Rahmen (sticky Spalten).
- Gemeinsame Leiste: base.css `.milled-scrollbar` gilt jetzt auch fuer Sidebar, Dialog-Inhalt, Handy-Menue, Tabellen-Rahmen, Befehlspalette, Suche, Inset-Main.

## OFFENE PUNKTE zum Tagesende (18.12.2026) - alles andere ist committet
**Reihenfolge laut Nutzer unveraendert:** (1) Skeleton-Ladezustaende Runde 1 (card/widget, stat-card, avatar, item, table/data-table, chart; Freigabe und Entscheidung zu `<milled:lazy>` stehen aus), (2) Rest der Mehrsprachigkeit, (3) GANZ ZUM SCHLUSS Ladezeit-Optimierung (erst mit Messung und Recherche des Nutzers).

**Neu heute gebaut (Nutzer soll noch durchsehen):** Carousel-Ziehen (drag), Bento-Grid, Image (Vite-Pfade, srcset, picture, fit, Mischmodus), Marquee + Marquee-Reihen, Scroll-Area + `milledScrollFade` im Layout, Mehrsprachigkeit Website/Docs (lang/en.json).

**Noch nicht geprueft / bewusst offen:**
- Echte Touch-Geraete: Carousel-Ziehen (nur Maus per CDP getestet), Scroll-Area-Pfeile/ausgeblendete Leiste, Marquee-Pause-Knopf.
- `npm run build` mit `import.meta.glob(['../images/**'])` und `Vite::asset()` fuer `<milled:image>` (nur im Dev-Betrieb mit Hot-Datei geprueft); `placeholder="resources/..."` wird noch nicht ueber Vite aufgeloest.
- Marquee-Reihen mit `vertical` (Spalten) nur im Test, nicht im Browser; Fades im Handy-Menue, in Befehlspalette und Suche nicht visuell geprueft (Beispiele laufen nicht ueber).
- Scroll-Leiste in den Layouts ist dauerhaft leicht sichtbar; "nur bei Hover" gibt es nur in `<milled:scroll-area>`. Falls ueberall gewuenscht: kleine Aenderung in base.css (Daumen-Farbe nur bei :hover/:focus-within).
- Weiche Raender fehlen bewusst bei Sidebar, Handy-Menue-Overlay/Akkordeon, Tabellen-Rahmen (sticky Spalten) und Chat-Verlauf; ggf. spaeter ueber eine Variante ohne Hintergrund-Maske loesen.
- Docs: Code-Beispiele sind in rund 80 Bloecken absichtlich gekuerzt (Item 9, Table, Carousel, Dropdown, Nav-Menue). Falls der Nutzer volle Beispiele will: Seiten dort auf vollstaendigen Code umstellen (Werkzeug: Skripte docs-code-sync/docs-code-vs-demo, siehe Sitzung vom 18.12.).
- Mehrsprachigkeit: englische Texte nur maschinell geprueft (Platzhalter/Entities); inhaltliche Durchsicht der 895 Docs-Texte und der Website-Texte steht aus. Noch Deutsch: Beispielinhalte und Code-Beispiele in den Demos, Prop-/Slot-Beschreibungen (Kommentare der Komponentendateien), `App\Support\Licenses`, JS-Meldungen des Preset-Baukastens, Zahlenformate ("1,5 s", "KW 1"), CLI-Meldungen von milled:install/milled:warm, Gallery-Screens (Beispieldaten). Aenderung eines deutschen Titels/einer Beschreibung = Schluessel in lang/en.json mitziehen (Waechter-Test meldet es).
- Bento-Grid und Image/Marquee noch nicht in Galerie-Vorlagen verwendet.

## STAND 21.12.2026 - Start der Entwicklungsumgebung (Herd) untersucht
- Herd startet den Dev-Stack (`artisan dev`: logs, server, queue, vite) vollstaendig; alle Prozesse liefen, keine Port-Konflikte. Fehler gab es nur in der Startphase: solange Vite noch nicht antwortet, zeigt `AppServiceProvider::useBuildWhenViteIsDown()` die Seite mit dem Build aus `public/build`. Dieser Build war vom 18.12. und kannte neuere Alpine-Bausteine nicht (z. B. `milledScrollFade`) -> Konsolenfehler "... is not defined" (browser.log).
- **Regel:** `public/build` ist der Fallback fuer den Start. Nach groesseren Aenderungen an JS/CSS `npm run build` ausfuehren und danach `public/hot` mit dem alten Inhalt (`https://milled-nodepackage.test:5173`) wiederherstellen (der Build loescht die Datei). Build dauert unter 2 s. Am 21.12. neu gebaut; Fallback ohne Fehler geprueft.
- Offen/beobachten: einmal (15:23 UTC) fehlte das ganze Milled-Plugin (1.600 Fehler in einer Anfrage); Ursache nicht reproduziert (vermutlich Seite geladen, waehrend Vite noch Module auslieferte). `app.js` haengt sich nur an `alpine:init`; kommt Alpine vorher, fehlt das Plugin ganz. `storage/logs/browser.log` ist 55 MB gross (Boost-Browserlog, waechst ungebremst); bei Bedarf leeren.

## STAND 21.12.2026 (spaeter) - Weisse Seite beim Start: Ursachen und Behebung
- **Ursache 1 (500):** `<milled:image src="resources/...">` rief `Vite::asset()` auf; im Fallback-Build fehlte das Bild im Manifest (die Anweisung `import.meta.glob([...])` ohne Verwendung wird von Rolldown/vite-plus wegoptimiert) -> ViteException -> Fehlerseite statt der Docs-Seite. Behoben: `export const images = import.meta.glob(['../images/**'])` in resources/js/app.js (Export bleibt erhalten, Bilder stehen im Manifest) UND die Komponente faengt fehlende Dateien ab (meldet den Fehler, nutzt `asset($url)`, Ersatzflaeche statt 500).
- **Ursache 2 (5-8 s weiss):** Unter Windows antwortet ein geschlossener Port nicht mit einer Absage, jeder Verbindungsversuch kostet die volle Wartezeit; `useBuildWhenViteIsDown()` probierte 3 Adressen mit je 1,5 s bei JEDER Seite (4,5 s). Jetzt 0,4 s je Adresse und das Ergebnis "laeuft nicht" wird 5 s in `storage/framework/vite.down` gemerkt (erste Seite ca. 1,6 s, danach 0,3 s). Test in StaleViteHotFileTest.
- Fallback-Build in `public/build` regelmaessig neu bauen (`npm run build`, danach `public/hot` wiederherstellen).

## STAND 21.12.2026 - Layout nutzt die Scroll-Area selbst
- `<milled:sidebar>`: Marke oben und Fussbereich bleiben stehen, nur die Navigation scrollt in `<milled:scroll-area size="sm" class="milled-sidebar__scroll">` (weiche Raender); eingeklappt (collapsed) bleibt alles sichtbar (Flyouts nicht abschneiden). Die Sidebar im Drawer (Handy) scrollt ueber den Drawer-Inhalt.
- `<milled:main :inset>`: Flaeche (Rand/Rundung/Hintergrund) bleibt fest, der Inhalt scrollt in `<milled:scroll-area class="milled-main__scroll">`; Innenabstand liegt in `.milled-main__body`. Ohne inset und unter lg scrollt wie bisher die Seite.
- Scroll-Area: Viewport ist nur fokussierbar (`tabindex=0`), solange er wirklich scrollt.
- Regel des Nutzers: Milled-Komponenten sollen sich, wo noetig, selbst verwenden (Dogfooding). Weitere Kandidaten bei Bedarf: Tabellen-Rahmen (horizontal), Code-Block, Chat-Verlauf.

## STAND 21.12.2026 - Scroll-Area: neue Standardwerte (schlicht)
- Ohne Angaben ist die Scroll-Area schlicht: Leiste dauerhaft sichtbar (`variant="always"`), KEIN Schatten, KEINE Knoepfe. `hover`, `hidden`, `shadow`, `buttons` sind Optionen; `buttons` schaltet den Schatten immer ein (die Knoepfe liegen im Schattenbereich). Layout (Sidebar, Main-Flaeche) setzt `variant="hover"` und `shadow` ausdruecklich. Docs-Navigation links: `variant="hidden" buttons`; Sprungnavigation rechts: Standard. Test: MilledContentTest (scroll area looks plain by default).

## STAND 21.12.2026 - Editor mit Markdown, Ausgabe-Komponente `<milled:rich-text>`
- **Editor** (`<milled:editor>`): neues Prop `format` = `markdown` (Standard) | `html`. Markdown-Modus speichert Markdown (hidden textarea), Werkzeugleiste nur mit dem, was Markdown kann (Fett, Kursiv, Durchgestrichen, H2, Zitat, Listen, Link, Formatierung entfernen) plus Schalter "Markdown" (Quelltext bearbeiten, zurueck in die formatierte Ansicht). HTML-Modus: zusaetzlich Unterstrichen und Ausrichtung; Start-HTML wird serverseitig bereinigt (`Milled\Html::sanitize`). Wegen des neuen Standards stehen Beispielwerte jetzt als Markdown (Galerie "produkt-anlegen", Docs-Vorschau).
- **Umwandler im Browser:** `ui/src/lib/markdown.js` (`markdownToHtml`, `htmlToMarkdown`, ohne Abhaengigkeit, Eingaben werden maskiert; Tests `ui/test/markdown.test.js`). Nur fuer die Bearbeitungsansicht; die Ausgabe fuer Besucher erzeugt der Server.
- **Ausgabe:** `<milled:rich-text :content="$text" />` (Markdown, Standard) bzw. `format="html"` (Positivliste, `Milled\Html`): gespeicherte Inhalte formatiert und sicher ausgeben; gleiche Gestaltung wie `<milled:markdown>` (Klasse milled-markdown). Docs-Seiten editor und rich-text.
- Offen/Idee: Tabellen, Bilder und Code-Hervorhebung im Editor; Markdown-Vorschau neben dem Quelltext; Livewire-Beispiel zum Speichern/Laden.

- **Editor-Werkzeuge einstellbar (21.12.):** Prop `tools` (Liste oder Text, z. B. `heading|bold,italic,code|bullet,ordered|link|undo,redo`, `|` = Trenner). Namen: heading (Dropdown "Textformat": Absatz, Ueberschrift 1-3 als `<milled:dropdown>`, man kommt immer zum Absatz zurueck), bold, italic, strike, code, bullet, ordered, blockquote, link, clear, undo, redo; nur HTML-Modus: underline, subscript, superscript, highlight, align-*; nur Markdown-Modus: source. Undo/Redo sind NICHT im Standard (optional). Nicht unterstuetzte Werkzeuge des Formats werden ausgeblendet. `Milled\Html` erlaubt zusaetzlich sub, sup, mark.
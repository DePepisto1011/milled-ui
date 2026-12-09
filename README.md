# Milled

Eigenständiges UI-Kit für **Tailwind CSS v4**, **Alpine.js** und Laravel/Livewire.
Milled hat keine Abhängigkeit zu Flux UI. Alle Komponenten sind selbst gebaut.

> **Status:** Meilenstein M0 (Fundament). Komponenten folgen ab M1. Den aktuellen Stand und die Planung findest du in [`MEMORY.md`](./MEMORY.md).

## Voraussetzungen

- Node.js 20 oder neuer
- `tailwindcss` ^4 und `alpinejs` ^3 (werden als Peer-Dependencies erwartet)

## Installation in einem Laravel-Projekt

```bash
npm install ../pfad/zu/milled
```

Danach in `resources/css/app.css`:

```css
@import "tailwindcss";
@import "@local/milled/css";
```

Und in `resources/js/app.js`:

```js
import Alpine from 'alpinejs';
import milled from '@local/milled/js';

Alpine.plugin(milled);
window.Alpine = Alpine;
Alpine.start();
```

> Hinweis: Wenn Livewire 3/4 eingebunden ist, bringt es Alpine selbst mit. Dann nur `Alpine.plugin(milled)` im `alpine:init`-Event aufrufen. Die Details ergänzen wir, sobald die ersten Komponenten fertig sind.

## Playground (lokale Testseite)

```bash
npm install
npm run build:playground   # baut das CSS einmalig
npm run serve:playground   # startet http://localhost:4173
```

Zum Entwickeln mit automatischem Neubau: `npm run dev:playground` in einem zweiten Terminal.

## Ordnerstruktur

| Pfad | Inhalt |
|---|---|
| `src/theme.css` | Design-Tokens (Farben, Schriften, Radien) |
| `src/index.css` | CSS-Einstiegspunkt |
| `src/index.js` | Alpine-Plugin |
| `playground/` | Testseite |
| `doc/entwuerfe/` | Design-Entwürfe (nur Orientierung) |
| `MEMORY.md` | Status und Planung |

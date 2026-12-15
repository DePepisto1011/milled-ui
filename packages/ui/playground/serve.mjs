// Kleiner statischer Server nur für die lokale Vorschau.
// Was: liefert das Paketverzeichnis über http://localhost:4173 aus.
// Warum: Der Browser erlaubt ES-Module nicht über file://, daher braucht die Testseite einen Server.
//        Absichtlich ohne Zusatz-Pakete, damit das Paket minimal bleibt.
import { createServer } from 'node:http';
import { readFile } from 'node:fs/promises';
import { extname, join, normalize } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = fileURLToPath(new URL('..', import.meta.url));
const typen = {
    '.html': 'text/html; charset=utf-8',
    '.css': 'text/css; charset=utf-8',
    '.js': 'text/javascript; charset=utf-8',
    '.svg': 'image/svg+xml',
};

createServer(async (req, res) => {
    // Wichtig: ".." entfernen, damit niemand Dateien außerhalb des Pakets lesen kann.
    const pfad = normalize(decodeURIComponent(new URL(req.url, 'http://x').pathname)).replace(/^(\.\.[/\\])+/, '');
    const datei = join(root, pfad === '/' || pfad === '\\' ? 'playground/index.html' : pfad);
    try {
        const inhalt = await readFile(datei);
        res.writeHead(200, { 'Content-Type': typen[extname(datei)] ?? 'application/octet-stream' });
        res.end(inhalt);
    } catch {
        res.writeHead(404);
        res.end('Nicht gefunden');
    }
}).listen(4173, () => console.log('Playground: http://localhost:4173'));

import test from 'node:test';
import assert from 'node:assert/strict';
import { checkSetup, headViews, providerRegistered, patchCss, patchHead, patchJs, patchProvider, patchToasts } from '../bin/lib/patch.mjs';

const blade = '../../node_modules/@local/milled/blade';

test('patchCss: Import nach Tailwind und @source, beim zweiten Mal nichts mehr', () => {
    const css = "@import 'tailwindcss';\n\n@source '../views';\n";
    const next = patchCss(css, blade);
    assert.match(next, /@import 'tailwindcss';\n@import '@local\/milled\/css';\n\n\/\*[^\n]*\*\/\n@source '\.\.\/\.\.\/node_modules\/@local\/milled\/blade';\n/);
    assert.equal(patchCss(next, blade), null);
});

test('patchCss: ohne Tailwind-Import oben einfügen; nur @source ergänzen, wenn der Import schon da ist', () => {
    assert.match(patchCss('body { color: red; }\n', blade), /^@import '@local\/milled\/css';/);
    const onlyImport = "@import 'tailwindcss';\n@import '@local/milled/css';\n";
    const next = patchCss(onlyImport, blade);
    assert.equal(next.match(/@local\/milled\/css/g).length, 1);
    assert.match(next, /@source '\.\.\/\.\.\/node_modules\/@local\/milled\/blade';/);
});

test('patchJs: mit Livewire über alpine:init, ohne Livewire mit eigenem Alpine-Start', () => {
    const livewire = patchJs("import './bootstrap';\n", true);
    assert.match(livewire, /alpine:init/);
    assert.match(livewire, /window\.Alpine\.plugin\(milled\)/);
    assert.equal(patchJs(livewire, true), null);

    const plain = patchJs('', false);
    assert.match(plain, /import Alpine from 'alpinejs';\nimport milled from '@local\/milled\/js';\n\nAlpine\.plugin\(milled\);\nwindow\.Alpine = Alpine;\nAlpine\.start\(\);/);
});

test('patchJs: vorhandenes Alpine bekommt das Plugin vor Alpine.start()', () => {
    const js = "import Alpine from 'alpinejs';\n\nwindow.Alpine = Alpine;\nAlpine.start();\n";
    const next = patchJs(js, false);
    assert.equal(next, "import Alpine from 'alpinejs';\nimport milled from '@local/milled/js';\n\nwindow.Alpine = Alpine;\nAlpine.plugin(milled);\nAlpine.start();\n");
});

test('patchProvider: Schleife in boot() und use-Zeile, Windows-Zeilenenden bleiben', () => {
    const php = [
        '<?php',
        '',
        'namespace App\\Providers;',
        '',
        'use Illuminate\\Support\\ServiceProvider;',
        '',
        'class AppServiceProvider extends ServiceProvider',
        '{',
        '    public function boot(): void',
        '    {',
        '        //',
        '    }',
        '}',
        '',
    ].join('\r\n');
    const next = patchProvider(php, 'node_modules/@local/milled/blade/paths.php');
    assert.match(next, /use Illuminate\\Support\\ServiceProvider;\r\nuse Illuminate\\Support\\Facades\\Blade;\r\n/);
    assert.match(next, /    \{\r\n        \/\/ Milled: [^\r]*\r\n        foreach \(require base_path\('node_modules\/@local\/milled\/blade\/paths\.php'\) as \$path\) \{\r\n            Blade::anonymousComponentPath\(\$path, 'milled'\);\r\n        \}\r\n\r\n        \/\/\r\n/);
    assert.ok(!/[^\r]\n/.test(next), 'nur \\r\\n als Zeilenende');
    assert.equal(patchProvider(next, 'node_modules/@local/milled/blade/paths.php'), null);
    assert.equal(patchProvider('<?php class X {}', 'x'), null);
});

test('patchHead und patchToasts: nach @vite bzw. vor </body>, gleiche Einrückung, einmalig', () => {
    const head = "<head>\n    @vite(['resources/css/app.css', 'resources/js/app.js'])\n</head>\n";
    const withPreset = patchHead(head, 'm1583106');
    assert.match(withPreset, /    @vite\([^\n]*\n    \{\{-- Milled[^\n]*\n    <x-milled::preset code="m1583106" \/>\n<\/head>/);
    assert.equal(patchHead(withPreset), null);
    assert.equal(patchHead('<div></div>'), null);

    const layout = '<html>\n    <body>\n        {{ $slot }}\n    </body>\n</html>\n';
    const withToasts = patchToasts(layout);
    assert.match(withToasts, /        \{\{ \$slot \}\}\n        \{\{-- Milled[^\n]*\n        <x-milled::toast-container \/>\n    <\/body>/);
    assert.equal(patchToasts(withToasts), null);
});

test('checkSetup: zeigt, was fehlt, und erkennt eine fertige Einrichtung', () => {
    const empty = checkSetup({ installed: false, css: "@import 'tailwindcss';", js: '', provider: '<?php', views: [{ file: 'resources/views/layouts/app.blade.php', content: "@vite('x')\n</body>" }], livewire: false, alpine: false });
    assert.equal(empty.filter((c) => !c.ok).length, empty.length);
    assert.ok(empty.some((c) => c.label === 'Alpine.js installiert'));

    const view = "<head>\n@vite('x')\n<x-milled::preset code=\"default\" />\n</head>\n<body>\n<x-milled::toast-container />\n</body>";
    const ready = checkSetup({
        installed: true,
        css: patchCss("@import 'tailwindcss';", blade),
        js: patchJs('', true),
        provider: "Blade::anonymousComponentPath($path, 'milled');",
        views: [{ file: 'resources/views/layouts/app.blade.php', content: view }],
        livewire: true,
        alpine: false,
    });
    assert.deepEqual(ready.filter((c) => !c.ok), []);
    assert.ok(!ready.some((c) => c.label === 'Alpine.js installiert'), 'mit Livewire wird Alpine nicht geprüft');
});

test('patchHead: steht @vite in einem @if (wie welcome.blade.php), kommt das Preset hinter das @endif', () => {
    const html = "<head>\n    @if (file_exists(public_path('build/manifest.json')))\n        @vite(['resources/css/app.css'])\n    @else\n        <style>/* … */</style>\n    @endif\n</head>\n";
    const next = patchHead(html);
    assert.match(next, /    @endif\n    \{\{-- Milled[^\n]*\n    <x-milled::preset code="default" \/>\n<\/head>/);
});

test('headViews und providerRegistered: nur echte Seitenköpfe, eigene Registrierung zählt mit', () => {
    const views = [
        { file: 'resources/views/partials/head.blade.php', content: "@vite(['resources/css/app.css'])" },
        { file: 'resources/views/welcome.blade.php', content: "<head>\n@vite('x')\n</head>" },
        { file: 'resources/views/components/passkey-verify.blade.php', content: "<div>@vite('resources/js/passkeys.js')</div>" },
    ];
    assert.deepEqual(headViews(views).map((v) => v.file), ['resources/views/partials/head.blade.php', 'resources/views/welcome.blade.php']);
    assert.equal(providerRegistered("foreach (ComponentApi::paths() as $path) { Blade::anonymousComponentPath($path, 'milled'); }"), true);
    assert.equal(providerRegistered("require base_path('node_modules/@local/milled/blade/paths.php')"), true);
    assert.equal(providerRegistered('<?php // nichts'), false);
    assert.equal(patchProvider("Blade::anonymousComponentPath($path, 'milled');", 'x'), null);
});

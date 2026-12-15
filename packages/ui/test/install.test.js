import test from 'node:test';
import assert from 'node:assert/strict';
import { checkSetup, headViews, isPresetCode, presetCodeFromViews, providerRegistered, patchCss, patchHead, patchIconPreset, patchJs, patchProvider, patchToasts } from '../bin/lib/patch.mjs';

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

test('patchProvider: register.php in boot(), Windows-Zeilenenden bleiben', () => {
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
    const next = patchProvider(php, 'node_modules/@local/milled/blade/register.php');
    assert.match(next, /    \{\r\n        \/\/ Milled: [^\r]*\r\n        require base_path\('node_modules\/@local\/milled\/blade\/register\.php'\);\r\n\r\n        \/\/\r\n/);
    assert.ok(!next.includes('use Illuminate\\Support\\Facades\\Blade;'), 'register.php braucht keinen Blade-Import');
    assert.ok(!/[^\r]\n/.test(next), 'nur \\r\\n als Zeilenende');
    assert.equal(patchProvider(next, 'node_modules/@local/milled/blade/register.php'), null);
    assert.equal(patchProvider('<?php class X {}', 'x'), null);
});

test('patchProvider: ersetzt die Schleife älterer Installer durch register.php, eigene Registrierung bleibt', () => {
    const alt = [
        '    public function boot(): void',
        '    {',
        '        // Milled: Blade-Komponenten als <x-milled::…> (alle Ordner aus paths.php)',
        "        foreach (require base_path('node_modules/@local/milled/blade/paths.php') as $path) {",
        "            Blade::anonymousComponentPath($path, 'milled');",
        '        }',
        '',
        '        //',
        '    }',
    ].join('\n');
    const next = patchProvider(alt, 'node_modules/@local/milled/blade/register.php');
    assert.match(next, /    \{\n        \/\/ Milled: Komponenten als <milled:button>[^\n]*\n        require base_path\('node_modules\/@local\/milled\/blade\/register\.php'\);\n\n        \/\/\n/);
    assert.ok(!next.includes('foreach'));
    assert.equal(patchProvider("foreach (ComponentApi::paths() as $path) { Blade::anonymousComponentPath($path, 'milled'); }", 'x'), null);
});

test('patchHead und patchToasts: nach @vite bzw. vor </body>, gleiche Einrückung, einmalig', () => {
    const head = "<head>\n    @vite(['resources/css/app.css', 'resources/js/app.js'])\n</head>\n";
    const withPreset = patchHead(head, 'm1583106');
    assert.match(withPreset, /    @vite\([^\n]*\n    \{\{-- Milled[^\n]*\n    <milled:preset code="m1583106" \/>\n<\/head>/);
    assert.equal(patchHead(withPreset), null);
    assert.equal(patchHead('<div></div>'), null);

    const layout = '<html>\n    <body>\n        {{ $slot }}\n    </body>\n</html>\n';
    const withToasts = patchToasts(layout);
    assert.match(withToasts, /        \{\{ \$slot \}\}\n        \{\{-- Milled[^\n]*\n        <milled:toast-container \/>\n    <\/body>/);
    assert.equal(patchToasts(withToasts), null);
    // Auch die lange Schreibweise gilt als vorhanden
    assert.equal(patchHead("<head>\n@vite('x')\n<x-milled::preset code=\"default\" />\n</head>"), null);
    assert.equal(patchToasts('<body>\n<x-milled::toast-container />\n</body>'), null);
});

test('checkSetup: zeigt, was fehlt, und erkennt eine fertige Einrichtung', () => {
    const empty = checkSetup({ installed: false, css: "@import 'tailwindcss';", js: '', provider: '<?php', views: [{ file: 'resources/views/layouts/app.blade.php', content: "@vite('x')\n</body>" }], livewire: false, alpine: false });
    assert.equal(empty.filter((c) => !c.ok).length, empty.length);
    assert.ok(empty.some((c) => c.label === 'Alpine.js installiert'));

    const view = "<head>\n@vite('x')\n<milled:preset code=\"default\" />\n</head>\n<body>\n<x-milled::toast-container />\n</body>";
    const ready = checkSetup({
        installed: true,
        css: patchCss("@import 'tailwindcss';", blade),
        js: patchJs('', true),
        provider: "require base_path('node_modules/@local/milled/blade/register.php');\n\\Milled\\Icons::presetUsing(fn () => 'default');",
        views: [{ file: 'resources/views/layouts/app.blade.php', content: view }],
        livewire: true,
        alpine: false,
    });
    assert.deepEqual(ready.filter((c) => !c.ok), []);
    assert.ok(!ready.some((c) => c.label === 'Alpine.js installiert'), 'mit Livewire wird Alpine nicht geprüft');

    // Eigene Registrierung: Komponenten sind da, die Kurzschreibweise <milled:…> aber nicht
    const eigene = checkSetup({ installed: true, css: '', js: '', provider: "Blade::anonymousComponentPath($path, 'milled');", views: [], livewire: true, alpine: false });
    assert.equal(eigene.find((c) => c.label === 'Blade: Komponenten registriert').ok, true);
    assert.equal(eigene.find((c) => c.label.startsWith('Blade: Kurzschreibweise')).ok, false);
});

test('patchHead: steht @vite in einem @if (wie welcome.blade.php), kommt das Preset hinter das @endif', () => {
    const html = "<head>\n    @if (file_exists(public_path('build/manifest.json')))\n        @vite(['resources/css/app.css'])\n    @else\n        <style>/* … */</style>\n    @endif\n</head>\n";
    const next = patchHead(html);
    assert.match(next, /    @endif\n    \{\{-- Milled[^\n]*\n    <milled:preset code="default" \/>\n<\/head>/);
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
    assert.equal(providerRegistered("require base_path('node_modules/@local/milled/blade/register.php');"), true);
    assert.equal(providerRegistered('<?php // nichts'), false);
    assert.equal(patchProvider("Blade::anonymousComponentPath($path, 'milled');", 'x'), null);
});

test('patchIconPreset: Preset-Code für das Icon-Set direkt nach register.php, gleiche Einrückung, einmalig', () => {
    const php = "<?php\r\nclass AppServiceProvider\r\n{\r\n    public function boot(): void\r\n    {\r\n        require base_path('node_modules/@local/milled/blade/register.php');\r\n    }\r\n}\r\n";
    const next = patchIconPreset(php, 'm1583106i1');
    assert.match(next, /register\.php'\);\r\n        \/\/ Milled: Preset-Code[^\r\n]*\r\n        \\Milled\\Icons::presetUsing\(fn \(\) => 'm1583106i1'\);\r\n    \}/);
    assert.equal(patchIconPreset(next, 'm1583106i1'), null, 'beim zweiten Mal nichts mehr');
    assert.equal(patchIconPreset('<?php // ohne register.php', 'default'), null, 'ohne register.php keine Stelle');
});

test('Preset-Codes: Anhänge für Schatten und Icons sind gültig; Code aus dem <head> wird übernommen', () => {
    assert.ok(isPresetCode('default'));
    assert.ok(isPresetCode('m15z3106b45309s2i1'));
    assert.ok(!isPresetCode('m1583106x1'));
    const views = [{ file: 'resources/views/partials/head.blade.php', content: '<milled:preset code="m1583106i2" />' }];
    assert.equal(presetCodeFromViews(views), 'm1583106i2');
    assert.equal(presetCodeFromViews([{ file: 'x', content: '<milled:preset :code="$code" />' }]), null);
});

# Milled UI – Vollständiges Inventar

> Erzeugt am 23.12.2026 aus dem Dateibaum von `milled/packages/ui` und `milled/packages/laravel` (Stand Commit `8a8a4ab`, nach Welle 7). Die erste Fassung (22.12., Commit `685aa56`) war die Grundlage für `UI-UX-AUDIT.md`; Props stehen hier mit den Namen nach der Prop-Taxonomie (ARCHITECTURE-CONTRACT 4). Alte Namen, die als Alias weiter gelten (z. B. `appearance`, `color`, `state`), stehen nur dort in der Props-Spalte, wo die Komponente sie noch deklariert.
> Pfade sind relativ zu `milled/packages/`. Tag = Dateiname ohne `.blade.php` (anonyme Komponenten, Unterordner dienen nur der Gruppierung, siehe `laravel/src/Components.php`).

## Kennzahlen

| Bereich | Anzahl |
|---|---|
| Blade-Komponenten `<milled:*>` | 209 |
| Pagination-Views (`milled::paginator`, `milled::paginator-simple`) | 2 |
| **Blade-Dateien gesamt** | **211** |
| CSS-/JS-/JSON-Dateien in `ui/src` | 170 |
| davon Bibliotheken `ui/src/lib` | 31 |
| PHP-Klassen in `laravel/src` | 24 |
| JS-Testdateien in `ui/test` | 44 |
| Icon-SVGs in `ui/icons` | 2029 |

## Teil 1: Blade-Komponenten nach Domänen-Clustern

Spalten: Tag, Blade-Datei (Zeilen), zugehörige Dateien in `ui/src` (Stil/Verhalten), deklarierte `@props`. „–“ in der Spalte ui/src heißt: keine gleichnamige Datei; die Komponente nutzt Klassen ihrer Eltern-Komponente oder eines Elements (konkrete Zuordnung im Audit).

### Cluster 1: Core-Primitives (Elemente) (21 Dateien)

| # | Tag | Blade-Datei | Zeilen | ui/src | @props |
|---|---|---|---|---|---|
| 1 | `<milled:alert-actions>` | `laravel/resources/views/elements/alert-actions.blade.php` | 20 | – | keine (nur Attribute) |
| 2 | `<milled:alert>` | `laravel/resources/views/elements/alert.blade.php` | 122 | elements/alert.css | tone, variant, title, appearance, dismissible, icon, live |
| 3 | `<milled:badge>` | `laravel/resources/views/elements/badge.blade.php` | 23 | elements/badge.css | tone, variant, size, solid, dot |
| 4 | `<milled:close-button>` | `laravel/resources/views/elements/close-button.blade.php` | 19 | – | label, size |
| 5 | `<milled:flag>` | `laravel/resources/views/elements/flag.blade.php` | 31 | elements/flag.css | country, src, alt, size, circle |
| 6 | `<milled:icon>` | `laravel/resources/views/elements/icon.blade.php` | 36 | – | name, variant, set, stroke, label |
| 7 | `<milled:link>` | `laravel/resources/views/elements/link.blade.php` | 25 | elements/link.css | href, variant, external |
| 8 | `<milled:menu-toggle>` | `laravel/resources/views/elements/menu-toggle.blade.php` | 73 | elements/menu-toggle.css | icon, variant, size, open, controls, label, labelOpen |
| 9 | `<milled:progress>` | `laravel/resources/views/elements/progress.blade.php` | 42 | elements/progress.css | value, max, tone, variant, size, indeterminate, label, name |
| 10 | `<milled:separator>` | `laravel/resources/views/elements/separator.blade.php` | 17 | elements/separator.css | label, vertical |
| 11 | `<milled:skeleton>` | `laravel/resources/views/elements/skeleton.blade.php` | 36 | elements/skeleton.css | lines, circle, width, height, label |
| 12 | `<milled:tooltip>` | `laravel/resources/views/elements/tooltip.blade.php` | 66 | elements/tooltip.css | text, shortcut, placement, describe |
| 13 | `<milled:avatar>` | `laravel/resources/views/elements/avatar/avatar.blade.php` | 48 | elements/avatar/avatar.css | src, name, size, square, status |
| 14 | `<milled:avatar-group>` | `laravel/resources/views/elements/avatar/avatar-group.blade.php` | 22 | elements/avatar/avatar.css | extra, size, label |
| 15 | `<milled:button>` | `laravel/resources/views/elements/button/button.blade.php` | 68 | elements/button/button.css | variant, size, icon, loading, hover, href, type, label |
| 16 | `<milled:button-group>` | `laravel/resources/views/elements/button/button-group.blade.php` | 13 | elements/button/button.css | label, vertical |
| 17 | `<milled:image>` | `laravel/resources/views/elements/image/image.blade.php` | 150 | elements/image/image.css | src, alt, decorative, width, height, ratio, fit, position, blend, tint, rounded, srcset, widths, pattern, sizes, sources, priority, loading, placeholder, caption |
| 18 | `<milled:kbd>` | `laravel/resources/views/elements/kbd/kbd.blade.php` | 27 | elements/kbd/kbd.css | mod, size |
| 19 | `<milled:kbd-group>` | `laravel/resources/views/elements/kbd/kbd-group.blade.php` | 25 | elements/kbd/kbd.css | keys, size, separator |
| 20 | `<milled:marquee>` | `laravel/resources/views/elements/marquee/marquee.blade.php` | 58 | elements/marquee/marquee.css | direction, duration, gap, offset, pauseOnHover, fade, control, label |
| 21 | `<milled:marquee-rows>` | `laravel/resources/views/elements/marquee/marquee-rows.blade.php` | 25 | elements/marquee/marquee.css | alternate, stagger, gap, vertical |

### Cluster 2: Formulare & Eingaben (34 Dateien)

| # | Tag | Blade-Datei | Zeilen | ui/src | @props |
|---|---|---|---|---|---|
| 1 | `<milled:field>` | `laravel/resources/views/elements/field.blade.php` | 40 | elements/field.css | label, for, description, error, required |
| 2 | `<milled:input>` | `laravel/resources/views/elements/text-field/input.blade.php` | 22 | elements/text-field/text-field.css | type, size, variant, invalid |
| 3 | `<milled:select>` | `laravel/resources/views/elements/text-field/select.blade.php` | 31 | elements/text-field/text-field.css | size, variant, placeholder, invalid |
| 4 | `<milled:textarea>` | `laravel/resources/views/elements/text-field/textarea.blade.php` | 21 | elements/text-field/text-field.css | size, variant, invalid |
| 5 | `<milled:checkbox>` | `laravel/resources/views/elements/choice/checkbox.blade.php` | 39 | elements/choice/choice.css | label, description, icon, eyebrow, image, size |
| 6 | `<milled:checkbox-all>` | `laravel/resources/views/elements/choice/checkbox-all.blade.php` | 24 | elements/choice/choice.css | label, description, hideLabel |
| 7 | `<milled:checkbox-group>` | `laravel/resources/views/elements/choice/checkbox-group.blade.php` | 40 | elements/choice/choice.css | label, description, variant, horizontal, columns, size |
| 8 | `<milled:radio>` | `laravel/resources/views/elements/choice/radio.blade.php` | 39 | elements/choice/choice.css | label, description, icon, eyebrow, image, size |
| 9 | `<milled:radio-group>` | `laravel/resources/views/elements/choice/radio-group.blade.php` | 39 | elements/choice/choice.css | label, description, variant, horizontal, columns, size |
| 10 | `<milled:switch>` | `laravel/resources/views/elements/switch.blade.php` | 27 | elements/switch.css | label, description, size |
| 11 | `<milled:slider>` | `laravel/resources/views/elements/slider.blade.php` | 37 | elements/slider.css, elements/slider.js | value, min, max, step, showValue, valueText |
| 12 | `<milled:toggle>` | `laravel/resources/views/elements/toggle/toggle.blade.php` | 99 | elements/toggle/toggle.css, elements/toggle/toggle.js | icon, onIcon, offIcon, label, onLabel, offLabel, size, variant, tone, color, tooltip, checked, disabled |
| 13 | `<milled:toggle-group>` | `laravel/resources/views/elements/toggle/toggle-group.blade.php` | 57 | elements/toggle/toggle.css, elements/toggle/toggle.js, elements/toggle/toggle-group.css | type, value, variant, size, spacing, vertical, disabled, name, label |
| 14 | `<milled:toggle-group-item>` | `laravel/resources/views/elements/toggle/toggle-group-item.blade.php` | 38 | elements/toggle/toggle.css, elements/toggle/toggle.js | value, icon, label, disabled |
| 15 | `<milled:autocomplete>` | `laravel/resources/views/components/autocomplete.blade.php` | 114 | components/autocomplete.css, components/autocomplete.js | options, value, placeholder, filter, url, param, debounce, minChars, empty, size, variant, invalid, id |
| 16 | `<milled:select-menu>` | `laravel/resources/views/components/select-menu.blade.php` | 181 | components/select-menu.css, components/select-menu.js, lib/select-menu.js | options, value, name, placeholder, searchable, searchPlaceholder, empty, size, variant, invalid, disabled, id, label |
| 17 | `<milled:otp>` | `laravel/resources/views/components/otp.blade.php` | 49 | components/otp.css, components/otp.js | length, numeric, value, label, size, invalid, id |
| 18 | `<milled:phone>` | `laravel/resources/views/components/phone.blade.php` | 89 | components/phone.css, components/phone.js, lib/phone.js | value, country, countries, countryOrder, placeholder, size, variant, disabled, readonly, invalid, id |
| 19 | `<milled:color-picker>` | `laravel/resources/views/components/color-picker.blade.php` | 123 | components/color-picker.css, components/color-picker.js | value, format, type, placeholder, size, variant, swatches, dropper, clearable, copyable, disabled, invalid, id |
| 20 | `<milled:editor>` | `laravel/resources/views/components/editor.blade.php` | 163 | components/editor.css, components/editor.js | value, format, tools, placeholder, label, id, invalid, required |
| 21 | `<milled:rich-text>` | `laravel/resources/views/components/rich-text.blade.php` | 31 | – | content, format, newTab |
| 22 | `<milled:file-upload>` | `laravel/resources/views/components/file-upload.blade.php` | 67 | components/file-upload.css, components/file-upload.js | accept, maxSize, max, multiple, title, hint, disabled, invalid |
| 23 | `<milled:date-picker>` | `laravel/resources/views/components/datetime/date-picker.blade.php` | 67 | components/datetime/date-picker.css, components/datetime/date-picker.js | value, min, max, size, variant, locale, weekStart, placeholder, invalid, id, clearable, today |
| 24 | `<milled:time-picker>` | `laravel/resources/views/components/datetime/time-picker.blade.php` | 114 | components/datetime/time-picker.css, components/datetime/time-picker.js | value, step, size, variant, min, max, mode, clearable, placeholder, invalid, id |
| 25 | `<milled:calendar>` | `laravel/resources/views/components/calendar/calendar.blade.php` | 22 | components/calendar/calendar.css, components/calendar/calendar.js, lib/calendar.js | value, min, max, locale, weekStart, standalone |
| 26 | `<milled:calendar-body>` | `laravel/resources/views/components/calendar/calendar-body.blade.php` | 50 | components/calendar/calendar.css, components/calendar/calendar.js | keine (nur Attribute) |
| 27 | `<milled:setting-picker>` | `laravel/resources/views/components/setting-picker/setting-picker.blade.php` | 113 | components/setting-picker/setting-picker.css, components/setting-picker/setting-picker.js | label, options, value, name, placement, placeholder, disabled |
| 28 | `<milled:setting-list>` | `laravel/resources/views/components/setting-picker/setting-list.blade.php` | 13 | components/setting-picker/setting-picker.css, components/setting-picker/setting-picker.js | label |
| 29 | `<milled:setting-swatch>` | `laravel/resources/views/components/setting-picker/setting-swatch.blade.php` | 31 | components/setting-picker/setting-picker.css, components/setting-picker/setting-picker.js | option |
| 30 | `<milled:contact-form>` | `laravel/resources/views/components/forms/contact-form.blade.php` | 33 | – | action, method, submit, messages, id |
| 31 | `<milled:newsletter-form>` | `laravel/resources/views/components/forms/newsletter-form.blade.php` | 42 | components/forms/newsletter-form.css | action, method, placeholder, button, hint, error, id |
| 32 | `<milled:language-switcher>` | `laravel/resources/views/components/language-switcher.blade.php` | 60 | – | languages, current, action, variant, flags, label |
| 33 | `<milled:preset>` | `laravel/resources/views/components/preset.blade.php` | 213 | components/preset.js, lib/preset.js | code, scope, fonts |
| 34 | `<milled:stepper>` | `laravel/resources/views/components/stepper.blade.php` | 27 | components/stepper.css | steps, current |

### Cluster 3: Overlays, Menues & Feedback (24 Dateien)

| # | Tag | Blade-Datei | Zeilen | ui/src | @props |
|---|---|---|---|---|---|
| 1 | `<milled:modal>` | `laravel/resources/views/components/dialog/modal.blade.php` | 107 | components/dialog/dialog.css, components/dialog/dialog.js | name, title, description, label, size, closeable, teleport |
| 2 | `<milled:modal-trigger>` | `laravel/resources/views/components/dialog/modal-trigger.blade.php` | 45 | components/dialog/dialog.css, components/dialog/dialog.js | name, controls |
| 3 | `<milled:modal-close>` | `laravel/resources/views/components/dialog/modal-close.blade.php` | 25 | components/dialog/dialog.css, components/dialog/dialog.js | name |
| 4 | `<milled:drawer>` | `laravel/resources/views/components/dialog/drawer.blade.php` | 122 | components/dialog/dialog.css, components/dialog/dialog.js | name, title, description, label, icon, side, size, width, hideTitle, floating, closeable, teleport |
| 5 | `<milled:drawer-trigger>` | `laravel/resources/views/components/dialog/drawer-trigger.blade.php` | 45 | components/dialog/dialog.css, components/dialog/dialog.js | name, controls |
| 6 | `<milled:drawer-close>` | `laravel/resources/views/components/dialog/drawer-close.blade.php` | 25 | components/dialog/dialog.css, components/dialog/dialog.js | name |
| 7 | `<milled:dropdown>` | `laravel/resources/views/components/dropdown/dropdown.blade.php` | 77 | components/dropdown/dropdown.css, components/dropdown/dropdown.js | placement |
| 8 | `<milled:context-menu>` | `laravel/resources/views/components/dropdown/context-menu.blade.php` | 60 | components/dropdown/dropdown.css, components/dropdown/dropdown.js | label |
| 9 | `<milled:menu-item>` | `laravel/resources/views/components/dropdown/menu-item.blade.php` | 25 | components/dropdown/dropdown.css, components/dropdown/dropdown.js | href, icon, type, disabled, danger, hint, shortcut |
| 10 | `<milled:menu-label>` | `laravel/resources/views/components/dropdown/menu-label.blade.php` | 10 | components/dropdown/dropdown.css, components/dropdown/dropdown.js | keine (nur Attribute) |
| 11 | `<milled:menu-separator>` | `laravel/resources/views/components/dropdown/menu-separator.blade.php` | 2 | components/dropdown/dropdown.css, components/dropdown/dropdown.js | keine (nur Attribute) |
| 12 | `<milled:popover>` | `laravel/resources/views/components/popover.blade.php` | 64 | components/popover.css, components/popover.js | placement, align |
| 13 | `<milled:command>` | `laravel/resources/views/components/command/command.blade.php` | 98 | components/command/command.css, components/command/command.js | placeholder, shortcut, name, label, teleport |
| 14 | `<milled:command-group>` | `laravel/resources/views/components/command/command-group.blade.php` | 22 | components/command/command.css, components/command/command.js | label |
| 15 | `<milled:command-item>` | `laravel/resources/views/components/command/command-item.blade.php` | 17 | components/command/command.css, components/command/command.js | href, icon, keywords, hint, shortcut |
| 16 | `<milled:command-trigger>` | `laravel/resources/views/components/command/command-trigger.blade.php` | 40 | components/command/command.css, components/command/command.js | name, controls, shortcut |
| 17 | `<milled:search>` | `laravel/resources/views/components/search/search.blade.php` | 155 | components/search/search.css, components/search/search.js, lib/search.js | items, source, action, method, param, min, limit, name, shortcut, placeholder, label, teleport |
| 18 | `<milled:search-trigger>` | `laravel/resources/views/components/search/search-trigger.blade.php` | 37 | components/search/search.css, components/search/search.js | name, controls |
| 19 | `<milled:toast-container>` | `laravel/resources/views/components/toast-container.blade.php` | 65 | – | position |
| 20 | `<milled:flash>` | `laravel/resources/views/components/flash.blade.php` | 44 | – | errors, errorsTitle, bag, messages |
| 21 | `<milled:action-bar>` | `laravel/resources/views/components/action-bar.blade.php` | 94 | components/action-bar/action-bar.css, components/action-bar/action-bar.js | table, name, open, label, placement, clearable, escapeClears |
| 22 | `<milled:action-bar-trigger>` | `laravel/resources/views/components/action-bar-trigger.blade.php` | 42 | – | name, action |
| 23 | `<milled:empty-state>` | `laravel/resources/views/components/empty-state.blade.php` | 23 | components/empty-state.css | icon, title, description, level |
| 24 | `<milled:menu-group>` | `laravel/resources/views/components/dropdown/menu-group.blade.php` | 26 | components/dropdown/dropdown.css, components/dropdown/dropdown.js | label (neu seit 22.12.) |

### Cluster 4: Navigation, Layout & Struktur (36 Dateien)

| # | Tag | Blade-Datei | Zeilen | ui/src | @props |
|---|---|---|---|---|---|
| 1 | `<milled:layout>` | `laravel/resources/views/layout/shell/layout.blade.php` | 98 | – | inset, container, collapsible, name, title |
| 2 | `<milled:main>` | `laravel/resources/views/layout/shell/main.blade.php` | 33 | – | inset, container |
| 3 | `<milled:sidebar>` | `laravel/resources/views/layout/sidebar/sidebar.blade.php` | 25 | layout/sidebar/sidebar.css | label |
| 4 | `<milled:sidebar-group>` | `laravel/resources/views/layout/sidebar/sidebar-group.blade.php` | 36 | – | label, expandable, expanded |
| 5 | `<milled:sidebar-search>` | `laravel/resources/views/layout/sidebar/sidebar-search.blade.php` | 41 | – | placeholder, target, shortcut, event |
| 6 | `<milled:sidebar-toggle>` | `laravel/resources/views/layout/sidebar/sidebar-toggle.blade.php` | 19 | – | label |
| 7 | `<milled:nav-group>` | `laravel/resources/views/layout/sidebar/nav-group.blade.php` | 60 | layout/sidebar/nav-group.css, layout/sidebar/nav-group.js | label, icon, open, badge, badgeTone |
| 8 | `<milled:nav-item>` | `laravel/resources/views/layout/sidebar/nav-item.blade.php` | 68 | – | href, icon, iconTrailing, current, active, badge, badgeTone, badgeColor, badgeVariant, badgeLabel, disabled |
| 9 | `<milled:navbar>` | `laravel/resources/views/layout/navbar.blade.php` | 47 | layout/navbar.css | label, variant, sticky, collapsible, vertical, align, tag |
| 10 | `<milled:topbar>` | `laravel/resources/views/layout/topbar.blade.php` | 43 | layout/topbar.css | label, toggle, sticky, tag |
| 11 | `<milled:site-header>` | `laravel/resources/views/layout/site-header.blade.php` | 64 | layout/site-header.css | sticky, floating, label, toggleVariant, toggleIcon, teleport |
| 12 | `<milled:announcement-bar>` | `laravel/resources/views/layout/announcement-bar.blade.php` | 105 | layout/announcement-bar.css | items, rotate, interval, variant, label |
| 13 | `<milled:header-action>` | `laravel/resources/views/layout/header-action.blade.php` | 32 | – | icon, label, href, text, count |
| 14 | `<milled:header-actions>` | `laravel/resources/views/layout/header-actions.blade.php` | 13 | layout/header-actions.css | label |
| 15 | `<milled:mobile-nav>` | `laravel/resources/views/layout/navigation/mobile-nav.blade.php` | 66 | – | label, variant, back, title, homeHref |
| 16 | `<milled:mobile-nav-group>` | `laravel/resources/views/layout/navigation/mobile-nav-group.blade.php` | 92 | – | label, icon, description, href, open |
| 17 | `<milled:mobile-nav-item>` | `laravel/resources/views/layout/navigation/mobile-nav-item.blade.php` | 38 | – | href, icon, description, badge, badgeTone, badgeVariant, current |
| 18 | `<milled:nav-feature>` | `laravel/resources/views/layout/navigation/nav-feature.blade.php` | 54 | – | items, label |
| 19 | `<milled:nav-link>` | `laravel/resources/views/layout/navigation/nav-link.blade.php` | 39 | – | href, icon, description, badge, badgeTone, badgeVariant, current |
| 20 | `<milled:nav-menu>` | `laravel/resources/views/layout/navigation/nav-menu.blade.php` | 73 | – | label, mega, icon, current, align |
| 21 | `<milled:nav-menu-column>` | `laravel/resources/views/layout/navigation/nav-menu-column.blade.php` | 20 | – | title |
| 22 | `<milled:breadcrumbs>` | `laravel/resources/views/layout/breadcrumbs.blade.php` | 26 | layout/breadcrumbs.css | items, label |
| 23 | `<milled:pagination>` | `laravel/resources/views/layout/pagination.blade.php` | 81 | layout/pagination.css | paginator, current, last, url, window, size, livewire, label |
| 24 | `milled::paginator` (View) | `laravel/resources/pagination/paginator.blade.php` | 4 | – | keine (nur Attribute) |
| 25 | `milled::paginator-simple` (View) | `laravel/resources/pagination/paginator-simple.blade.php` | 21 | – | keine (nur Attribute) |
| 26 | `<milled:footer>` | `laravel/resources/views/layout/footer.blade.php` | 47 | layout/footer.css | columns, copyright, label, level |
| 27 | `<milled:page-header>` | `laravel/resources/views/layout/page-header.blade.php` | 25 | layout/page-header.css | title, description, eyebrow, level |
| 28 | `<milled:settings-section>` | `laravel/resources/views/layout/settings-section.blade.php` | 30 | layout/settings-section.css | title, description, level |
| 29 | `<milled:card>` | `laravel/resources/views/layout/card.blade.php` | 138 | layout/card.css | title, description, level, flush, tone, frame, glow, inset, href, label, image, imageAlt, imagePosition, imageRatio, category, categoryTone, categoryVariant, date, author, tag |
| 30 | `<milled:tabs>` | `laravel/resources/views/components/tabs/tabs.blade.php` | 90 | components/tabs/tabs.css, components/tabs/tabs.js | default, variant, orientation, activation, label, id |
| 31 | `<milled:tab>` | `laravel/resources/views/components/tabs/tab.blade.php` | 27 | components/tabs/tabs.css, components/tabs/tabs.js | name, disabled |
| 32 | `<milled:tab-panel>` | `laravel/resources/views/components/tabs/tab-panel.blade.php` | 22 | components/tabs/tabs.css, components/tabs/tabs.js | name |
| 33 | `<milled:toc>` | `laravel/resources/views/components/toc/toc.blade.php` | 39 | components/toc/toc.css, components/toc/toc.js, lib/toc.js | target, selector, label, offset, scroller |
| 34 | `<milled:accordion>` | `laravel/resources/views/components/accordion/accordion.blade.php` | 39 | components/accordion/accordion.css, components/accordion/accordion.js | multiple, indicator, level, id |
| 35 | `<milled:accordion-item>` | `laravel/resources/views/components/accordion/accordion-item.blade.php` | 55 | components/accordion/accordion.css, components/accordion/accordion.js | id, title, icon, open |
| 36 | `<milled:scroll-area>` | `laravel/resources/views/components/scroll-area/scroll-area.blade.php` | 93 | components/scroll-area/scroll-area.css, components/scroll-area/scroll-area.js | orientation, variant, size, shadow, buttons, stick, scroll, name, label, focusable |

### Cluster 5: Datenanzeige: Tabellen, Charts, Kanban, Widgets, Karten, Listen (49 Dateien)

| # | Tag | Blade-Datei | Zeilen | ui/src | @props |
|---|---|---|---|---|---|
| 1 | `<milled:table>` | `laravel/resources/views/components/table/table.blade.php` | 153 | components/table/table.css, components/table/table.js, lib/table.js | searchable, columns, remember, sticky, placeholder, empty, caption, selectable, id, striped, header, stickyHeader, maxHeight, size |
| 2 | `<milled:table-cell>` | `laravel/resources/views/components/table/table-cell.blade.php` | 27 | components/table/table.css, components/table/table.js | sort, filter, header, align |
| 3 | `<milled:table-column>` | `laravel/resources/views/components/table/table-column.blade.php` | 50 | components/table/table.css, components/table/table.js | sortable, sorted, direction, index, key, label, hideable, hidden |
| 4 | `<milled:table-columns>` | `laravel/resources/views/components/table/table-columns.blade.php` | 16 | components/table/table.css, components/table/table.js | keine (nur Attribute) |
| 5 | `<milled:table-filter>` | `laravel/resources/views/components/table/table-filter.blade.php` | 42 | components/table/table.css, components/table/table.js | column, label, options, icon |
| 6 | `<milled:table-row>` | `laravel/resources/views/components/table/table-row.blade.php` | 32 | components/table/table.css, components/table/table.js | key, label |
| 7 | `<milled:table-rows>` | `laravel/resources/views/components/table/table-rows.blade.php` | 15 | components/table/table.css, components/table/table.js | keine (nur Attribute) |
| 8 | `<milled:data-table>` | `laravel/resources/views/components/table/data-table.blade.php` | 117 | components/table/table.css, components/table/table.js | columns, rows, rowKey, columnMenu, searchable, remember, sticky, placeholder, empty, caption, selectable, id, striped, header, stickyHeader, maxHeight, size |
| 9 | `<milled:chart>` | `laravel/resources/views/components/chart.blade.php` | 386 | components/chart.css, components/chart.js | type, data, labels, height, label, legend, unit, animate, tooltip, dots, stroke, stacked, horizontal, types, colors |
| 10 | `<milled:chart-round>` | `laravel/resources/views/components/chart-round.blade.php` | 170 | – | type, data, labels, height, label, legend, unit, animate, tooltip, center, caption, max, thickness, palette |
| 11 | `<milled:chart-radar>` | `laravel/resources/views/components/chart-radar.blade.php` | 146 | – | data, labels, height, label, legend, unit, animate, tooltip, dots, stroke, max, levels, fill, palette |
| 12 | `<milled:kanban>` | `laravel/resources/views/components/kanban/kanban.blade.php` | 109 | components/kanban/kanban.css, components/kanban/kanban.js | editable |
| 13 | `<milled:kanban-card>` | `laravel/resources/views/components/kanban/kanban-card.blade.php` | 40 | components/kanban/kanban.css, components/kanban/kanban.js | id, key, hint |
| 14 | `<milled:kanban-column>` | `laravel/resources/views/components/kanban/kanban-column.blade.php` | 62 | components/kanban/kanban.css, components/kanban/kanban.js | id, title, key |
| 15 | `<milled:sortable>` | `laravel/resources/views/components/kanban/sortable.blade.php` | 39 | components/kanban/kanban.css, components/kanban/kanban.js | label, id |
| 16 | `<milled:sortable-item>` | `laravel/resources/views/components/kanban/sortable-item.blade.php` | 29 | components/kanban/kanban.css, components/kanban/kanban.js | id, key |
| 17 | `<milled:widget>` | `laravel/resources/views/components/widget/widget.blade.php` | 120 | components/widget/widget.css | title, description, flush, heading, tone, glow, span, resizable, name, spans, key |
| 18 | `<milled:widget-column>` | `laravel/resources/views/components/widget/widget-column.blade.php` | 67 | components/widget/widget.css | name, span, spans, label, key |
| 19 | `<milled:widget-grid>` | `laravel/resources/views/components/widget/widget-grid.blade.php` | 69 | components/widget/widget.css | editable, name, label |
| 20 | `<milled:widget-legend-item>` | `laravel/resources/views/components/widget/widget-legend-item.blade.php` | 21 | components/widget/widget.css | series, color |
| 21 | `<milled:map>` | `laravel/resources/views/components/map/map.blade.php` | 137 | components/map/map.css, components/map/map.js, lib/map.js | center, zoom, minZoom, maxZoom, pitch, bearing, style, styles, theme, ratio, height, controls, tools, interactive, cooperative, label |
| 22 | `<milled:map-arc>` | `laravel/resources/views/components/map/map-arc.blade.php` | 24 | components/map/map.css, components/map/map.js | from, to, color, width, curve, opacity, dashed, label |
| 23 | `<milled:map-cluster-layer>` | `laravel/resources/views/components/map/map-cluster-layer.blade.php` | 25 | components/map/map.css, components/map/map.js | points, url, color, radius, label |
| 24 | `<milled:map-marker>` | `laravel/resources/views/components/map/map-marker.blade.php` | 36 | components/map/map.css, components/map/map.js | latitude, longitude, label, labelPosition, name, tooltip, color, ringColor, pulse, open, closeButton, draggable |
| 25 | `<milled:map-popup>` | `laravel/resources/views/components/map/map-popup.blade.php` | 20 | components/map/map.css, components/map/map.js | latitude, longitude, name, closeButton |
| 26 | `<milled:map-route>` | `laravel/resources/views/components/map/map-route.blade.php` | 23 | components/map/map.css, components/map/map.js | coordinates, color, width, opacity, dashed, label |
| 27 | `<milled:description-list>` | `laravel/resources/views/components/description-list.blade.php` | 27 | components/description-list.css | items, mono |
| 28 | `<milled:activity-feed>` | `laravel/resources/views/components/activity-feed/activity-feed.blade.php` | 2 | components/activity-feed/activity-feed.css | keine (nur Attribute) |
| 29 | `<milled:activity-item>` | `laravel/resources/views/components/activity-feed/activity-item.blade.php` | 19 | components/activity-feed/activity-feed.css | icon, time, datetime |
| 30 | `<milled:status-list>` | `laravel/resources/views/components/status-list/status-list.blade.php` | 2 | components/status-list/status-list.css | keine (nur Attribute) |
| 31 | `<milled:status-item>` | `laravel/resources/views/components/status-list/status-item.blade.php` | 21 | components/status-list/status-list.css | tone, status, label, meta |
| 32 | `<milled:timeline>` | `laravel/resources/views/components/timeline/timeline.blade.php` | 2 | components/timeline/timeline.css | keine (nur Attribute) |
| 33 | `<milled:timeline-item>` | `laravel/resources/views/components/timeline/timeline-item.blade.php` | 34 | components/timeline/timeline.css | title, time, status, tone, state |
| 34 | `<milled:trace>` | `laravel/resources/views/components/trace/trace.blade.php` | 17 | components/trace/trace.css | label |
| 35 | `<milled:trace-line>` | `laravel/resources/views/components/trace/trace-line.blade.php` | 62 | components/trace/trace.css | icon, title, description, status, href, open |
| 36 | `<milled:item>` | `laravel/resources/views/components/item/item.blade.php` | 43 | components/item/item.css | href |
| 37 | `<milled:item-actions>` | `laravel/resources/views/components/item/item-actions.blade.php` | 9 | components/item/item.css | keine (nur Attribute) |
| 38 | `<milled:item-group>` | `laravel/resources/views/components/item/item-group.blade.php` | 9 | components/item/item.css | keine (nur Attribute) |
| 39 | `<milled:item-heading>` | `laravel/resources/views/components/item/item-heading.blade.php` | 9 | components/item/item.css | keine (nur Attribute) |
| 40 | `<milled:item-media>` | `laravel/resources/views/components/item/item-media.blade.php` | 9 | components/item/item.css | keine (nur Attribute) |
| 41 | `<milled:item-subheading>` | `laravel/resources/views/components/item/item-subheading.blade.php` | 9 | components/item/item.css | keine (nur Attribute) |
| 42 | `<milled:carousel>` | `laravel/resources/views/components/carousel/carousel.blade.php` | 115 | components/carousel/carousel.css, components/carousel/carousel.js | arrows, arrowsPosition, disabledArrows, autoplay, autoplayInterval, indicators, disabled, fade, bleed, snap, scroll, advance, wrap, drag, name, trackClass, label |
| 43 | `<milled:carousel-controls>` | `laravel/resources/views/components/carousel/carousel-controls.blade.php` | 16 | components/carousel/carousel.css, components/carousel/carousel.js | name, hideDisabled |
| 44 | `<milled:carousel-slide>` | `laravel/resources/views/components/carousel/carousel-slide.blade.php` | 11 | components/carousel/carousel.css, components/carousel/carousel.js | keine (nur Attribute) |
| 45 | `<milled:code-block>` | `laravel/resources/views/components/code-block.blade.php` | 145 | components/code-block.css, components/code-block.js | code, language, title, icon, copyable, lineNumbers, startLine, wrap, wrapToggle, highlight, diff, maxHeight, size, variant |
| 46 | `<milled:login-card>` | `laravel/resources/views/components/cards/login-card.blade.php` | 55 | components/cards/login-card.css | action, method, title, heading, description, submit, messages, fieldErrors, email, remember, id |
| 47 | `<milled:progress-card>` | `laravel/resources/views/components/cards/progress-card.blade.php` | 21 | – | title, value, max, hint, tone, variant |
| 48 | `<milled:stat-card>` | `laravel/resources/views/components/cards/stat-card.blade.php` | 30 | components/cards/stat-card.css | label, value, trend, hint |
| 49 | `<milled:team-card>` | `laravel/resources/views/components/cards/team-card.blade.php` | 23 | components/cards/team-card.css | name, role, avatar, heading |

### Cluster 6: KI-Bausteine (25 Dateien)

| # | Tag | Blade-Datei | Zeilen | ui/src | @props |
|---|---|---|---|---|---|
| 1 | `<milled:agent-progress>` | `laravel/resources/views/components/ai/agent-progress.blade.php` | 84 | components/ai/ai.css, components/ai/ai.js | title, status, done, total, summary, elapsed, current, statusLabel, variant, size, loader, open, collapseOnComplete |
| 2 | `<milled:agent-progress-task>` | `laravel/resources/views/components/ai/agent-progress-task.blade.php` | 63 | components/ai/ai.css, components/ai/ai.js | title, activeLabel, loader, description, status, elapsed, meta |
| 3 | `<milled:approval-card>` | `laravel/resources/views/components/ai/approval-card.blade.php` | 107 | components/ai/ai.css, components/ai/ai.js | questions, dismissible, continueLabel, skipLabel, label, level |
| 4 | `<milled:chain-of-thought>` | `laravel/resources/views/components/ai/chain-of-thought.blade.php` | 18 | components/ai/ai.css, components/ai/ai.js | label |
| 5 | `<milled:chain-of-thought-step>` | `laravel/resources/views/components/ai/chain-of-thought-step.blade.php` | 55 | components/ai/ai.css, components/ai/ai.js | title, description, status, loader, icon |
| 6 | `<milled:chat-attachment>` | `laravel/resources/views/components/ai/chat-attachment.blade.php` | 90 | components/ai/ai.css, components/ai/ai.js | name, bytes, size, type, status, progress, error, src, href, removable, surface, key |
| 7 | `<milled:chat-attachment-group>` | `laravel/resources/views/components/ai/chat-attachment-group.blade.php` | 33 | components/ai/ai.css, components/ai/ai.js | stack, count, label |
| 8 | `<milled:chat-conversation>` | `laravel/resources/views/components/ai/chat-conversation.blade.php` | 40 | components/ai/ai.css, components/ai/ai.js | label, busy, threshold, initial, resize |
| 9 | `<milled:chat-list-item>` | `laravel/resources/views/components/ai/chat-list-item.blade.php` | 25 | components/ai/ai.css, components/ai/ai.js | title, preview, meta, icon, href, current |
| 10 | `<milled:chat-list-view>` | `laravel/resources/views/components/ai/chat-list-view.blade.php` | 17 | components/ai/ai.css, components/ai/ai.js | label, compact |
| 11 | `<milled:chat-loader>` | `laravel/resources/views/components/ai/chat-loader.blade.php` | 26 | components/ai/ai.css, components/ai/ai.js | lines, avatar, label, live |
| 12 | `<milled:chat-message>` | `laravel/resources/views/components/ai/chat-message.blade.php` | 63 | components/ai/ai.css, components/ai/ai.js | role, variant, avatar, name, time, label, showAvatar, key |
| 13 | `<milled:chat-message-actions>` | `laravel/resources/views/components/ai/chat-message-actions.blade.php` | 75 | components/ai/ai.css, components/ai/ai.js | actions, vote, label |
| 14 | `<milled:chat-source>` | `laravel/resources/views/components/ai/chat-source.blade.php` | 39 | components/ai/ai.css, components/ai/ai.js | title, href, description, icon, image |
| 15 | `<milled:chat-sources>` | `laravel/resources/views/components/ai/chat-sources.blade.php` | 35 | components/ai/ai.css, components/ai/ai.js | items, max, label |
| 16 | `<milled:chat-tool>` | `laravel/resources/views/components/ai/chat-tool.blade.php` | 97 | components/ai/ai.css, components/ai/ai.js | name, status, state, description, input, output, error, open, triggerPrefix, argsText, callId, approveLabel, rejectLabel |
| 17 | `<milled:chat-tool-group>` | `laravel/resources/views/components/ai/chat-tool-group.blade.php` | 31 | components/ai/ai.css, components/ai/ai.js | count, title, open |
| 18 | `<milled:loader>` | `laravel/resources/views/components/ai/loader.blade.php` | 56 | components/ai/ai.css, components/ai/ai.js | variant, size, tone, color, label, live |
| 19 | `<milled:markdown>` | `laravel/resources/views/components/ai/markdown.blade.php` | 33 | components/ai/ai.css, components/ai/ai.js, lib/markdown.js | text, streaming, newTab, images |
| 20 | `<milled:model-selector>` | `laravel/resources/views/components/ai/model-selector.blade.php` | 105 | components/ai/ai.css, components/ai/ai.js | models, value, effort, name, effortModel, search, placement, align, label |
| 21 | `<milled:prompt-input>` | `laravel/resources/views/components/ai/prompt-input.blade.php` | 175 | components/ai/ai.css, components/ai/ai.js | name, value, placeholder, label, status, error, size, variant, layout, rows, maxRows, submitOnEnter, attach, accept, maxFiles, maxSize, queue, voice, voiceLang, disabled |
| 22 | `<milled:prompt-suggestion>` | `laravel/resources/views/components/ai/prompt-suggestion.blade.php` | 34 | components/ai/ai.css, components/ai/ai.js | title, description, variant, for, level |
| 23 | `<milled:prompt-suggestion-item>` | `laravel/resources/views/components/ai/prompt-suggestion-item.blade.php` | 17 | components/ai/ai.css, components/ai/ai.js | title, description, text |
| 24 | `<milled:reasoning>` | `laravel/resources/views/components/ai/reasoning.blade.php` | 55 | components/ai/ai.css, components/ai/ai.js | status, duration, open, label, autoExpand, collapseDelay, loader |
| 25 | `<milled:text-shimmer>` | `laravel/resources/views/components/ai/text-shimmer.blade.php` | 15 | components/ai/ai.css, components/ai/ai.js | keine (nur Attribute) |

### Cluster 7: Marketing-Seitenbausteine & SEO (22 Dateien)

| # | Tag | Blade-Datei | Zeilen | ui/src | @props |
|---|---|---|---|---|---|
| 1 | `<milled:bento-grid>` | `laravel/resources/views/layout/sections/bento-grid.blade.php` | 51 | layout/sections/bento-grid.css | columns, row, label, overline, title, description, level |
| 2 | `<milled:bento-item>` | `laravel/resources/views/layout/sections/bento-item.blade.php` | 62 | – | cols, rows, title, description, icon, level, href, tone, variant |
| 3 | `<milled:comparison-table>` | `laravel/resources/views/layout/sections/comparison-table.blade.php` | 87 | layout/sections/comparison-table.css | plans, rows, featured, label, overline, title, description, level |
| 4 | `<milled:cta-banner>` | `laravel/resources/views/layout/sections/cta-banner.blade.php` | 29 | layout/sections/cta-banner.css | title, description, tone, level |
| 5 | `<milled:faq>` | `laravel/resources/views/layout/sections/faq.blade.php` | 55 | – | items, multiple, overline, title, description, level, questionLevel |
| 6 | `<milled:feature-grid>` | `laravel/resources/views/layout/sections/feature-grid.blade.php` | 42 | layout/sections/feature-grid.css | columns, list, tone, overline, title, description, level |
| 7 | `<milled:feature>` | `laravel/resources/views/layout/sections/feature.blade.php` | 25 | – | icon, title, tone, level |
| 8 | `<milled:hero>` | `laravel/resources/views/layout/sections/hero.blade.php` | 36 | layout/sections/hero.css | eyebrow, eyebrowTone, eyebrowVariant, title, description, align, level |
| 9 | `<milled:logo-bar>` | `laravel/resources/views/layout/sections/logo-bar.blade.php` | 41 | layout/sections/logo-bar.css | title, level, items |
| 10 | `<milled:masonry-grid>` | `laravel/resources/views/layout/sections/masonry-grid.blade.php` | 29 | layout/sections/masonry-grid.css | columns, min, gap |
| 11 | `<milled:pricing-plan>` | `laravel/resources/views/layout/sections/pricing-plan.blade.php` | 57 | – | name, price, yearlyPrice, currency, currencyPosition, period, description, features, featured, tone, badge, level |
| 12 | `<milled:pricing>` | `laravel/resources/views/layout/sections/pricing.blade.php` | 49 | layout/sections/pricing.css | toggle, discount, overline, title, description, level |
| 13 | `<milled:stats-bar>` | `laravel/resources/views/layout/sections/stats-bar.blade.php` | 43 | layout/sections/stats-bar.css | items, overline, title, description, level |
| 14 | `<milled:testimonial>` | `laravel/resources/views/layout/sections/testimonial.blade.php` | 25 | layout/sections/testimonial.css | name, role, avatar |
| 15 | `<milled:seo>` | `laravel/resources/views/components/seo/seo.blade.php` | 58 | – | title, description, image, imageAlt, imageWidth, imageHeight, type, url, canonical, noindex, nofollow, robots, author, siteName, suffix, separator, keywords, themeColor, themeColorDark, locale, alternateLocales, published, modified, section, tags, twitterCard, twitterSite, twitterCreator |
| 16 | `<milled:seo-alternates>` | `laravel/resources/views/components/seo/seo-alternates.blade.php` | 18 | – | languages, default, self |
| 17 | `<milled:seo-icons>` | `laravel/resources/views/components/seo/seo-icons.blade.php` | 31 | – | ico, svg, appleTouchIcon, manifest |
| 18 | `<milled:seo-meta>` | `laravel/resources/views/components/seo/seo-meta.blade.php` | 48 | – | description, author, robots, noindex, nofollow, canonical, keywords, themeColor, themeColorDark |
| 19 | `<milled:seo-open-graph>` | `laravel/resources/views/components/seo/seo-open-graph.blade.php` | 74 | – | title, description, image, imageAlt, imageWidth, imageHeight, type, url, siteName, locale, alternateLocales, published, modified, section, tags |
| 20 | `<milled:seo-schema>` | `laravel/resources/views/components/seo/seo-schema.blade.php` | 48 | – | type, items, name, url, logo, sameAs, description, searchUrl, headline, image, published, modified, author, authorUrl, publisher, articleType, schema |
| 21 | `<milled:seo-title>` | `laravel/resources/views/components/seo/seo-title.blade.php` | 14 | – | title, suffix, separator |
| 22 | `<milled:seo-twitter>` | `laravel/resources/views/components/seo/seo-twitter.blade.php` | 41 | – | card, site, creator, title, description, image, imageAlt, openGraph |

## Teil 2: `@milled/ui` – alle Quelldateien (`ui/src`)

| Datei | Zeilen | Art |
|---|---|---|
| `ui/src/base.css` | 175 | Kern (Tokens/Basis/Einstieg) |
| `ui/src/components/accordion/accordion.css` | 119 | Stil |
| `ui/src/components/accordion/accordion.js` | 40 | Alpine-Komponente / Verhalten |
| `ui/src/components/action-bar/action-bar.css` | 112 | Stil |
| `ui/src/components/action-bar/action-bar.js` | 120 | Alpine-Komponente / Verhalten |
| `ui/src/components/activity-feed/activity-feed.css` | 55 | Stil |
| `ui/src/components/ai/ai.css` | 2055 | Stil |
| `ui/src/components/ai/ai.js` | 1223 | Alpine-Komponente / Verhalten |
| `ui/src/components/autocomplete.css` | 73 | Stil |
| `ui/src/components/autocomplete.js` | 230 | Alpine-Komponente / Verhalten |
| `ui/src/components/calendar/calendar.css` | 119 | Stil |
| `ui/src/components/calendar/calendar.js` | 125 | Alpine-Komponente / Verhalten |
| `ui/src/components/cards/login-card.css` | 65 | Stil |
| `ui/src/components/cards/stat-card.css` | 87 | Stil |
| `ui/src/components/cards/team-card.css` | 34 | Stil |
| `ui/src/components/carousel/carousel.css` | 173 | Stil |
| `ui/src/components/carousel/carousel.js` | 287 | Alpine-Komponente / Verhalten |
| `ui/src/components/chart.css` | 440 | Stil |
| `ui/src/components/chart.js` | 237 | Alpine-Komponente / Verhalten |
| `ui/src/components/code-block.css` | 228 | Stil |
| `ui/src/components/code-block.js` | 70 | Alpine-Komponente / Verhalten |
| `ui/src/components/color-picker.css` | 282 | Stil |
| `ui/src/components/color-picker.js` | 201 | Alpine-Komponente / Verhalten |
| `ui/src/components/command/command.css` | 85 | Stil |
| `ui/src/components/command/command.js` | 155 | Alpine-Komponente / Verhalten |
| `ui/src/components/datetime/date-picker.css` | 60 | Stil |
| `ui/src/components/datetime/date-picker.js` | 59 | Alpine-Komponente / Verhalten |
| `ui/src/components/datetime/time-picker.css` | 100 | Stil |
| `ui/src/components/datetime/time-picker.js` | 106 | Alpine-Komponente / Verhalten |
| `ui/src/components/description-list.css` | 75 | Stil |
| `ui/src/components/dialog/dialog.css` | 292 | Stil |
| `ui/src/components/dialog/dialog.js` | 80 | Alpine-Komponente / Verhalten |
| `ui/src/components/dropdown/dropdown.css` | 205 | Stil |
| `ui/src/components/dropdown/dropdown.js` | 111 | Alpine-Komponente / Verhalten |
| `ui/src/components/editor.css` | 160 | Stil |
| `ui/src/components/editor.js` | 219 | Alpine-Komponente / Verhalten |
| `ui/src/components/empty-state.css` | 54 | Stil |
| `ui/src/components/file-upload.css` | 105 | Stil |
| `ui/src/components/file-upload.js` | 82 | Alpine-Komponente / Verhalten |
| `ui/src/components/flash.css` | 14 | Stil |
| `ui/src/components/forms/newsletter-form.css` | 48 | Stil |
| `ui/src/components/item/item.css` | 160 | Stil |
| `ui/src/components/kanban/kanban.css` | 372 | Stil |
| `ui/src/components/kanban/kanban.js` | 561 | Alpine-Komponente / Verhalten |
| `ui/src/components/map/map.css` | 284 | Stil |
| `ui/src/components/map/map.js` | 413 | Alpine-Komponente / Verhalten |
| `ui/src/components/otp.css` | 58 | Stil |
| `ui/src/components/otp.js` | 83 | Alpine-Komponente / Verhalten |
| `ui/src/components/panel.css` | 59 | Stil |
| `ui/src/components/phone.css` | 152 | Stil |
| `ui/src/components/phone.js` | 111 | Alpine-Komponente / Verhalten |
| `ui/src/components/popover.css` | 20 | Stil |
| `ui/src/components/popover.js` | 56 | Alpine-Komponente / Verhalten |
| `ui/src/components/preset.js` | 324 | Alpine-Komponente / Verhalten |
| `ui/src/components/scroll-area/scroll-area.css` | 231 | Stil |
| `ui/src/components/scroll-area/scroll-area.js` | 196 | Alpine-Komponente / Verhalten |
| `ui/src/components/search/search.css` | 178 | Stil |
| `ui/src/components/search/search.js` | 222 | Alpine-Komponente / Verhalten |
| `ui/src/components/select-menu.css` | 164 | Stil |
| `ui/src/components/select-menu.js` | 172 | Alpine-Komponente / Verhalten |
| `ui/src/components/setting-picker/setting-picker.css` | 139 | Stil |
| `ui/src/components/setting-picker/setting-picker.js` | 93 | Alpine-Komponente / Verhalten |
| `ui/src/components/status-list/status-list.css` | 45 | Stil |
| `ui/src/components/stepper.css` | 87 | Stil |
| `ui/src/components/table/table.css` | 363 | Stil |
| `ui/src/components/table/table.js` | 289 | Alpine-Komponente / Verhalten |
| `ui/src/components/tabs/tabs.css` | 130 | Stil |
| `ui/src/components/tabs/tabs.js` | 43 | Alpine-Komponente / Verhalten |
| `ui/src/components/timeline/timeline.css` | 98 | Stil |
| `ui/src/components/toast.css` | 50 | Stil |
| `ui/src/components/toast.js` | 69 | Alpine-Komponente / Verhalten |
| `ui/src/components/toc/toc.css` | 67 | Stil |
| `ui/src/components/toc/toc.js` | 137 | Alpine-Komponente / Verhalten |
| `ui/src/components/trace/trace.css` | 104 | Stil |
| `ui/src/components/widget/widget-grid.js` | 351 | Alpine-Komponente / Verhalten |
| `ui/src/components/widget/widget.css` | 334 | Stil |
| `ui/src/elements/alert.css` | 201 | Stil |
| `ui/src/elements/avatar/avatar.css` | 124 | Stil |
| `ui/src/elements/badge.css` | 127 | Stil |
| `ui/src/elements/button/button.css` | 341 | Stil |
| `ui/src/elements/choice/check-all.js` | 60 | Alpine-Komponente / Verhalten |
| `ui/src/elements/choice/choice.css` | 462 | Stil |
| `ui/src/elements/field.css` | 34 | Stil |
| `ui/src/elements/flag.css` | 51 | Stil |
| `ui/src/elements/flags.css` | 50 | Stil |
| `ui/src/elements/image/image.css` | 71 | Stil |
| `ui/src/elements/kbd/kbd.css` | 76 | Stil |
| `ui/src/elements/link.css` | 38 | Stil |
| `ui/src/elements/marquee/marquee.css` | 115 | Stil |
| `ui/src/elements/marquee/marquee.js` | 34 | Alpine-Komponente / Verhalten |
| `ui/src/elements/menu-toggle.css` | 71 | Stil |
| `ui/src/elements/progress.css` | 73 | Stil |
| `ui/src/elements/separator.css` | 48 | Stil |
| `ui/src/elements/skeleton.css` | 40 | Stil |
| `ui/src/elements/slider.css` | 90 | Stil |
| `ui/src/elements/slider.js` | 61 | Alpine-Komponente / Verhalten |
| `ui/src/elements/switch.css` | 78 | Stil |
| `ui/src/elements/text-field/text-field.css` | 225 | Stil |
| `ui/src/elements/toggle/toggle-group.css` | 25 | Stil |
| `ui/src/elements/toggle/toggle.css` | 131 | Stil |
| `ui/src/elements/toggle/toggle.js` | 105 | Alpine-Komponente / Verhalten |
| `ui/src/elements/tooltip.css` | 99 | Stil |
| `ui/src/elements/tooltip.js` | 50 | Alpine-Komponente / Verhalten |
| `ui/src/index.css` | 108 | Kern (Tokens/Basis/Einstieg) |
| `ui/src/index.js` | 156 | Kern (Tokens/Basis/Einstieg) |
| `ui/src/layout/announcement-bar.css` | 145 | Stil |
| `ui/src/layout/breadcrumbs.css` | 50 | Stil |
| `ui/src/layout/card.css` | 401 | Stil |
| `ui/src/layout/footer.css` | 86 | Stil |
| `ui/src/layout/glow-card.css` | 54 | Stil |
| `ui/src/layout/header-actions.css` | 51 | Stil |
| `ui/src/layout/navbar.css` | 92 | Stil |
| `ui/src/layout/navigation/navigation.css` | 851 | Stil |
| `ui/src/layout/navigation/navigation.js` | 160 | Alpine-Komponente / Verhalten |
| `ui/src/layout/page-header.css` | 44 | Stil |
| `ui/src/layout/pagination.css` | 100 | Stil |
| `ui/src/layout/sections/bento-grid.css` | 176 | Stil |
| `ui/src/layout/sections/comparison-table.css` | 78 | Stil |
| `ui/src/layout/sections/cta-banner.css` | 53 | Stil |
| `ui/src/layout/sections/feature-grid.css` | 90 | Stil |
| `ui/src/layout/sections/hero.css` | 80 | Stil |
| `ui/src/layout/sections/logo-bar.css` | 46 | Stil |
| `ui/src/layout/sections/masonry-grid.css` | 20 | Stil |
| `ui/src/layout/sections/pricing.css` | 129 | Stil |
| `ui/src/layout/sections/section.css` | 82 | Stil |
| `ui/src/layout/sections/stats-bar.css` | 42 | Stil |
| `ui/src/layout/sections/testimonial.css` | 48 | Stil |
| `ui/src/layout/settings-section.css` | 51 | Stil |
| `ui/src/layout/shell/shell.css` | 356 | Stil |
| `ui/src/layout/shell/shell.js` | 115 | Alpine-Komponente / Verhalten |
| `ui/src/layout/sidebar/nav-group.css` | 68 | Stil |
| `ui/src/layout/sidebar/nav-group.js` | 47 | Alpine-Komponente / Verhalten |
| `ui/src/layout/sidebar/sidebar.css` | 219 | Stil |
| `ui/src/layout/site-header.css` | 227 | Stil |
| `ui/src/layout/site-header.js` | 98 | Alpine-Komponente / Verhalten |
| `ui/src/layout/topbar.css` | 105 | Stil |
| `ui/src/lib/attachment.js` | 54 | Bibliothek (JS, ohne Alpine) |
| `ui/src/lib/calendar.js` | 182 | Bibliothek (JS, ohne Alpine) |
| `ui/src/lib/carousel.js` | 50 | Bibliothek (JS, ohne Alpine) |
| `ui/src/lib/chart.js` | 60 | Bibliothek (JS, ohne Alpine) |
| `ui/src/lib/color.js` | 170 | Bibliothek (JS, ohne Alpine) |
| `ui/src/lib/dismiss.js` | 56 | Bibliothek (JS, ohne Alpine) |
| `ui/src/lib/feedback.js` | 162 | Bibliothek (JS, ohne Alpine) |
| `ui/src/lib/focus.js` | 181 | Bibliothek (JS, ohne Alpine) |
| `ui/src/lib/forms.js` | 204 | Bibliothek (JS, ohne Alpine) |
| `ui/src/lib/i18n.js` | 108 | Bibliothek (JS, ohne Alpine) |
| `ui/src/lib/livewire.js` | 47 | Bibliothek (JS, ohne Alpine) |
| `ui/src/lib/map.js` | 132 | Bibliothek (JS, ohne Alpine) |
| `ui/src/lib/markdown.js` | 331 | Bibliothek (JS, ohne Alpine) |
| `ui/src/lib/marquee.js` | 33 | Bibliothek (JS, ohne Alpine) |
| `ui/src/lib/menu.js` | 147 | Bibliothek (JS, ohne Alpine) |
| `ui/src/lib/nav.js` | 66 | Bibliothek (JS, ohne Alpine) |
| `ui/src/lib/overlay.js` | 354 | Bibliothek (JS, ohne Alpine) |
| `ui/src/lib/phone.js` | 114 | Bibliothek (JS, ohne Alpine) |
| `ui/src/lib/preset.js` | 400 | Bibliothek (JS, ohne Alpine) |
| `ui/src/lib/publish.js` | 57 | Bibliothek (JS, ohne Alpine) |
| `ui/src/lib/scroll-lock.js` | 53 | Bibliothek (JS, ohne Alpine) |
| `ui/src/lib/search.js` | 79 | Bibliothek (JS, ohne Alpine) |
| `ui/src/lib/select-menu.js` | 121 | Bibliothek (JS, ohne Alpine) |
| `ui/src/lib/sort.js` | 38 | Bibliothek (JS, ohne Alpine) |
| `ui/src/lib/storage.js` | 34 | Bibliothek (JS, ohne Alpine) |
| `ui/src/lib/table.js` | 152 | Bibliothek (JS, ohne Alpine) |
| `ui/src/lib/toc.js` | 82 | Bibliothek (JS, ohne Alpine) |
| `ui/src/lib/tooltip.js` | 41 | Bibliothek (JS, ohne Alpine) |
| `ui/src/lib/undo.js` | 40 | Bibliothek (JS, ohne Alpine) |
| `ui/src/lib/voice.js` | 69 | Bibliothek (JS, ohne Alpine) |
| `ui/src/lib/widget-grid.js` | 80 | Bibliothek (JS, ohne Alpine) |
| `ui/src/presets.json` | 813 | Preset-Daten |
| `ui/src/theme.css` | 463 | Kern (Tokens/Basis/Einstieg) |
| `ui/src/utilities.css` | 20 | Kern (Tokens/Basis/Einstieg) |

### Weitere Dateien in `ui/`

- `ui/package.json`
- `ui/package-lock.json`
- `ui/test/ai.test.js`
- `ui/test/basic-fields.test.js`
- `ui/test/calendar.test.js`
- `ui/test/carousel.test.js`
- `ui/test/chart.test.js`
- `ui/test/color.test.js`
- `ui/test/composite-fields.test.js`
- `ui/test/contrast.test.js`
- `ui/test/dialog.test.js`
- `ui/test/dismiss.test.js`
- `ui/test/elements.test.js`
- `ui/test/feedback.test.js`
- `ui/test/focus.test.js`
- `ui/test/forms.test.js`
- `ui/test/hidden-fields.test.js`
- `ui/test/i18n.test.js`
- `ui/test/image.test.js`
- `ui/test/lint-tokens.test.js`
- `ui/test/livewire.test.js`
- `ui/test/map.test.js`
- `ui/test/markdown.test.js`
- `ui/test/marquee.test.js`
- `ui/test/menu.test.js`
- `ui/test/mobile-nav-css.test.js`
- `ui/test/morphed.test.js`
- `ui/test/nav.test.js`
- `ui/test/overlay.test.js`
- `ui/test/phone.test.js`
- `ui/test/preset.test.js`
- `ui/test/publish.test.js`
- `ui/test/scroll-area.test.js`
- `ui/test/scroll-lock.test.js`
- `ui/test/search.test.js`
- `ui/test/select-menu.test.js`
- `ui/test/setting-picker.test.js`
- `ui/test/shell.test.js`
- `ui/test/sort.test.js`
- `ui/test/storage.test.js`
- `ui/test/table.test.js`
- `ui/test/toc.test.js`
- `ui/test/tooltip.test.js`
- `ui/test/undo.test.js`
- `ui/test/voice.test.js`
- `ui/test/widget-grid.test.js`
- `ui/tools/build-flags.mjs`
- `ui/tools/build-icons.mjs`
- `ui/tools/lint-baseline.json` (Ausgangslage des Token-Lints)
- `ui/tools/lint-tokens.mjs`
- `ui/playground/dist/playground.css`
- `ui/playground/index.html`
- `ui/playground/playground.css`
- `ui/playground/serve.mjs`
- `ui/icons/map.json` (Zuordnung Heroicons zu Tabler/Lucide)

### Icon-Assets (SVG, je Ordner gezählt; einzelne Icons sind Assets, keine Komponenten)

| Ordner | SVG-Dateien |
|---|---|
| `ui/icons/heroicons/micro` | 316 |
| `ui/icons/heroicons/mini` | 324 |
| `ui/icons/heroicons/outline` | 324 |
| `ui/icons/heroicons/solid` | 324 |
| `ui/icons/lucide/outline` | 276 |
| `ui/icons/milled/outline` | 30 |
| `ui/icons/tabler/filled` | 152 |
| `ui/icons/tabler/outline` | 283 |

## Teil 3: `milled/laravel` – PHP, Sprachen, Paketdateien

| Datei | Zeilen | Aufgabe |
|---|---|---|
| `laravel/src/Autocomplete/ClosureSource.php` | 18 | Autocomplete-Quelle aus Closure |
| `laravel/src/Autocomplete/ListSource.php` | 53 | Autocomplete-Quelle aus Liste |
| `laravel/src/Autocomplete/QuerySource.php` | 73 | Autocomplete-Quelle aus Eloquent-Query |
| `laravel/src/Autocomplete/Source.php` | 94 | Basis Autocomplete-Quelle |
| `laravel/src/ChartPalette.php` | 67 | Diagramm-Farbpalette aus Preset |
| `laravel/src/Components.php` | 38 | Liste der anonymen Komponentenpfade (elements, components, layout + Unterordner) |
| `laravel/src/Concerns/ControlsOverlays.php` | 41 | Livewire-Trait openOverlay/closeOverlay (Ereignisse milled-open/milled-close) |
| `laravel/src/Console/InstallCommand.php` | 210 | php artisan milled:install |
| `laravel/src/Console/WarmCommand.php` | 91 | php artisan milled:warm (Views vorkompilieren) |
| `laravel/src/FieldMarkup.php` | 116 | Gemeinsame Feld-Attribute: id, aria-describedby, aria-invalid, required aus <milled:field> (@aware) für alle Eingabekomponenten (ARCHITECTURE-CONTRACT 5) |
| `laravel/src/Highlighter.php` | 159 | Syntax-Hervorhebung für code-block |
| `laravel/src/Html.php` | 127 | HTML-Sanitizer für rich-text/editor |
| `laravel/src/Http/Middleware/SetLocale.php` | 32 | Middleware: Sprache aus Cookie |
| `laravel/src/Icons.php` | 233 | Icon-Auflösung (Sets heroicons/tabler/lucide/milled, Präfixe, Preset) |
| `laravel/src/Install/Patcher.php` | 316 | Installer: Dateien des Host-Projekts anpassen |
| `laravel/src/Locale.php` | 71 | Erlaubte Sprachen, Cookie |
| `laravel/src/Markdown.php` | 233 | Markdown zu sicherem HTML (CommonMark/GFM) für <milled:markdown> |
| `laravel/src/Milled.php` | 211 | Milled::id() (stabile Instanz-IDs, Vertrag 5), Toast/Alert-API mit tone (Session oder Livewire-dispatch milled-toast, variant als Alias), usePagination() |
| `laravel/src/MilledServiceProvider.php` | 104 | Boot: Router-Makros milledAutocomplete/milledLocale, Blade-Vorverarbeiter <milled:*> zu <x-milled::*>, anonyme Komponentenpfade, Übersetzungen, Pagination-Views |
| `laravel/src/Props.php` | 124 | Prop-Taxonomie: Props::bool(), size(), tone(), toneOr() (Alias für alte Farb-Props), status() mit Alias-Tabelle, deprecated() (Hinweis im Debug-Log) (ARCHITECTURE-CONTRACT 4) |
| `laravel/src/Schema.php` | 257 | JSON-LD-Bausteine für <milled:seo-schema> |
| `laravel/src/Seo.php` | 306 | SEO-Zustand für <milled:seo*> |
| `laravel/src/Table/Column.php` | 307 | Spaltendefinition für data-table |
| `laravel/src/Ui.php` | 75 | Findet @milled/ui (config milled.ui_path, Monorepo, node_modules, Abbild laravel/ui) |

- `laravel/composer.json`
- `laravel/lang/de/milled.php`, `laravel/lang/en/milled.php` (Texte der Komponenten)
- `laravel/ui/` – Release-Abbild von `@milled/ui` (erzeugt von `milled/tools/sync-ui-image.mjs`). Stand 23.12.: veraltet, Abgleich beim nächsten Release (Audit A-18; `ui/test/image.test.js` steht bis dahin als todo).

## Teil 4: Host-Projekt (`milled-nodepackage`) – relevante Einbindung

- `composer.json`: Path-Repository `milled/packages/laravel` (symlink).
- `resources/css/app.css`: `@import 'tailwindcss'`, `@import '@milled/ui/css'`, `@source` auf die eigenen Views, die Paket-Views, `ui/src` und die Laravel-Pagination-Views. Die Dark-Variante kommt aus `@milled/ui` (`theme.css`); der Host definiert keine eigene. Das `@source` auf die Paket-Views ist seit A-12 nicht mehr nötig (Paket-Blades ohne Tailwind-Utilities), schadet aber nicht.
- `resources/views/docs/`: 234 Dateien (Seiten, Partials, Vorschau-Karten) für `/dashboard/docs`.
- `tests/Feature/`: Pest-Tests für Blade-Ausgabe, Theme (`MilledThemeTest`), Doku-Gleichstand und Übersetzungen (`DocsTranslationTest`).

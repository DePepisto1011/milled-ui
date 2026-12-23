/**
 * Milled – Einstiegspunkt für JavaScript
 *
 * Was: Ein Alpine.js-Plugin. Es registriert alle Komponenten, die Verhalten brauchen
 *      (Dropdown, Modal, Datepicker, Toast …).
 * Warum: Ein Plugin lässt sich mit einer Zeile einbinden:
 *        Alpine.plugin(milled);
 *
 * @param {import('alpinejs').Alpine} Alpine Die Alpine-Instanz des Projekts.
 */
// elements/ – Grundbausteine
import { slider } from './elements/slider.js';
import { toggle, toggleGroup } from './elements/toggle/toggle.js';
import { checkAll } from './elements/choice/check-all.js';
import { marquee } from './elements/marquee/marquee.js';
import { tooltip } from './elements/tooltip.js';
// components/ – zusammengesetzte Teile
import { onDismiss } from './lib/dismiss.js';
import { dropdown, contextMenu } from './components/dropdown/dropdown.js';
import { command } from './components/command/command.js';
import { search } from './components/search/search.js';
import { overlay } from './components/dialog/dialog.js';
import { overlayTrigger } from './lib/overlay.js';
import { popover } from './components/popover.js';
import { tabs } from './components/tabs/tabs.js';
import { toc } from './components/toc/toc.js';
import { accordion } from './components/accordion/accordion.js';
import { carousel, carouselControls } from './components/carousel/carousel.js';
import { scrollArea, scrollFade } from './components/scroll-area/scroll-area.js';
import { actionBar } from './components/action-bar/action-bar.js';
import { map } from './components/map/map.js';
import { table } from './components/table/table.js';
import { toastStore } from './components/toast.js';
import { kanban } from './components/kanban/kanban.js';
import { widgetGrid, widget } from './components/widget/widget-grid.js';
import { copy } from './components/code-block.js';
import { chart } from './components/chart.js';
import { agentProgress, approval, attachment, attachmentGroup, autoCollapse, conversation, modelSelector, promptInput } from './components/ai/ai.js';
import { otp } from './components/otp.js';
import { autocomplete } from './components/autocomplete.js';
import { selectMenu } from './components/select-menu.js';
import { phone } from './components/phone.js';
import { colorPicker } from './components/color-picker.js';
import { calendar } from './components/calendar/calendar.js';
import { datePicker } from './components/datetime/date-picker.js';
import { timePicker } from './components/datetime/time-picker.js';
import { editor } from './components/editor.js';
import { fileUpload } from './components/file-upload.js';
import { settingPicker } from './components/setting-picker/setting-picker.js';
import { presetBuilder } from './components/preset.js';
// layout/ – Seitengerüst
import { shell } from './layout/shell/shell.js';
import { navGroup } from './layout/sidebar/nav-group.js';
import { navMenu, mobileNav } from './layout/navigation/navigation.js';
import { siteHeader } from './layout/site-header.js';

export default function milled(Alpine) {
    Alpine.store('milled', { version: '0.4.0' });

    // x-milled-dismiss="open": meldet Esc und Klick außerhalb, solange der Ausdruck wahr ist, als Ereignis milled-dismiss
    // { reason: 'escape' | 'outside', returnFocus } an das Element. Modifier: .window (Esc überall), .stop (Esc nicht weiterreichen),
    // .escape / .outside (nur eines von beiden). Beispiel: x-milled-dismiss="open" x-on:milled-dismiss="close($event.detail.returnFocus)"
    Alpine.directive('milled-dismiss', (el, { expression, modifiers }, { evaluateLater, cleanup }) => {
        const isOpen = evaluateLater(expression);
        const only = modifiers.includes('escape') !== modifiers.includes('outside');
        const stopListening = onDismiss(el, {
            isOpen: () => {
                let open = false;
                isOpen((value) => (open = Boolean(value)));
                return open;
            },
            dismiss: (reason) => el.dispatchEvent(new CustomEvent('milled-dismiss', { detail: { reason, returnFocus: reason === 'escape' } })),
            escape: !only || modifiers.includes('escape'),
            outside: !only || modifiers.includes('outside'),
            window: modifiers.includes('window'),
            stop: modifiers.includes('stop'),
        });
        cleanup(stopListening);
    });

    // M2: Menüs
    Alpine.data('milledDropdown', dropdown);
    Alpine.data('milledContextMenu', contextMenu);
    Alpine.data('milledCommand', command);
    Alpine.data('milledSearch', search);

    // M3: Formulare
    Alpine.data('milledSlider', slider);
    Alpine.data('milledMarquee', marquee);
    Alpine.data('milledTooltip', tooltip);
    Alpine.data('milledOtp', otp);
    Alpine.data('milledAutocomplete', autocomplete);
    Alpine.data('milledSelectMenu', selectMenu);
    Alpine.data('milledCheckAll', checkAll);

    // Website-Navigation: Dropdown/Mega-Menü und Handy-Menü mit Unterebenen
    Alpine.data('milledNavMenu', navMenu);
    Alpine.data('milledMobileNav', mobileNav);
    Alpine.data('milledSiteHeader', siteHeader);

    Alpine.data('milledCopy', copy);

    // M7: Kanban und Sortierliste
    Alpine.data('milledKanban', kanban);
    // Widget-Raster zum Anpassen und Breitenauswahl eines Widgets
    Alpine.data('milledWidgetGrid', widgetGrid);
    Alpine.data('milledWidget', widget);

    // M6: Feedback & Daten
    Alpine.store('milledToast', toastStore());
    Alpine.data('milledTable', table);
    Alpine.data('milledActionBar', actionBar);
    Alpine.data('milledMap', map);
    // Kurzform zum Auslösen einer Meldung aus beliebigem JavaScript
    window.milledToast = (options) => Alpine.store('milledToast').push(options);

    // M5: Layout & Navigation
    Alpine.data('milledOverlay', overlay);
    Alpine.data('milledOverlayTrigger', overlayTrigger);
    Alpine.data('milledTabs', tabs);
    Alpine.data('milledToc', toc);
    Alpine.data('milledAccordion', accordion);
    Alpine.data('milledPopover', popover);
    Alpine.data('milledShell', shell);

    // M4: Pro-Inputs
    Alpine.data('milledCalendar', calendar);
    Alpine.data('milledDatePicker', datePicker);
    Alpine.data('milledTimePicker', timePicker);
    Alpine.data('milledEditor', editor);
    Alpine.data('milledFileUpload', fileUpload);

    // M11: Toggle, Carousel, Phone, Color Picker
    Alpine.data('milledToggle', toggle);
    Alpine.data('milledToggleGroup', toggleGroup);
    Alpine.data('milledPresetBuilder', presetBuilder);
    Alpine.data('milledSettingPicker', settingPicker);
    Alpine.data('milledNavGroup', navGroup);
    Alpine.data('milledCarousel', carousel);
    Alpine.data('milledScrollArea', scrollArea);
    Alpine.data('milledScrollFade', scrollFade);
    // Charts: Animation startet, sobald das Diagramm sichtbar wird
    Alpine.data('milledChart', chart);
    // KI-Bausteine: automatisches Einklappen (Reasoning, Agent, Werkzeug) und Freigabe-Karte
    Alpine.data('milledAutoCollapse', autoCollapse);
    Alpine.data('milledAgentProgress', agentProgress);
    Alpine.data('milledApproval', approval);
    Alpine.data('milledConversation', conversation);
    Alpine.data('milledPromptInput', promptInput);
    Alpine.data('milledModelSelector', modelSelector);
    Alpine.data('milledAttachmentGroup', attachmentGroup);
    Alpine.data('milledAttachment', attachment);
    Alpine.data('milledCarouselControls', carouselControls);
    Alpine.data('milledPhone', phone);
    Alpine.data('milledColorPicker', colorPicker);
}

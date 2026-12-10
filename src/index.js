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
import { dropdown, contextMenu, command } from './components/dropdown.js';
import { slider, otp, combobox } from './components/forms.js';
import { copy } from './components/code.js';
import { overlay, tabs, accordion, popover, shell } from './components/layout.js';
import { toastStore, table } from './components/feedback.js';
import { kanban } from './components/kanban.js';
import { toggle, toggleGroup, carousel, carouselControls, phone, colorPicker } from './components/extras.js';
import { presetBuilder } from './components/preset.js';
import { settingPicker, navGroup } from './components/picker.js';
import { calendar, datePicker, timePicker, editor, fileUpload } from './components/pro-inputs.js';

export default function milled(Alpine) {
    Alpine.store('milled', { version: '0.1.0' });

    // M2: Menüs
    Alpine.data('milledDropdown', dropdown);
    Alpine.data('milledContextMenu', contextMenu);
    Alpine.data('milledCommand', command);

    // M3: Formulare
    Alpine.data('milledSlider', slider);
    Alpine.data('milledOtp', otp);
    Alpine.data('milledCombobox', combobox);

    Alpine.data('milledCopy', copy);

    // M7: Kanban und Sortierliste
    Alpine.data('milledKanban', kanban);

    // M6: Feedback & Daten
    Alpine.store('milledToast', toastStore());
    Alpine.data('milledTable', table);
    // Kurzform zum Auslösen einer Meldung aus beliebigem JavaScript
    window.milledToast = (options) => Alpine.store('milledToast').push(options);

    // M5: Layout & Navigation
    Alpine.data('milledOverlay', overlay);
    Alpine.data('milledTabs', tabs);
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
    Alpine.data('milledCarouselControls', carouselControls);
    Alpine.data('milledPhone', phone);
    Alpine.data('milledColorPicker', colorPicker);
}

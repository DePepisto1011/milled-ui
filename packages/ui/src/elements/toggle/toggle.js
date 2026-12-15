/**
 * Milled – toggle (Alpine-Komponente)
 */
/** Toggle: knopfförmiger Schalter (aria-pressed). Der Zustand steht in einer versteckten Checkbox. */
export function toggle({ checked = false } = {}) {
    return {
        on: !!checked,
        flip() {
            this.on = !this.on;
            const box = this.$refs.box;
            if (box) {
                box.checked = this.on;
                box.dispatchEvent(new Event('input', { bubbles: true }));
                box.dispatchEvent(new Event('change', { bubbles: true }));
            }
        },
    };
}

/**
 * Toggle-Gruppe: single = höchstens ein Wert (nochmal klicken schaltet aus), multiple = Liste von Werten.
 * Pfeiltasten/Home/Ende wechseln den Fokus zwischen den Knöpfen (nur einer ist per Tab erreichbar).
 */
export function toggleGroup({ type = 'single', value = null, disabled = false } = {}) {
    return {
        type,
        value: type === 'multiple' ? [...(value ?? [])] : value,
        disabled,
        isOn(entry) {
            return this.type === 'multiple' ? this.value.includes(entry) : this.value === entry;
        },
        press(entry) {
            if (this.type === 'multiple') {
                this.value = this.isOn(entry) ? this.value.filter((v) => v !== entry) : [...this.value, entry];
            } else {
                this.value = this.value === entry ? null : entry;
            }
            this.focusTarget = entry;
        },
        focusTarget: null,
        // Per Tab erreichbar: der zuletzt bediente, sonst der erste gewählte, sonst der erste Knopf
        isFocusTarget(entry) {
            const items = this.items().map((el) => el.dataset.toggleValue);
            const target = this.focusTarget ?? (this.type === 'multiple' ? this.value[0] : this.value) ?? items[0];
            return entry === (items.includes(target) ? target : items[0]);
        },
        items() {
            return Array.from(this.$root.querySelectorAll('.milled-toggle-group__item')).filter((el) => !el.disabled);
        },
        onKey(event) {
            const keys = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1, Home: 'first', End: 'last' };
            if (!(event.key in keys)) {
                return;
            }
            const items = this.items();
            const index = items.indexOf(document.activeElement);
            if (index === -1) {
                return;
            }
            event.preventDefault();
            const step = keys[event.key];
            const next = step === 'first' ? 0 : step === 'last' ? items.length - 1 : (index + step + items.length) % items.length;
            this.focusTarget = items[next].dataset.toggleValue;
            items[next].focus();
        },
    };
}

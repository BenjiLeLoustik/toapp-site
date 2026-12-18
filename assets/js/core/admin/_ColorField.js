export default class ColorField {
    static SELECTOR = '[data-component="color-field"]';
    static INPUT_SELECTOR = '[data-color-input]';
    static PRESET_SELECTOR = '[data-color-preset]';
    static SOURCE_SELECTOR = '[data-preview-source]';
    static NAME_SELECTOR = '[data-preview-name]';
    static PROPERTY = '--task-color';

    static instances = new WeakMap();

    static mount(root = document) {
        return [...root.querySelectorAll(ColorField.SELECTOR)].map((element) => (
            ColorField.instances.get(element) ?? new ColorField(element)
        ));
    }

    constructor(element) {
        this.element = element;
        this.input = element.querySelector(ColorField.INPUT_SELECTOR);
        this.presets = [...element.querySelectorAll(ColorField.PRESET_SELECTOR)];
        this.source = element.querySelector(ColorField.SOURCE_SELECTOR);
        this.name = element.querySelector(ColorField.NAME_SELECTOR);

        ColorField.instances.set(element, this);

        if (!this.input) {
            return;
        }

        element.addEventListener('click', (event) => this.onClick(event));
        this.input.addEventListener('input', () => this.refresh());
        this.source?.addEventListener('input', () => this.refreshName());
        this.refresh();
    }

    onClick(event) {
        const preset = event.target.closest(ColorField.PRESET_SELECTOR);

        if (preset) {
            this.input.value = preset.dataset.colorPreset;
            this.refresh();
        }
    }

    refresh() {
        const value = this.input.value.toLowerCase();

        this.element.style.setProperty(ColorField.PROPERTY, value);
        this.presets.forEach((preset) => {
            preset.setAttribute('aria-pressed', String(preset.dataset.colorPreset.toLowerCase() === value));
        });
    }

    refreshName() {
        if (this.name) {
            this.name.textContent = this.source.value.trim() || this.name.dataset.empty || '';
        }
    }
}

export default class RadiusField {
    static SELECTOR = '[data-component="radius-field"]';
    static INPUT_SELECTOR = '[data-radius-input]';
    static PRESET_SELECTOR = '[data-radius-preset]';

    static instances = new WeakMap();

    static mount(root = document) {
        return [...root.querySelectorAll(RadiusField.SELECTOR)].map((element) => (
            RadiusField.instances.get(element) ?? new RadiusField(element)
        ));
    }

    constructor(element) {
        this.element = element;
        this.input = element.querySelector(RadiusField.INPUT_SELECTOR);
        this.presets = [...element.querySelectorAll(RadiusField.PRESET_SELECTOR)];

        RadiusField.instances.set(element, this);

        if (!this.input) {
            return;
        }

        this.presets.forEach((preset) => preset.addEventListener('click', () => this.select(preset)));
        this.input.addEventListener('input', () => this.sync());
        this.sync();
    }

    select(preset) {
        this.input.value = preset.dataset.radiusPreset;
        this.input.dispatchEvent(new Event('input', {bubbles: true}));
        this.input.dispatchEvent(new Event('change', {bubbles: true}));
    }

    sync() {
        const value = String(Number(this.input.value) || '');

        this.presets.forEach((preset) => {
            preset.setAttribute('aria-pressed', preset.dataset.radiusPreset === value ? 'true' : 'false');
        });
    }
}

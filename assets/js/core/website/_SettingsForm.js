export default class SettingsForm {
    static SELECTOR = '[data-component="settings-form"]';

    static instances = new WeakMap();

    static mount(root = document) {
        return [...root.querySelectorAll(SettingsForm.SELECTOR)].map((element) => (
            SettingsForm.instances.get(element) ?? new SettingsForm(element)
        ));
    }

    constructor(element) {
        this.element = element;
        this.dirty = element.querySelector('[data-settings-dirty]');
        this.initial = this.snapshot();

        SettingsForm.instances.set(element, this);

        element.querySelectorAll('[data-settings-image]').forEach((image) => this.setupImage(image));
        element.addEventListener('input', () => this.refresh());
        element.addEventListener('change', (event) => this.onChange(event));
        this.refresh();
    }

    onChange({ target }) {
        const choice = target.closest('[data-settings-choice]');

        if (choice) {
            this.preview(choice.dataset.settingsChoice, target.dataset.settingsExample);
        }

        this.refresh();
    }

    refresh() {
        this.element.querySelectorAll('[data-settings-mirror]').forEach((mirror) => {
            mirror.textContent = mirror.dataset.settingsMirror
                .split(' ')
                .map((name) => this.text(this.field(name)))
                .filter(Boolean)
                .join(mirror.dataset.settingsSeparator ?? ' ');
        });

        const counter = this.element.querySelector('[data-settings-count]');

        if (counter) {
            counter.textContent = String(this.element.querySelector('[data-settings-counted]').value.length);
        }

        if (this.dirty) {
            this.dirty.hidden = this.snapshot() === this.initial;
        }
    }

    preview(name, example) {
        const target = this.element.querySelector(`[data-settings-preview="${name}"]`);

        if (target && example !== undefined) {
            target.textContent = example;
        }
    }

    setupImage(container) {
        const input = container.querySelector('[data-image-preview-input]');
        const image = container.querySelector('[data-image-preview-image]');
        const placeholder = container.querySelector('[data-image-preview-placeholder]');
        const remove = this.element.querySelector(`[data-settings-remove="${container.dataset.settingsImage}"]`);
        const source = image.getAttribute('src');

        if (!remove) {
            return;
        }

        input.addEventListener('change', () => {
            if (input.files.length > 0) {
                remove.checked = false;
            }
        });

        remove.addEventListener('change', () => {
            input.value = '';
            image.src = source;
            image.hidden = remove.checked;

            if (placeholder) {
                placeholder.hidden = !remove.checked;
            }
        });
    }

    text(field) {
        if (!field?.value.trim()) {
            return '';
        }

        if (field instanceof HTMLSelectElement) {
            return field.selectedOptions[0].textContent.trim();
        }

        return (field.closest('.search-select')?.querySelector('[data-search-select-value]')?.textContent ?? field.value).trim();
    }

    field(name) {
        return this.element.querySelector(`[name$="[${name}]"]`);
    }

    snapshot() {
        return JSON.stringify([...new FormData(this.element)].map(([name, value]) => [
            name,
            value instanceof File ? value.name : value,
        ]));
    }
}

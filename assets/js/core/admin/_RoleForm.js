import LucideIcon from '@helper/LucideIcon';

export default class RoleForm {
    static SELECTOR = '[data-component="role-form"]';
    static COLOR = '--role-color';

    static instances = new WeakMap();

    static mount(root = document) {
        return [...root.querySelectorAll(RoleForm.SELECTOR)].map((element) => (
            RoleForm.instances.get(element) ?? new RoleForm(element)
        ));
    }

    constructor(element) {
        this.element = element;
        this.name = element.querySelector('[name$="[name]"]');
        this.icon = element.querySelector('[name$="[icon]"]');
        this.color = element.querySelector('[name$="[color]"]');
        this.full = element.querySelector('[data-role-full]');
        this.access = element.querySelector('[data-role-access]');
        this.widgets = [...element.querySelectorAll('[data-role-widget]')];
        this.zones = [...element.querySelectorAll('[data-role-zone]')];
        this.previewName = element.querySelector('[data-role-name]');
        this.previewIcon = element.querySelector('[data-role-icon]');
        this.presets = [...element.querySelectorAll('[data-role-color]')];

        RoleForm.instances.set(element, this);

        element.addEventListener('input', () => this.refresh());
        element.addEventListener('change', () => this.refresh());
        element.addEventListener('click', (event) => this.onClick(event));
        this.refresh();
    }

    onClick(event) {
        const preset = event.target.closest('[data-role-color]');

        if (preset) {
            this.color.value = preset.dataset.roleColor;
            this.refresh();
        }
    }

    refreshWidgets() {
        const granted = new Set([...this.access.querySelectorAll('input:checked')].map((input) => input.value));

        this.widgets.forEach((widget) => {
            const permission = widget.dataset.roleWidget;
            widget.hidden = permission !== '' && !this.full.checked && !granted.has(permission);
        });
        this.zones.forEach((zone) => {
            zone.hidden = zone.querySelector('[data-role-widget]:not([hidden])') === null;
        });
    }

    refresh() {
        this.element.style.setProperty(RoleForm.COLOR, this.color.value);

        if (this.name) {
            this.previewName.textContent = this.name.value.trim() || this.previewName.dataset.empty;
        }

        this.access.hidden = this.full.checked;
        this.refreshWidgets();
        this.presets.forEach((preset) => {
            preset.setAttribute('aria-pressed', String(preset.dataset.roleColor === this.color.value));
        });

        const icon = LucideIcon.create(this.icon.value.trim());

        if (icon) {
            this.previewIcon.replaceChildren(icon);
        }
    }
}

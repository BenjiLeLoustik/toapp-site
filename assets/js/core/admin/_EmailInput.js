export default class EmailInput {
    static SELECTOR = '[data-component="email-input"]';
    static CUSTOM = 'custom';

    static instances = new WeakMap();

    static mount(root = document) {
        return [...root.querySelectorAll(EmailInput.SELECTOR)].map((element) => (
            EmailInput.instances.get(element) ?? new EmailInput(element)
        ));
    }

    constructor(element) {
        this.element = element;
        this.domain = element.querySelector('select');
        this.name = element.querySelector('input[name*="emailName"]');
        this.custom = element.querySelector('input[name*="emailCustom"]');

        EmailInput.instances.set(element, this);

        if (!this.domain || !this.name || !this.custom) {
            return;
        }

        this.name.addEventListener('input', () => this.onInput());
        this.domain.addEventListener('change', () => this.onDomainChange());
    }

    onInput() {
        const [name, domain] = this.name.value.trim().split('@', 2);

        if (domain === undefined) {
            return;
        }

        this.name.value = name;

        if (domain === '') {
            this.element.querySelector('[data-search-select-toggle]')?.focus();

            return;
        }

        const known = [...this.domain.options].some((option) => option.value === domain.toLowerCase());

        this.domain.value = known ? domain.toLowerCase() : EmailInput.CUSTOM;

        if (!known) {
            this.custom.value = domain;
        }

        this.domain.dispatchEvent(new Event('change', { bubbles: true }));
    }

    onDomainChange() {
        if (this.domain.value === EmailInput.CUSTOM && this.custom.value === '') {
            setTimeout(() => this.custom.focus());
        }
    }
}

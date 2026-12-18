import Request from '@helper/Request';

export default class ChangeLocale {
    static SELECTOR = '[data-component="change-locale"]';
    static OPTION_SELECTOR = '[data-locale]';
    static ERROR_SELECTOR = '[data-error]';

    static instances = new WeakMap();

    static mount(root = document) {
        return [...root.querySelectorAll(ChangeLocale.SELECTOR)].map((element) => (
            ChangeLocale.instances.get(element) ?? new ChangeLocale(element)
        ));
    }

    constructor(element) {
        this.element = element;
        this.url = element.dataset.url;
        this.busy = false;

        element.addEventListener('click', (event) => this.onClick(event));
        ChangeLocale.instances.set(element, this);
    }

    onClick(event) {
        const option = event.target.closest(ChangeLocale.OPTION_SELECTOR);

        if (!option || !this.element.contains(option) || option.getAttribute('aria-current') === 'true') {
            return;
        }

        event.preventDefault();
        this.change(option.dataset.locale);
    }

    async change(locale) {
        if (this.busy || !this.url) {
            return;
        }

        this.setBusy(true);
        this.showError(null);

        try {
            const data = await Request.post(this.url, {locale});

            window.location.assign(data.redirect ?? window.location.href);
        } catch (error) {
            this.setBusy(false);
            this.showError(error.message);
        }
    }

    setBusy(busy) {
        this.busy = busy;
        this.element.setAttribute('aria-busy', String(busy));
        this.element.querySelectorAll(ChangeLocale.OPTION_SELECTOR).forEach((option) => {
            option.disabled = busy;
        });
    }

    showError(message) {
        const target = this.element.querySelector(ChangeLocale.ERROR_SELECTOR);

        if (!target) {
            return;
        }

        target.textContent = message ?? '';
        target.hidden = !message;
    }
}
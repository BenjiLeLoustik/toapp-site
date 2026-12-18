import Modal from '@core/shared/Modal';

export default class CookieConsent {
    static SELECTOR = '[data-component="cookie-consent"]';
    static BANNER_SELECTOR = '[data-consent-banner]';
    static MODAL_SELECTOR = 'dialog';
    static CATEGORY_SELECTOR = '[data-consent-category]';
    static ACCEPT_SELECTOR = '[data-consent-accept]';
    static REFUSE_SELECTOR = '[data-consent-refuse]';
    static SAVE_SELECTOR = '[data-consent-save]';
    static GRANT_SELECTOR = '[data-consent-grant]';
    static EVENT = 'cookie-consent:change';

    static instance = null;

    static mount(root = document) {
        if (CookieConsent.instance) {
            return [CookieConsent.instance];
        }

        const element = root.querySelector(CookieConsent.SELECTOR);

        return element ? [new CookieConsent(element)] : [];
    }

    static allows(category) {
        return CookieConsent.instance?.choices()?.[category] === true;
    }

    static grant(category) {
        CookieConsent.instance?.update({[category]: true});
    }

    constructor(element) {
        this.element = element;
        this.banner = element.querySelector(CookieConsent.BANNER_SELECTOR);
        this.modal = element.querySelector(CookieConsent.MODAL_SELECTOR);
        this.inputs = [...element.querySelectorAll(CookieConsent.CATEGORY_SELECTOR)];
        this.name = element.dataset.cookie;
        this.version = Number(element.dataset.version);
        this.lifetime = Number(element.dataset.lifetime);

        CookieConsent.instance = this;

        element.addEventListener('click', (event) => this.onClick(event));
        document.addEventListener('click', (event) => this.onGrant(event));
        this.modal?.addEventListener('close', () => this.sync());
        this.sync();
    }

    categories() {
        return this.inputs.map((input) => input.dataset.consentCategory);
    }

    choices() {
        const prefix = `${this.name}=`;
        const raw = document.cookie.split('; ').find((part) => part.startsWith(prefix));

        if (!raw) {
            return null;
        }

        try {
            const data = JSON.parse(decodeURIComponent(raw.slice(prefix.length)));

            return data?.v === this.version ? data : null;
        } catch {
            return null;
        }
    }

    onClick(event) {
        if (event.target.closest(CookieConsent.ACCEPT_SELECTOR)) {
            this.save(Object.fromEntries(this.categories().map((category) => [category, true])));
        } else if (event.target.closest(CookieConsent.REFUSE_SELECTOR)) {
            this.save(Object.fromEntries(this.categories().map((category) => [category, false])));
        } else if (event.target.closest(CookieConsent.SAVE_SELECTOR)) {
            this.save(Object.fromEntries(this.inputs.map((input) => [input.dataset.consentCategory, input.checked])));
        }
    }

    onGrant(event) {
        const trigger = event.target.closest(CookieConsent.GRANT_SELECTOR);

        if (trigger) {
            CookieConsent.grant(trigger.dataset.consentGrant);
        }
    }

    update(changes) {
        const current = this.choices() ?? {};
        const choices = Object.fromEntries(this.categories().map((category) => [category, current[category] === true]));

        this.save({...choices, ...changes});
    }

    save(choices) {
        const value = encodeURIComponent(JSON.stringify({v: this.version, ...choices}));
        const secure = window.location.protocol === 'https:' ? '; secure' : '';

        document.cookie = `${this.name}=${value}; path=/; max-age=${this.lifetime}; samesite=lax${secure}`;

        if (this.banner) {
            this.banner.hidden = true;
        }

        if (this.modal?.open) {
            const modal = Modal.instances.get(this.modal);

            if (modal) {
                modal.close();
            } else {
                this.modal.close();
            }
        }

        this.sync();
        document.dispatchEvent(new CustomEvent(CookieConsent.EVENT, {detail: choices}));
    }

    sync() {
        const choices = this.choices() ?? {};

        this.inputs.forEach((input) => {
            input.checked = choices[input.dataset.consentCategory] === true;
        });
    }
}

import Request from '@helper/Request';

export default class Favorite {
    static SELECTOR = '[data-component="favorite"]';
    static BUTTON_SELECTOR = '[data-favorite-button]';
    static LABEL_SELECTOR = '[data-favorite-label]';
    static EVENT = 'favorite:change';

    static instances = new WeakMap();

    static mount(root = document) {
        return [...root.querySelectorAll(Favorite.SELECTOR)].map((element) => (
            Favorite.instances.get(element) ?? new Favorite(element)
        ));
    }

    constructor(element) {
        this.element = element;
        this.button = element.querySelector(Favorite.BUTTON_SELECTOR);
        this.label = element.querySelector(Favorite.LABEL_SELECTOR);
        this.busy = false;

        Favorite.instances.set(element, this);

        if (!this.button) {
            return;
        }

        element.addEventListener('submit', (event) => this.onSubmit(event));
        document.addEventListener(Favorite.EVENT, (event) => this.onChange(event));
    }

    async onSubmit(event) {
        event.preventDefault();

        if (this.busy) {
            return;
        }

        this.busy = true;
        this.button.disabled = true;

        try {
            const { favorite } = await Request.post(this.element.action);

            document.dispatchEvent(new CustomEvent(Favorite.EVENT, { detail: { url: this.element.action, favorite } }));
        } catch {
            this.element.submit();
        } finally {
            this.busy = false;
            this.button.disabled = false;
        }
    }

    onChange(event) {
        if (event.detail.url === this.element.action) {
            this.render(event.detail.favorite);
        }
    }

    render(favorite) {
        const label = favorite ? this.element.dataset.labelRemove : this.element.dataset.labelAdd;

        this.button.setAttribute('aria-pressed', String(favorite));
        this.button.title = label;

        if (this.label) {
            this.label.textContent = label;
        } else {
            this.button.setAttribute('aria-label', label);
        }
    }
}

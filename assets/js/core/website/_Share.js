import Request from '@helper/Request';

export default class Share {
    static SELECTOR = '[data-component="share"]';
    static TOGGLE_SELECTOR = '[data-share-toggle]';
    static PANEL_SELECTOR = '[data-share-panel]';
    static COPY_SELECTOR = '[data-share-copy]';
    static LABEL_SELECTOR = '[data-share-label]';
    static LINK_SELECTOR = '[data-share-link]';
    static TOUCH_QUERY = '(pointer: coarse)';
    static DELAY = 1500;

    static instances = new WeakMap();

    static mount(root = document) {
        return [...root.querySelectorAll(Share.SELECTOR)].map((element) => (
            Share.instances.get(element) ?? new Share(element)
        ));
    }

    constructor(element) {
        this.element = element;
        this.panel = element.querySelector(Share.PANEL_SELECTOR);
        this.label = element.querySelector(Share.LABEL_SELECTOR);
        this.text = this.label.textContent;
        this.timer = null;

        Share.instances.set(element, this);

        element.querySelector(Share.TOGGLE_SELECTOR).addEventListener('click', (event) => this.onToggle(event));
        element.querySelector(Share.COPY_SELECTOR).addEventListener('click', () => this.copy());
        element.querySelectorAll(Share.LINK_SELECTOR).forEach((link) => {
            link.addEventListener('click', () => this.onLink());
        });
    }

    async onToggle(event) {
        if (!navigator.share || !window.matchMedia(Share.TOUCH_QUERY).matches) {
            return;
        }

        event.preventDefault();

        try {
            await navigator.share({title: this.element.dataset.title, url: this.element.dataset.url});
            this.record();
        } catch (error) {
            if (error.name !== 'AbortError') {
                this.panel.showPopover();
            }
        }
    }

    onLink() {
        this.record();
        this.panel.hidePopover();
    }

    async copy() {
        try {
            await navigator.clipboard.writeText(this.element.dataset.url);
        } catch {
            this.label.textContent = this.element.dataset.url;

            return;
        }

        this.record();
        this.label.textContent = this.element.dataset.copied;
        window.clearTimeout(this.timer);
        this.timer = window.setTimeout(() => {
            this.label.textContent = this.text;
            this.panel.hidePopover();
        }, Share.DELAY);
    }

    record() {
        Request.post(this.element.dataset.record).catch(() => null);
    }
}

export default class AutoSubmit {
    static SELECTOR = '[data-component="auto-submit"]';

    static instances = new WeakMap();

    static mount(root = document) {
        return [...root.querySelectorAll(AutoSubmit.SELECTOR)].map((element) => (
            AutoSubmit.instances.get(element) ?? new AutoSubmit(element)
        ));
    }

    constructor(element) {
        this.element = element;

        AutoSubmit.instances.set(element, this);

        element.addEventListener('change', (event) => this.onChange(event));
    }

    onChange(event) {
        if (event.target instanceof HTMLSelectElement) {
            this.element.requestSubmit();
        }
    }
}

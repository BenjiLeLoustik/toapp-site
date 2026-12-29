export default class ScrollRow {
    static SELECTOR = '[data-component="scroll-row"]';
    static CURRENT_SELECTOR = '[aria-current]';

    static instances = new WeakMap();

    static mount(root = document) {
        return [...root.querySelectorAll(ScrollRow.SELECTOR)].map((element) => (
            ScrollRow.instances.get(element) ?? new ScrollRow(element)
        ));
    }

    constructor(element) {
        this.element = element;
        this.current = element.querySelector(ScrollRow.CURRENT_SELECTOR);

        ScrollRow.instances.set(element, this);
        this.center();
    }

    center() {
        if (!this.current || this.element.scrollWidth <= this.element.clientWidth) {
            return;
        }

        const row = this.element.getBoundingClientRect();
        const item = this.current.getBoundingClientRect();

        this.element.scrollLeft += item.left + item.width / 2 - (row.left + row.width / 2);
    }
}

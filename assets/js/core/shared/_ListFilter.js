export default class ListFilter {
    static SELECTOR = '[data-component="list-filter"]';
    static ITEM_SELECTOR = '[data-list-item]';

    static instances = new WeakMap();

    static mount(root = document) {
        return [...root.querySelectorAll(ListFilter.SELECTOR)].map((element) => (
            ListFilter.instances.get(element) ?? new ListFilter(element)
        ));
    }

    static normalize(value) {
        return String(value).normalize('NFD').replace(/\p{Diacritic}/gu, '').toLowerCase().trim();
    }

    constructor(form) {
        this.form = form;
        this.input = form.querySelector('input[type="search"]');
        this.list = form.dataset.list ? document.querySelector(form.dataset.list) : null;
        this.empty = form.dataset.empty ? document.querySelector(form.dataset.empty) : null;
        this.selects = form.dataset.select ? [...document.querySelectorAll(form.dataset.select)] : [];

        ListFilter.instances.set(form, this);

        if (!this.input || !this.list) {
            return;
        }

        form.addEventListener('submit', (event) => event.preventDefault());
        this.input.addEventListener('input', () => this.filter());
        this.selects.forEach((select) => select.addEventListener('change', () => this.filter()));
    }

    filter() {
        const query = ListFilter.normalize(this.input.value);
        const groups = this.selects.map((select) => select.value).filter(Boolean);
        let visible = 0;

        this.list.querySelectorAll(ListFilter.ITEM_SELECTOR).forEach((item) => {
            const values = (item.dataset.filter ?? '').split(' ');
            const match = groups.every((group) => values.includes(group))
                && (query === '' || ListFilter.normalize(item.dataset.search ?? item.textContent).includes(query));

            item.hidden = !match;
            item.toggleAttribute('data-filtered-out', !match);
            visible += match ? 1 : 0;
        });

        this.list.hidden = visible === 0;

        if (this.empty) {
            this.empty.hidden = visible > 0;
        }

        this.list.dispatchEvent(new CustomEvent('list-filter:change', {detail: {visible}}));
    }
}

export default class ChoiceGrid {
    static SELECTOR = '[data-component="choice-grid"]';
    static ITEM_SELECTOR = '[data-choice-item]';
    static TOOLS_SELECTOR = '[data-choice-tools]';
    static SEARCH_SELECTOR = '[data-choice-search]';
    static EMPTY_SELECTOR = '[data-choice-empty]';
    static TOGGLE_SELECTOR = '[data-choice-toggle]';
    static MORE_SELECTOR = '[data-choice-more]';
    static LESS_SELECTOR = '[data-choice-less]';
    static COUNT_SELECTOR = '[data-choice-count]';
    static LIMIT_SELECTOR = '[data-choice-limit]';
    static SELECTED_SELECTOR = '[data-choice-selected]';

    static instances = new WeakMap();

    static mount(root = document) {
        return [...root.querySelectorAll(ChoiceGrid.SELECTOR)].map((element) => (
            ChoiceGrid.instances.get(element) ?? new ChoiceGrid(element)
        ));
    }

    static normalize(value) {
        return value.normalize('NFD').replace(/\p{Diacritic}/gu, '').toLowerCase().trim();
    }

    constructor(element) {
        this.element = element;
        this.items = [...element.querySelectorAll(ChoiceGrid.ITEM_SELECTOR)];
        this.search = element.querySelector(ChoiceGrid.SEARCH_SELECTOR);
        this.empty = element.querySelector(ChoiceGrid.EMPTY_SELECTOR);
        this.toggle = element.querySelector(ChoiceGrid.TOGGLE_SELECTOR);
        this.limit = Number(element.dataset.limit);
        this.max = Number(element.dataset.max) || 0;
        this.counter = element.querySelector(ChoiceGrid.LIMIT_SELECTOR);
        this.kept = new Set(this.items);
        this.expanded = false;

        ChoiceGrid.instances.set(element, this);

        this.items.forEach((item) => item.querySelector('input').addEventListener('change', () => this.select()));
        element.closest('form')?.addEventListener('reset', () => window.setTimeout(() => this.select()));
        this.restrict();

        if (!this.search || !this.toggle || this.items.length <= this.limit) {
            return;
        }

        element.querySelector(ChoiceGrid.TOOLS_SELECTOR).hidden = false;
        this.keepSelected();

        this.search.addEventListener('input', (event) => {
            event.stopPropagation();
            this.render();
        });
        this.search.addEventListener('change', (event) => event.stopPropagation());
        this.search.addEventListener('keydown', (event) => this.handleKey(event));
        this.toggle.addEventListener('click', () => this.switch());
        this.render();
    }

    select() {
        this.restrict();

        if (this.expanded) {
            this.keepSelected();
        }

        if (this.search && this.toggle && this.items.length > this.limit) {
            this.render();
        }
    }

    restrict() {
        if (!this.max) {
            return;
        }

        const selected = this.items.filter((item) => item.querySelector('input').checked).length;
        const full = selected >= this.max;

        this.items.forEach((item) => {
            const input = item.querySelector('input');

            input.disabled = full && !input.checked;
        });

        if (this.counter) {
            this.counter.dataset.full = full ? 'true' : 'false';
            this.counter.querySelector(ChoiceGrid.SELECTED_SELECTOR).textContent = String(selected);
        }
    }

    keepSelected() {
        this.kept = new Set(this.items.filter((item, index) => (
            index < this.limit || item.querySelector('input').checked
        )));
    }

    handleKey(event) {
        if (event.key === 'Enter') {
            event.preventDefault();
        }

        if (event.key === 'Escape' && this.search.value !== '') {
            event.preventDefault();
            event.stopPropagation();
            this.search.value = '';
            this.render();
        }
    }

    switch() {
        this.expanded = !this.expanded;
        this.keepSelected();
        this.render();
    }

    render() {
        const query = ChoiceGrid.normalize(this.search.value);
        let visible = 0;

        this.items.forEach((item) => {
            const shown = query === ''
                ? this.expanded || this.kept.has(item)
                : ChoiceGrid.normalize(item.textContent).includes(query);

            item.hidden = !shown;
            visible += shown ? 1 : 0;
        });

        const rest = this.items.length - this.kept.size;

        this.empty.hidden = visible > 0;
        this.toggle.hidden = query !== '' || rest === 0;
        this.toggle.setAttribute('aria-expanded', this.expanded ? 'true' : 'false');
        this.toggle.querySelector(ChoiceGrid.MORE_SELECTOR).hidden = this.expanded;
        this.toggle.querySelector(ChoiceGrid.LESS_SELECTOR).hidden = !this.expanded;
        this.toggle.querySelector(ChoiceGrid.COUNT_SELECTOR).textContent = String(rest);
    }
}

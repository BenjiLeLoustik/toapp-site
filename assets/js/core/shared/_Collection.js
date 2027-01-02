export default class Collection {
    static SELECTOR = '[data-component="collection"]';
    static LIST_SELECTOR = '[data-collection-list]';
    static TEMPLATE_SELECTOR = '[data-collection-template]';
    static ITEM_SELECTOR = '[data-collection-item]';
    static ADD_SELECTOR = '[data-collection-add]';
    static PRESET_SELECTOR = '[data-collection-preset]';
    static REMOVE_SELECTOR = '[data-collection-remove]';
    static NUMBER_SELECTOR = '[data-collection-number]';
    static EMPTY_SELECTOR = '[data-collection-empty]';
    static FOCUS_SELECTOR = 'input:not([type="hidden"], [hidden]), select:not([hidden]), textarea, [data-search-select-toggle]:not([hidden])';
    static INDEX_PATTERN = /\[(\d+)\]/g;

    static instances = new WeakMap();

    static mount(root = document) {
        return [...root.querySelectorAll(Collection.SELECTOR)].map((element) => (
            Collection.instances.get(element) ?? new Collection(element)
        ));
    }

    constructor(element) {
        this.element = element;
        this.list = element.querySelector(Collection.LIST_SELECTOR);
        this.template = element.querySelector(Collection.TEMPLATE_SELECTOR);
        this.addButton = element.querySelector(Collection.ADD_SELECTOR);
        this.empty = element.querySelector(Collection.EMPTY_SELECTOR);
        this.min = Collection.number(element.dataset.min, 0);
        this.max = Collection.number(element.dataset.max, Infinity);
        this.prototypeName = this.template?.dataset.prototypeName || '__name__';
        this.nextIndex = this.highestIndex() + 1;

        Collection.instances.set(element, this);

        if (!this.list || !this.template) {
            return;
        }

        element.addEventListener('click', (event) => this.onClick(event));
        this.update();
    }

    items() {
        return [...this.list.querySelectorAll(Collection.ITEM_SELECTOR)];
    }

    highestIndex() {
        let highest = -1;

        this.list?.querySelectorAll('[name]').forEach((field) => {
            for (const match of field.name.matchAll(Collection.INDEX_PATTERN)) {
                highest = Math.max(highest, Number(match[1]));
            }
        });

        return highest;
    }

    add(values = {}) {
        if (this.items().length >= this.max) {
            return;
        }

        const html = this.template.innerHTML
            .replaceAll(this.prototypeName, String(this.nextIndex))
            .replaceAll(`_${this.prototypeName.replace(/_+$/, '')}_`, `_${this.nextIndex}_`);
        const fragment = document.createRange().createContextualFragment(html);
        const item = fragment.querySelector(Collection.ITEM_SELECTOR);

        this.nextIndex++;
        this.list.append(fragment);
        Object.entries(values).forEach(([name, value]) => {
            const field = item?.querySelector(`[name$="[${name}]"]`);

            if (field) {
                field.value = value;
            }
        });
        this.update();
        this.element.dispatchEvent(new CustomEvent('collection:change', { bubbles: true }));
        this.focus(item, Object.keys(values).length > 0);
    }

    focus(item, filled) {
        const fields = [...item?.querySelectorAll(Collection.FOCUS_SELECTOR) ?? []];
        const blank = filled ? fields.find((field) => field.matches('input[name]') && field.value === '') : null;

        (blank ?? fields[0])?.focus();
    }

    remove(item) {
        if (!item || this.items().length <= this.min) {
            return;
        }

        item.remove();
        this.update();
        this.addButton?.focus();
        this.element.dispatchEvent(new CustomEvent('collection:change', { bubbles: true }));
    }

    onClick(event) {
        if (event.target.closest(Collection.ADD_SELECTOR)) {
            this.add();

            return;
        }

        const preset = event.target.closest(Collection.PRESET_SELECTOR);

        if (preset) {
            this.add(JSON.parse(preset.dataset.collectionPreset));

            return;
        }

        const remove = event.target.closest(Collection.REMOVE_SELECTOR);

        if (remove) {
            this.remove(remove.closest(Collection.ITEM_SELECTOR));
        }
    }

    update() {
        const items = this.items();

        items.forEach((item, index) => {
            item.querySelectorAll(Collection.NUMBER_SELECTOR).forEach((number) => {
                number.textContent = String(index + 1);
            });

            const remove = item.querySelector(Collection.REMOVE_SELECTOR);

            if (remove) {
                remove.hidden = items.length <= this.min;
            }
        });

        if (this.empty) {
            this.empty.hidden = items.length > 0;
        }

        if (this.addButton) {
            this.addButton.disabled = items.length >= this.max;
        }

        this.element.querySelectorAll(Collection.PRESET_SELECTOR).forEach((preset) => {
            preset.disabled = items.length >= this.max;
        });
    }

    static number(value, fallback) {
        const number = Number.parseInt(value ?? '', 10);

        return Number.isNaN(number) ? fallback : number;
    }
}

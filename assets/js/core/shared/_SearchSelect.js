import ListFilter from '@core/shared/ListFilter';

export default class SearchSelect {
    static SELECTOR = '[data-component="search-select"]';
    static NATIVE_SELECTOR = '[data-search-select-native]';
    static TOGGLE_SELECTOR = '[data-search-select-toggle]';
    static VALUE_SELECTOR = '[data-search-select-value]';
    static PANEL_SELECTOR = '[data-search-select-panel]';
    static INPUT_SELECTOR = '[data-search-select-input]';
    static LIST_SELECTOR = '[data-search-select-list]';
    static OPTION_SELECTOR = '[data-search-select-option]';
    static ICON_SELECTOR = '[data-search-select-icon]';
    static EMPTY_SELECTOR = '[data-search-select-empty]';
    static ACTIVE_CLASS = 'is-active';
    static PLACEHOLDER_CLASS = 'is-placeholder';
    static UP_CLASS = 'is-up';
    static TYPE_DELAY = 600;
    static GAP = 8;
    static MARGIN = 16;
    static MIN_LIST_HEIGHT = 160;
    static VISIBLE_LABELS = 2;

    static instances = new WeakMap();
    static bound = false;

    static mount(root = document) {
        SearchSelect.bind();

        return [...root.querySelectorAll(SearchSelect.SELECTOR)].map((element) => (
            SearchSelect.instances.get(element) ?? new SearchSelect(element)
        ));
    }

    static bind() {
        if (SearchSelect.bound) {
            return;
        }

        SearchSelect.bound = true;
        document.addEventListener('collection:change', (event) => SearchSelect.mount(event.target));
    }

    constructor(element) {
        this.element = element;
        this.select = element.querySelector(SearchSelect.NATIVE_SELECTOR);
        this.toggleButton = element.querySelector(SearchSelect.TOGGLE_SELECTOR);
        this.value = element.querySelector(SearchSelect.VALUE_SELECTOR);
        this.panel = element.querySelector(SearchSelect.PANEL_SELECTOR);
        this.input = element.querySelector(SearchSelect.INPUT_SELECTOR);
        this.list = element.querySelector(SearchSelect.LIST_SELECTOR);
        this.empty = element.querySelector(SearchSelect.EMPTY_SELECTOR);
        this.options = [...element.querySelectorAll(SearchSelect.OPTION_SELECTOR)];
        this.focusTarget = this.input ?? this.list;
        this.multiple = this.select?.multiple ?? false;
        this.active = null;
        this.typed = '';
        this.typedTimer = null;

        SearchSelect.instances.set(element, this);

        if (!this.select || !this.toggleButton || !this.panel || !this.list) {
            return;
        }

        this.enhance();
        this.toggleButton.addEventListener('click', () => this.setOpen(!this.isOpen()));
        this.toggleButton.addEventListener('keydown', (event) => this.onToggleKeydown(event));
        this.input?.addEventListener('input', () => this.filter());
        this.focusTarget.addEventListener('keydown', (event) => this.onListKeydown(event));
        this.list.addEventListener('mousedown', (event) => event.preventDefault());
        this.list.addEventListener('click', (event) => this.onListClick(event));
        this.select.addEventListener('change', () => this.sync());
        this.select.form?.addEventListener('reset', () => setTimeout(() => this.sync()));
        element.addEventListener('focusout', (event) => this.onFocusOut(event));
        document.addEventListener('click', (event) => this.onDocumentClick(event));
        this.sync();
    }

    enhance() {
        const label = this.select.labels?.[0];

        if (label) {
            label.id ||= `${this.select.id}_label`;
            label.htmlFor = this.toggleButton.id;
            this.toggleButton.setAttribute('aria-labelledby', `${label.id} ${this.value.id}`);
        }

        this.select.hidden = true;
        this.list.setAttribute('aria-multiselectable', String(this.multiple));
        this.select.required = false;
        this.toggleButton.hidden = false;
    }

    isOpen() {
        return !this.panel.hidden;
    }

    setOpen(open) {
        this.panel.hidden = !open;
        this.toggleButton.setAttribute('aria-expanded', String(open));

        if (!open) {
            return;
        }

        this.place();

        if (this.input) {
            this.input.value = '';
        }

        this.filter();
        this.focusTarget.focus({ preventScroll: true });
        this.panel.scrollIntoView({ block: 'nearest' });
    }

    place() {
        this.panel.classList.remove(SearchSelect.UP_CLASS);
        this.list.style.maxHeight = '';

        const anchor = this.panel.offsetParent?.getBoundingClientRect();

        if (!anchor) {
            return;
        }

        const { top, bottom } = this.visibleArea();
        const limit = parseFloat(getComputedStyle(this.list).maxHeight) || SearchSelect.MIN_LIST_HEIGHT;
        const surroundings = this.panel.offsetHeight - this.list.offsetHeight;
        const needed = this.input ? surroundings + limit : this.panel.offsetHeight;
        const offset = SearchSelect.GAP + SearchSelect.MARGIN;
        const above = anchor.top - top - offset;
        const below = bottom - anchor.bottom - offset;
        const up = needed > below && above > below;
        const available = Math.floor((up ? above : below) - surroundings);

        this.panel.classList.toggle(SearchSelect.UP_CLASS, up);

        if (available < limit) {
            this.list.style.maxHeight = `${Math.max(available, SearchSelect.MIN_LIST_HEIGHT)}px`;
        }
    }

    visibleArea() {
        const area = { top: 0, bottom: document.documentElement.clientHeight };

        for (let parent = this.element.parentElement; parent && parent !== document.body; parent = parent.parentElement) {
            if (getComputedStyle(parent).overflowY !== 'visible') {
                const { top, bottom } = parent.getBoundingClientRect();

                area.top = Math.max(area.top, top);
                area.bottom = Math.min(area.bottom, bottom);
            }
        }

        return area;
    }

    close() {
        this.setOpen(false);
        this.toggleButton.focus();
    }

    visibleOptions() {
        return this.options.filter((option) => !option.hidden);
    }

    filter() {
        const query = ListFilter.normalize(this.input?.value ?? '');

        this.options.forEach((option) => {
            option.hidden = query !== '' && !ListFilter.normalize(option.textContent).includes(query);
        });

        const visible = this.visibleOptions();
        const selected = query === '' ? visible.find((option) => this.isSelected(option)) : null;

        this.setActive(selected ?? visible[0] ?? null);

        if (this.empty) {
            this.empty.hidden = visible.length > 0;
        }
    }

    isSelected(option) {
        if (this.multiple) {
            return this.nativeOption(option)?.selected ?? false;
        }

        return option.dataset.searchSelectOption === this.select.value;
    }

    nativeOption(option) {
        return [...this.select.options].find((item) => item.value === option.dataset.searchSelectOption);
    }

    setActive(option) {
        this.active?.classList.remove(SearchSelect.ACTIVE_CLASS);
        this.active = option;

        if (!option) {
            this.focusTarget.removeAttribute('aria-activedescendant');

            return;
        }

        option.classList.add(SearchSelect.ACTIVE_CLASS);
        option.scrollIntoView({ block: 'nearest' });
        this.focusTarget.setAttribute('aria-activedescendant', option.id);
    }

    move(step) {
        const visible = this.visibleOptions();

        if (visible.length === 0) {
            return;
        }

        this.setActive(visible[(visible.indexOf(this.active) + step + visible.length) % visible.length]);
    }

    choose(option) {
        if (!option) {
            return;
        }

        if (this.multiple) {
            const native = this.nativeOption(option);

            if (native) {
                native.selected = !native.selected;
                this.select.dispatchEvent(new Event('change', { bubbles: true }));
                this.setActive(option);
            }

            return;
        }

        this.select.value = option.dataset.searchSelectOption;
        this.select.dispatchEvent(new Event('change', { bubbles: true }));
        this.close();
    }

    sync() {
        if (this.multiple) {
            this.syncMultiple();

            return;
        }

        const selected = this.select.selectedOptions[0];

        this.value.textContent = selected?.textContent ?? '';
        this.value.classList.toggle(SearchSelect.PLACEHOLDER_CLASS, !selected?.value);
        this.options.forEach((option) => option.setAttribute('aria-selected', String(this.isSelected(option))));

        const icon = this.options.find((option) => this.isSelected(option))?.querySelector(SearchSelect.ICON_SELECTOR);

        if (icon) {
            this.value.prepend(icon.cloneNode(true));
        }
    }

    syncMultiple() {
        const labels = [...this.select.selectedOptions].map((option) => option.textContent.trim());
        const hidden = labels.length - SearchSelect.VISIBLE_LABELS;
        const { empty = '', moreOne = '', moreOther = '' } = this.element.dataset;
        const more = hidden > 0 ? ` ${(hidden === 1 ? moreOne : moreOther).replace('{count}', String(hidden))}` : '';

        this.value.textContent = labels.length > 0 ? labels.slice(0, SearchSelect.VISIBLE_LABELS).join(', ') + more : empty;
        this.value.classList.toggle(SearchSelect.PLACEHOLDER_CLASS, labels.length === 0);
        this.options.forEach((option) => option.setAttribute('aria-selected', String(this.isSelected(option))));
    }

    onToggleKeydown(event) {
        if (event.key !== 'ArrowDown' && event.key !== 'ArrowUp') {
            return;
        }

        event.preventDefault();
        this.setOpen(true);
    }

    typeAhead(key) {
        const visible = this.visibleOptions();

        window.clearTimeout(this.typedTimer);
        this.typed += ListFilter.normalize(key);
        this.typedTimer = window.setTimeout(() => { this.typed = ''; }, SearchSelect.TYPE_DELAY);

        const match = visible.find((option) => ListFilter.normalize(option.textContent).startsWith(this.typed));

        if (match) {
            this.setActive(match);
        }
    }

    onListKeydown(event) {
        const actions = {
            ArrowDown: () => this.move(1),
            ArrowUp: () => this.move(-1),
            Enter: () => this.choose(this.active),
            Escape: () => this.close(),
        };

        if (!this.input) {
            actions[' '] = () => this.choose(this.active);
            actions.Home = () => this.setActive(this.visibleOptions()[0] ?? null);
            actions.End = () => this.setActive(this.visibleOptions().at(-1) ?? null);

            if (event.key.length === 1 && event.key !== ' ' && !event.ctrlKey && !event.metaKey && !event.altKey) {
                event.preventDefault();
                this.typeAhead(event.key);

                return;
            }
        }

        if (event.isComposing || !(event.key in actions)) {
            return;
        }

        event.preventDefault();
        event.stopPropagation();
        actions[event.key]();
    }

    onListClick(event) {
        this.choose(event.target.closest(SearchSelect.OPTION_SELECTOR));
    }

    onFocusOut(event) {
        if (this.isOpen() && event.relatedTarget && !this.element.contains(event.relatedTarget)) {
            this.setOpen(false);
        }
    }

    onDocumentClick(event) {
        if (this.isOpen() && !this.element.contains(event.target)) {
            this.setOpen(false);
        }
    }
}

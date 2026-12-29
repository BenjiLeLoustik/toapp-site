import Request from '@helper/Request';
import SearchSelect from '@core/shared/SearchSelect';

export default class RemoteSelect extends SearchSelect {
    static SELECTOR = '[data-component="remote-select"]';
    static TEMPLATE_SELECTOR = '[data-remote-select-template]';
    static LABEL_SELECTOR = '[data-remote-select-label]';
    static HINT_SELECTOR = '[data-remote-select-hint]';
    static DELAY = 200;
    static MIN_LENGTH = 2;
    static ICON_SELECTOR = '.lucide';
    static CLEAR_CLASS = 'search-select__option--clear';
    static CLEAR_ICON_SELECTOR = '[data-remote-select-clear-icon]';

    static mount(root = document) {
        return [...root.querySelectorAll(RemoteSelect.SELECTOR)].map((element) => (
            SearchSelect.instances.get(element) ?? new RemoteSelect(element)
        ));
    }

    enhance() {
        this.url = this.element.dataset.url;
        this.template = this.element.querySelector(RemoteSelect.TEMPLATE_SELECTOR);
        this.fill = JSON.parse(this.element.dataset.fill || '{}');
        this.query = JSON.parse(this.element.dataset.query || '{}');
        this.results = new Map();
        this.request = null;
        this.timer = null;
        this.toggleButton.hidden = false;
        Object.values(this.query).forEach((id) => {
            document.getElementById(id)?.addEventListener('change', () => this.clear());
        });
    }

    parameters() {
        return Object.fromEntries(Object.entries(this.query).map(([name, id]) => (
            [name, document.getElementById(id)?.value]
        )));
    }

    clear() {
        this.cancel();
        this.select.value = '';
        this.value.textContent = this.element.dataset.textPlaceholder;
        this.value.classList.add(SearchSelect.PLACEHOLDER_CLASS);
        this.render([]);
    }

    sync() {
        this.options.forEach((option) => option.setAttribute('aria-selected', String(this.isSelected(option))));
    }

    setOpen(open) {
        if (!open) {
            this.cancel();
        }

        super.setOpen(open);
    }

    cancel() {
        window.clearTimeout(this.timer);
        this.request?.abort();
        this.request = null;
    }

    filter() {
        const query = this.input.value.trim();

        this.cancel();
        this.setActive(null);

        if (query.length < RemoteSelect.MIN_LENGTH) {
            this.render(this.clearResults());
            this.setActive(null);
            this.showMessage(this.element.dataset.textStart);

            return;
        }

        this.timer = window.setTimeout(() => this.search(query), RemoteSelect.DELAY);
    }

    async search(query) {
        const request = new AbortController();

        this.request = request;
        this.list.setAttribute('aria-busy', 'true');

        try {
            const data = await Request.get(this.url, {...this.parameters(), q: query}, {signal: request.signal});

            if (request.signal.aborted) {
                return;
            }

            this.render(data.results ?? []);
            this.showMessage(this.options.length === 0 ? this.element.dataset.textEmpty : null);
        } catch (error) {
            if (!request.signal.aborted) {
                this.render([]);
                this.showMessage(error.message);
            }
        } finally {
            if (this.request === request || this.request === null) {
                this.list.removeAttribute('aria-busy');
            }
        }
    }

    clearResults() {
        const label = this.element.dataset.textClear;

        return label && this.select.value ? [{value: '', label, clear: true}] : [];
    }

    reset() {
        this.clear();
        Object.values(this.fill).forEach((id) => {
            const field = document.getElementById(id);

            if (field) {
                field.value = '';
                field.dispatchEvent(new Event('change', { bubbles: true }));
            }
        });
        this.select.dispatchEvent(new Event('change', { bubbles: true }));
        this.close();
    }

    render(results) {
        this.results = new Map(results.map((result) => [result.value, result]));
        this.options = results.map((result, index) => this.createOption(result, index));
        this.list.replaceChildren(...this.options);
        this.sync();
        this.setActive(this.options[0] ?? null);
    }

    createOption(result, index) {
        const option = this.template.content.firstElementChild.cloneNode(true);

        option.id = `${this.list.id}_${index}`;
        option.dataset.searchSelectOption = result.value;
        option.querySelector(RemoteSelect.LABEL_SELECTOR).textContent = result.label;
        option.querySelector(RemoteSelect.HINT_SELECTOR).textContent = result.hint ?? '';

        if (result.clear) {
            option.classList.add(RemoteSelect.CLEAR_CLASS);
            option.querySelector(RemoteSelect.ICON_SELECTOR).replaceWith(this.element.querySelector(RemoteSelect.CLEAR_ICON_SELECTOR).content.cloneNode(true));
        }

        return option;
    }

    showMessage(message) {
        this.empty.textContent = message ?? '';
        this.empty.hidden = !message;
    }

    choose(option) {
        const result = this.results.get(option?.dataset.searchSelectOption);

        if (!result) {
            return;
        }

        if (result.clear) {
            this.reset();

            return;
        }

        this.value.textContent = result.name ?? result.label;
        this.value.classList.remove(SearchSelect.PLACEHOLDER_CLASS);

        Object.entries(this.fill).forEach(([key, id]) => {
            const field = document.getElementById(id);

            if (field) {
                field.value = result[key] ?? '';
                field.dispatchEvent(new Event('change', { bubbles: true }));
            }
        });

        super.choose(option);
    }
}

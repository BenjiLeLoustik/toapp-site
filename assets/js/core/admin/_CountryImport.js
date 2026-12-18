import Request, { RequestError } from '@helper/Request';
import Text from '@helper/Text';

export default class CountryImport {
    static SELECTOR = '[data-component="country-import"]';
    static FORM_SELECTOR = '[data-import-form]';
    static CELL_SELECTOR = '[data-import-cell]';

    static instances = new WeakMap();

    static mount(root = document) {
        return [...root.querySelectorAll(CountryImport.SELECTOR)].map((element) => (
            CountryImport.instances.get(element) ?? new CountryImport(element)
        ));
    }

    constructor(element) {
        this.element = element;
        this.allButton = element.querySelector('[data-import-all]');
        this.panel = element.querySelector('[data-import-panel]');
        this.title = element.querySelector('[data-import-title]');
        this.counter = element.querySelector('[data-import-counter]');
        this.bar = element.querySelector('[data-import-bar]');
        this.status = element.querySelector('[data-import-status]');
        this.errors = element.querySelector('[data-import-errors]');
        this.stopButton = element.querySelector('[data-import-stop]');
        this.running = false;
        this.stopped = false;

        CountryImport.instances.set(element, this);

        element.addEventListener('submit', (event) => this.onSubmit(event));
        this.allButton?.addEventListener('click', () => this.run(this.targets()));
        this.stopButton.addEventListener('click', () => this.stop());
        window.addEventListener('beforeunload', (event) => {
            if (this.running) {
                event.preventDefault();
            }
        });
        this.refresh();
    }

    cells() {
        return [...this.element.querySelectorAll(CountryImport.CELL_SELECTOR)];
    }

    pending() {
        return this.cells().filter((cell) => cell.querySelector('[data-pending="true"]'));
    }

    targets() {
        const pending = this.pending();

        return pending.length > 0 ? pending : this.cells();
    }

    onSubmit(event) {
        const form = event.target.closest(CountryImport.FORM_SELECTOR);

        if (!form) {
            return;
        }

        event.preventDefault();
        this.run([form.closest(CountryImport.CELL_SELECTOR)]);
    }

    stop() {
        this.stopped = true;
        this.stopButton.disabled = true;
        this.say('stopping');
    }

    async run(cells) {
        if (this.running || cells.length === 0) {
            return;
        }

        let done = 0;
        let failed = 0;

        this.running = true;
        this.stopped = false;
        this.errors.replaceChildren();
        this.panel.hidden = false;
        this.stopButton.hidden = cells.length < 2;
        this.stopButton.disabled = false;
        this.lock(true);

        for (const [index, cell] of cells.entries()) {
            if (this.stopped) {
                break;
            }

            this.title.textContent = cell.dataset.name;
            this.counter.textContent = cells.length > 1 ? `${index + 1} / ${cells.length}` : '';

            try {
                await this.import(cell, (percent) => this.advance((index + percent / 100) / cells.length));
                done++;
            } catch (error) {
                failed++;
                this.fail(cell.dataset.name, error);
            }

            this.advance((index + 1) / cells.length);
        }

        this.running = false;
        this.lock(false);
        this.stopButton.hidden = true;
        this.counter.textContent = '';
        this.title.textContent = Text.get(this.stopped ? 'stopped' : (failed > 0 ? 'failed' : 'finished'), {}, this.element);
        this.say('summary', {done, total: cells.length});
        this.refresh();
    }

    async import(cell, onProgress) {
        const form = cell.querySelector(CountryImport.FORM_SELECTOR);
        let highest = 0;
        let result = null;

        onProgress(0);

        await Request.stream(form.action, new FormData(form), (message) => {
            if (message.error) {
                throw new RequestError(message.error, 0, message);
            }

            if (message.stage) {
                highest = Math.max(highest, message.percent);
                this.say(message.stage);
                onProgress(highest);
            }

            result = message.html ?? result;
        });

        if (result === null) {
            throw new Error(Text.get('interrupted', {}, this.element));
        }

        cell.innerHTML = result;
        this.lock(true);
    }

    advance(ratio) {
        this.bar.value = Math.round(ratio * 100);
    }

    say(key, parameters = {}) {
        this.status.textContent = Text.get(key, parameters, this.element);
    }

    fail(name, error) {
        const item = document.createElement('li');

        item.textContent = `${name} : ${error.message}`;

        if (error.data?.detail) {
            const detail = document.createElement('code');

            detail.textContent = error.data.detail;
            item.append(detail);
        }

        this.errors.append(item);
    }

    lock(locked) {
        this.element.querySelectorAll('[data-import-button]').forEach((button) => {
            button.disabled = locked;
        });
    }

    refresh() {
        const count = this.pending().length;
        const label = this.allButton?.querySelector('[data-import-all-label]');

        if (label) {
            label.textContent = Text.get(count > 0 ? 'download_all' : 'update_all', {count}, this.element);
        }
    }
}

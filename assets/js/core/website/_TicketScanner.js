import NumberFormat from '@helper/NumberFormat';

export default class TicketScanner {
    static SELECTOR = '[data-component="ticket-scanner"]';
    static READER_TAG = 'neo-qr-reader';
    static FORMAT = 'qr_code';
    static MANUAL_SOURCE = 'manual';
    static MAX_ENTRIES = 6;
    static RESET_DELAY = 6000;
    static HOLD_DELAY = 5000;
    static ICON_SELECTOR = '.scanner-result__icon';
    static DEFAULT_ICON = 'refused';

    static instances = new WeakMap();

    static mount(root = document) {
        return [...root.querySelectorAll(TicketScanner.SELECTOR)].map((element) => (
            TicketScanner.instances.get(element) ?? new TicketScanner(element)
        ));
    }

    constructor(element) {
        this.element = element;
        this.reader = element.querySelector(TicketScanner.READER_TAG);
        this.notice = this.find('notice');
        this.startButton = this.find('start');
        this.torchButton = this.find('torch');
        this.result = this.find('result');
        this.title = this.find('title');
        this.message = this.find('message');
        this.count = this.find('count');
        this.bar = this.find('bar');
        this.entries = this.find('entries');
        this.empty = this.find('empty');
        this.template = this.find('template');
        this.form = this.find('form');
        this.resetTimer = null;
        this.held = { content: null, at: 0 };
        this.ready = { title: this.title?.textContent, message: this.message?.textContent };

        TicketScanner.instances.set(element, this);

        if (!this.reader) {
            return;
        }

        this.startButton.addEventListener('click', () => this.start());
        this.find('stop').addEventListener('click', () => this.stop());
        this.torchButton.addEventListener('click', () => this.reader.toggleTorch());
        this.form.addEventListener('submit', (event) => this.onSubmit(event));
        this.reader.addEventListener('qr-scan', (event) => this.onScan(event));
        this.reader.addEventListener('qr-result', (event) => this.onResult(event.detail));
        this.reader.addEventListener('qr-error', (event) => this.onError(event.detail));

        customElements.whenDefined(TicketScanner.READER_TAG).then(() => this.start());
    }

    find(name) {
        return this.element.querySelector(`[data-scanner-${name}]`);
    }

    async start() {
        this.setCamera('loading');

        if (!await this.prepareDetector()) {
            this.setCamera('unsupported');

            return;
        }

        await this.reader.start();
        this.setCamera(this.reader.stream ? 'live' : 'denied');
        this.torchButton.hidden = this.reader.torchButton?.hidden ?? true;
    }

    stop() {
        this.reader.stop();
        this.setCamera('off');
        this.startButton.focus();
    }

    async prepareDetector() {
        if (await TicketScanner.supportsQrCodes(window.BarcodeDetector)) {
            return true;
        }

        try {
            const { BarcodeDetector } = await import(this.element.dataset.detector);

            window.BarcodeDetector = BarcodeDetector;

            return await TicketScanner.supportsQrCodes(BarcodeDetector);
        } catch {
            return false;
        }
    }

    static async supportsQrCodes(detector) {
        try {
            return (await detector.getSupportedFormats()).includes(TicketScanner.FORMAT);
        } catch {
            return false;
        }
    }

    setCamera(state) {
        this.element.dataset.camera = state;
        this.notice.textContent = this.notice.dataset[state] ?? '';
    }

    onSubmit(event) {
        event.preventDefault();

        const input = this.form.elements.code;
        const code = input.value.trim();

        if (code === '') {
            input.focus();

            return;
        }

        this.reader.submit(code, TicketScanner.MANUAL_SOURCE);
    }

    onScan(event) {
        const { content, source } = event.detail;

        if (source === TicketScanner.MANUAL_SOURCE) {
            return;
        }

        const now = Date.now();

        if (content === this.held.content && now - this.held.at < TicketScanner.HOLD_DELAY) {
            event.preventDefault();
        }

        this.held = { content, at: now };
    }

    onResult({ result, source }) {
        if (!result.state) {
            this.showError();

            return;
        }

        this.show(result.state, result.title, result.message);
        this.updateProgress(result);

        if (result.valid) {
            this.addEntry(result);
        }

        if (source === TicketScanner.MANUAL_SOURCE) {
            if (result.valid) {
                this.form.reset();
            }

            this.form.elements.code.focus();
        }
    }

    onError({ content }) {
        if (content !== undefined) {
            this.showError();
        }
    }

    showError() {
        this.held = { content: null, at: 0 };
        this.show('error', this.result.dataset.errorTitle, this.result.dataset.errorMessage);
    }

    icon(state) {
        return this.element.querySelector(`[data-scanner-icon="${state}"]`)?.content.cloneNode(true) ?? null;
    }

    show(state, title, message) {
        window.clearTimeout(this.resetTimer);

        this.result.dataset.state = state;
        this.title.textContent = title;
        this.message.textContent = message;
        this.result.querySelector(TicketScanner.ICON_SELECTOR).replaceChildren(this.icon(state) ?? this.icon(TicketScanner.DEFAULT_ICON));

        if (state !== 'ready') {
            this.resetTimer = window.setTimeout(() => this.show('ready', this.ready.title, this.ready.message), TicketScanner.RESET_DELAY);
        }
    }

    updateProgress({ checkedIn, expected }) {
        if (checkedIn === undefined || expected === undefined) {
            return;
        }

        this.count.textContent = NumberFormat.compact(checkedIn);
        this.bar.style.width = `${expected > 0 ? Math.round((checkedIn / expected) * 100) : 0}%`;
    }

    addEntry({ name, ticket, time }) {
        const entry = this.template.content.firstElementChild.cloneNode(true);

        Object.entries({ name, ticket, time }).forEach(([key, value]) => {
            entry.querySelector(`[data-entry-${key}]`).textContent = value;
        });

        this.entries.prepend(entry);
        [...this.entries.children].slice(TicketScanner.MAX_ENTRIES).forEach((child) => child.remove());
        this.empty.hidden = true;
    }
}

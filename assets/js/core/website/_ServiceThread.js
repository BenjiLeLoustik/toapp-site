export default class ServiceThread {
    static SELECTOR = '[data-component="service-thread"]';
    static LIST_SELECTOR = '[data-thread-list]';
    static NOTICE_SELECTOR = '[data-thread-notice]';
    static FORM_SELECTOR = '[data-thread-form]';
    static INTERVAL = 15000;

    static instances = new WeakMap();

    static mount(root = document) {
        return [...root.querySelectorAll(ServiceThread.SELECTOR)].map((element) => (
            ServiceThread.instances.get(element) ?? new ServiceThread(element)
        ));
    }

    constructor(element) {
        this.element = element;
        this.list = element.querySelector(ServiceThread.LIST_SELECTOR);
        this.notice = element.querySelector(ServiceThread.NOTICE_SELECTOR);
        this.form = element.querySelector(ServiceThread.FORM_SELECTOR);
        this.loading = false;

        ServiceThread.instances.set(element, this);

        if (!this.list) {
            return;
        }

        this.scroll();
        this.form?.addEventListener('submit', (event) => this.submit(event));
        this.form?.addEventListener('keydown', (event) => this.shortcut(event));

        if (element.dataset.live === 'true') {
            this.timer = window.setInterval(() => this.refresh(), ServiceThread.INTERVAL);
        }
    }

    scroll() {
        this.list.scrollTop = this.list.scrollHeight;
    }

    submit(event) {
        if (this.form.dataset.sending === 'true') {
            event.preventDefault();

            return;
        }

        this.form.dataset.sending = 'true';
    }

    shortcut(event) {
        if (event.key === 'Enter' && (event.ctrlKey || event.metaKey)) {
            event.preventDefault();
            this.form.requestSubmit();
        }
    }

    async refresh() {
        if (!this.element.isConnected) {
            window.clearInterval(this.timer);

            return;
        }

        if (this.loading || document.hidden) {
            return;
        }

        this.loading = true;

        try {
            const response = await fetch(this.element.dataset.url, {
                credentials: 'same-origin',
                headers: {Accept: 'text/html'},
            });

            if (!response.ok || response.redirected) {
                return;
            }

            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            this.update(page.querySelector(ServiceThread.SELECTOR));
        } catch {
            return;
        } finally {
            this.loading = false;
        }
    }

    update(source) {
        const list = source?.querySelector(ServiceThread.LIST_SELECTOR);

        if (!list) {
            return;
        }

        if (this.notice && source.dataset.state !== this.element.dataset.state) {
            this.notice.hidden = false;
        }

        if (list.dataset.last === this.list.dataset.last) {
            return;
        }

        const following = this.list.scrollHeight - this.list.scrollTop - this.list.clientHeight < 80;

        this.list.innerHTML = list.innerHTML;
        this.list.dataset.last = list.dataset.last;

        if (following) {
            this.scroll();
        }
    }
}

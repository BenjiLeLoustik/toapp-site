import LucideIcon from '@helper/LucideIcon';
import Modal from '@core/shared/Modal';
import SearchSelect from '@core/shared/SearchSelect';

export default class TaskBoard {
    static SELECTOR = '[data-component="task-board"]';
    static OPEN_SELECTOR = '[data-task-open]';
    static DIALOG_SELECTOR = '[data-task-dialog]';
    static CONTENT_SELECTOR = '[data-task-content]';
    static LOADING_SELECTOR = '[data-task-loading]';
    static THREAD_SELECTOR = '[data-task-thread]';
    static TITLE_SELECTOR = '[data-task-title]';
    static AUTOOPEN_ATTRIBUTE = 'data-task-autoopen';
    static PARAMETER = 'task';
    static BACK_PARAMETER = '_back';

    static instances = new WeakMap();

    static mount(root = document) {
        return [...root.querySelectorAll(TaskBoard.SELECTOR)].map((element) => (
            TaskBoard.instances.get(element) ?? new TaskBoard(element)
        ));
    }

    constructor(element) {
        this.element = element;
        this.dialog = document.querySelector(TaskBoard.DIALOG_SELECTOR);
        this.content = this.dialog?.querySelector(TaskBoard.CONTENT_SELECTOR);
        this.loading = this.dialog?.querySelector(TaskBoard.LOADING_SELECTOR);
        this.back = element.dataset.back ?? '';
        this.controller = null;

        TaskBoard.instances.set(element, this);

        if (!this.dialog || !this.content) {
            return;
        }

        element.addEventListener('click', (event) => this.onClick(event));
        this.dialog.addEventListener('close', () => this.onClose());
        this.dialog.addEventListener('keydown', (event) => this.onTitleKeydown(event));
        this.dialog.addEventListener('input', (event) => this.onTitleInput(event));
        window.addEventListener('popstate', () => this.onPopState());

        if (this.dialog.hasAttribute(TaskBoard.AUTOOPEN_ATTRIBUTE)) {
            this.show();
            this.resizeTitle();
            this.scrollThread();
        }
    }

    modal() {
        return Modal.instances.get(this.dialog) ?? Modal.mount(this.dialog.parentElement).find((modal) => modal.dialog === this.dialog);
    }

    show() {
        this.modal()?.open();
    }

    onClick(event) {
        const link = event.target.closest(TaskBoard.OPEN_SELECTOR);

        if (!link || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }

        event.preventDefault();
        this.load(link.dataset.taskOpen, link.href, true);
    }

    async load(url, href, push) {
        this.controller?.abort();
        this.controller = new AbortController();
        this.content.replaceChildren();
        this.loading.hidden = false;
        this.show();

        const target = new URL(url, window.location.origin);
        target.searchParams.set(TaskBoard.BACK_PARAMETER, this.back);

        try {
            const response = await fetch(target, {
                headers: {'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html'},
                credentials: 'same-origin',
                signal: this.controller.signal,
            });

            if (!response.ok) {
                throw new Error(String(response.status));
            }

            this.content.innerHTML = await response.text();
            this.hydrate();

            if (push) {
                window.history.pushState({task: true}, '', href);
            }
        } catch (error) {
            if (error.name !== 'AbortError') {
                window.location.assign(href);
            }
        } finally {
            this.loading.hidden = true;
        }
    }

    hydrate() {
        LucideIcon.render(this.content);
        Modal.mount(this.content);
        SearchSelect.mount(this.content);
        this.resizeTitle();
        this.scrollThread();
    }

    onTitleKeydown(event) {
        if (event.key !== 'Enter' || event.isComposing || !event.target.matches(TaskBoard.TITLE_SELECTOR)) {
            return;
        }

        event.preventDefault();
        event.target.form?.requestSubmit();
    }

    onTitleInput(event) {
        if (!event.target.matches(TaskBoard.TITLE_SELECTOR)) {
            return;
        }

        if (/[\r\n]/.test(event.target.value)) {
            event.target.value = event.target.value.replace(/[\r\n]+/g, ' ');
        }

        this.resizeTitle();
    }

    resizeTitle() {
        const title = this.content.querySelector(TaskBoard.TITLE_SELECTOR);

        if (!title || CSS.supports('field-sizing', 'content')) {
            return;
        }

        title.style.height = 'auto';
        title.style.height = `${title.scrollHeight}px`;
    }

    scrollThread() {
        const thread = this.content.querySelector(TaskBoard.THREAD_SELECTOR);

        if (thread) {
            thread.scrollTop = thread.scrollHeight;
        }
    }

    onClose() {
        this.controller?.abort();

        const url = new URL(window.location.href);

        if (url.searchParams.has(TaskBoard.PARAMETER)) {
            url.searchParams.delete(TaskBoard.PARAMETER);
            window.history.replaceState({}, '', url);
        }
    }

    onPopState() {
        const url = new URL(window.location.href);
        const id = url.searchParams.get(TaskBoard.PARAMETER);

        if (!id) {
            if (this.dialog.open) {
                this.dialog.close();
            }

            return;
        }

        const link = this.element.querySelector(`${TaskBoard.OPEN_SELECTOR}[href*="task=${CSS.escape(id)}"]`);

        if (link) {
            this.load(link.dataset.taskOpen, url.href, false);
        }
    }
}

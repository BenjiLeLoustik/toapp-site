export default class Modal {
    static SELECTOR = '[data-component="modal"]';
    static OPEN_SELECTOR = '[data-modal-open]';
    static CLOSE_SELECTOR = '[data-modal-close]';
    static SEARCH_SELECTOR = '[data-modal-search]';
    static ITEM_SELECTOR = '[data-modal-item]';
    static EMPTY_SELECTOR = '[data-modal-empty]';

    static instances = new WeakMap();
    static bound = false;

    static mount(root = document) {
        Modal.bindTriggers();

        return [...root.querySelectorAll(Modal.SELECTOR)].map((element) => (
            Modal.instances.get(element) ?? new Modal(element)
        ));
    }

    static bindTriggers() {
        if (Modal.bound) {
            return;
        }

        Modal.bound = true;

        document.addEventListener('click', (event) => {
            const trigger = event.target.closest(Modal.OPEN_SELECTOR);
            const dialog = trigger ? document.getElementById(trigger.dataset.modalOpen) : null;
            const modal = dialog ? Modal.instances.get(dialog) : null;

            if (!modal) {
                return;
            }

            event.preventDefault();
            modal.open(trigger);
        });
    }

    static normalize(value) {
        return String(value).normalize('NFD').replace(/\p{Diacritic}/gu, '').toLowerCase().trim();
    }

    constructor(dialog) {
        this.dialog = dialog;
        this.trigger = null;
        this.search = dialog.querySelector(Modal.SEARCH_SELECTOR);
        this.empty = dialog.querySelector(Modal.EMPTY_SELECTOR);

        Modal.instances.set(dialog, this);

        dialog.addEventListener('click', (event) => this.onClick(event));
        dialog.addEventListener('close', () => this.onClose());
        this.search?.addEventListener('input', () => this.filter());

        if (dialog.dataset.modalAuto !== undefined) {
            this.open();
        }
    }

    open(trigger = null) {
        if (this.dialog.open) {
            return;
        }

        this.trigger = trigger;
        this.trigger?.setAttribute('aria-expanded', 'true');
        this.fill(trigger?.dataset.modalField, trigger?.dataset.modalValue ?? '');
        this.dialog.showModal();
    }

    fill(name, value) {
        const field = name ? this.dialog.querySelector(`[data-modal-fill="${name}"]`) : null;

        if (field) {
            field.value = value;
        }
    }

    close() {
        if (this.dialog.open) {
            this.dialog.close();
        }
    }

    onClick(event) {
        if (event.target === this.dialog || event.target.closest(Modal.CLOSE_SELECTOR)) {
            this.close();
        }
    }

    onClose() {
        if (this.search) {
            this.search.value = '';
            this.filter();
        }

        this.trigger?.setAttribute('aria-expanded', 'false');
        this.trigger?.focus();
        this.trigger = null;
    }

    filter() {
        const query = Modal.normalize(this.search.value);
        let visible = 0;

        this.dialog.querySelectorAll(Modal.ITEM_SELECTOR).forEach((item) => {
            const match = query === '' || Modal.normalize(item.dataset.search ?? item.textContent).includes(query);

            item.hidden = !match;
            visible += match ? 1 : 0;
        });

        if (this.empty) {
            this.empty.hidden = visible > 0;
        }
    }
}

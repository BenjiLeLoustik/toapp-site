export default class Dropdown {
    static SELECTOR = '[data-component="dropdown"]';
    static TOGGLE_SELECTOR = '[data-dropdown-toggle]';
    static MENU_SELECTOR = '[data-dropdown-menu]';
    static CLOSE_SELECTOR = '[data-dropdown-close]';
    static ITEM_SELECTOR = 'a[href], button:not([disabled])';

    static instances = new WeakMap();

    static mount(root = document) {
        return [...root.querySelectorAll(Dropdown.SELECTOR)].map((element) => (
            Dropdown.instances.get(element) ?? new Dropdown(element)
        ));
    }

    constructor(element) {
        this.element = element;
        this.toggleButton = element.querySelector(Dropdown.TOGGLE_SELECTOR);
        this.menu = element.querySelector(Dropdown.MENU_SELECTOR);

        Dropdown.instances.set(element, this);

        if (!this.toggleButton || !this.menu) {
            return;
        }

        this.toggleButton.addEventListener('click', () => this.toggle());
        this.toggleButton.addEventListener('keydown', (event) => this.onToggleKeydown(event));
        this.menu.addEventListener('keydown', (event) => this.onMenuKeydown(event));
        this.menu.addEventListener('click', (event) => this.onMenuClick(event));
        document.addEventListener('click', (event) => this.onDocumentClick(event));
        document.addEventListener('keydown', (event) => this.onDocumentKeydown(event));
    }

    isOpen() {
        return this.toggleButton.getAttribute('aria-expanded') === 'true';
    }

    toggle() {
        this.setOpen(!this.isOpen());
    }

    open() {
        this.setOpen(true);
    }

    close() {
        this.setOpen(false);
    }

    setOpen(open) {
        if (open) {
            Dropdown.closeOthers(this);
        }

        this.toggleButton.setAttribute('aria-expanded', String(open));
        this.menu.hidden = !open;
    }

    items() {
        return [...this.menu.querySelectorAll(Dropdown.ITEM_SELECTOR)].filter((item) => item.getClientRects().length > 0);
    }

    focusItem(index) {
        const items = this.items();

        if (items.length === 0) {
            return;
        }

        items[(index + items.length) % items.length].focus();
    }

    onToggleKeydown(event) {
        if (event.key !== 'ArrowDown' && event.key !== 'ArrowUp') {
            return;
        }

        event.preventDefault();
        this.open();
        this.focusItem(event.key === 'ArrowDown' ? 0 : -1);
    }

    onMenuKeydown(event) {
        const items = this.items();
        const index = items.indexOf(document.activeElement);
        const moves = {
            ArrowDown: index + 1,
            ArrowUp: index - 1,
            Home: 0,
            End: -1,
        };

        if (!(event.key in moves)) {
            return;
        }

        event.preventDefault();
        this.focusItem(moves[event.key]);
    }

    onMenuClick(event) {
        if (event.target.closest(Dropdown.CLOSE_SELECTOR)) {
            this.close();
            this.toggleButton.focus();

            return;
        }

        if (event.target.closest('a[href]')) {
            this.close();
        }
    }

    onDocumentClick(event) {
        if (this.isOpen() && !this.element.contains(event.target)) {
            this.close();
        }
    }

    onDocumentKeydown(event) {
        if (event.key === 'Escape' && this.isOpen()) {
            this.close();
            this.toggleButton.focus();
        }
    }

    static closeOthers(current) {
        document.querySelectorAll(Dropdown.SELECTOR).forEach((element) => {
            const instance = Dropdown.instances.get(element);

            if (instance && instance !== current && instance.isOpen()) {
                instance.close();
            }
        });
    }
}

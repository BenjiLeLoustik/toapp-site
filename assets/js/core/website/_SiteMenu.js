export default class SiteMenu {
    static SELECTOR = '[data-component="site-menu"]';
    static OPEN_CLASS = 'is-menu-open';
    static DESKTOP_QUERY = '(min-width: 64rem)';

    static instances = new WeakMap();

    static mount(root = document) {
        return [...root.querySelectorAll(SiteMenu.SELECTOR)].map((element) => (
            SiteMenu.instances.get(element) ?? new SiteMenu(element)
        ));
    }

    constructor(button) {
        this.button = button;
        this.panel = document.getElementById(button.getAttribute('aria-controls'));
        this.desktop = window.matchMedia(SiteMenu.DESKTOP_QUERY);

        SiteMenu.instances.set(button, this);

        if (!this.panel) {
            return;
        }

        button.addEventListener('click', () => this.toggle());
        this.panel.addEventListener('click', (event) => this.onPanelClick(event));
        document.addEventListener('click', (event) => this.onDocumentClick(event));
        document.addEventListener('keydown', (event) => this.onKeydown(event));
        this.desktop.addEventListener('change', (event) => this.onBreakpoint(event));
    }

    isOpen() {
        return this.button.getAttribute('aria-expanded') === 'true';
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
        this.button.setAttribute('aria-expanded', String(open));
        this.button.setAttribute('aria-label', open ? this.button.dataset.labelClose : this.button.dataset.labelOpen);
        this.panel.hidden = !open;
        document.documentElement.classList.toggle(SiteMenu.OPEN_CLASS, open);
    }

    onPanelClick(event) {
        if (event.target.closest('a[href]')) {
            this.close();
        }
    }

    onDocumentClick(event) {
        if (this.isOpen() && !this.button.contains(event.target) && !this.panel.contains(event.target)) {
            this.close();
        }
    }

    onKeydown(event) {
        if (event.key === 'Escape' && this.isOpen()) {
            this.close();
            this.button.focus();
        }
    }

    onBreakpoint(event) {
        if (event.matches && this.isOpen()) {
            this.close();
        }
    }
}

export default class AdminSidebar {
    static SELECTOR = '[data-component="admin-sidebar"]';
    static STORAGE_KEY = 'admin-sidebar';
    static SCROLL_KEY = 'admin-sidebar-scroll';
    static OPEN_CLASS = 'is-sidebar-open';
    static DESKTOP_QUERY = '(min-width: 64rem)';

    static instances = new WeakMap();

    static mount(root = document) {
        return [...root.querySelectorAll(AdminSidebar.SELECTOR)].map((element) => (
            AdminSidebar.instances.get(element) ?? new AdminSidebar(element)
        ));
    }

    constructor(sidebar) {
        this.sidebar = sidebar;
        this.root = document.documentElement;
        this.nav = sidebar.querySelector('[data-sidebar-nav]');
        this.button = sidebar.querySelector('[data-sidebar-toggle]');
        this.desktop = window.matchMedia(AdminSidebar.DESKTOP_QUERY);

        AdminSidebar.instances.set(sidebar, this);

        window.addEventListener('pagehide', () => this.remember());

        if (!this.button) {
            return;
        }

        this.button.addEventListener('click', () => this.toggle());
        document.addEventListener('keydown', (event) => this.onKeydown(event));
        document.addEventListener('click', (event) => this.onDocumentClick(event));
        this.desktop.addEventListener('change', () => this.close());

        this.sync();
    }

    remember() {
        if (this.nav && this.desktop.matches) {
            sessionStorage.setItem(AdminSidebar.SCROLL_KEY, String(Math.round(this.nav.scrollTop)));
        }
    }

    isOpen() {
        return this.root.classList.contains(AdminSidebar.OPEN_CLASS);
    }

    isExpanded() {
        return this.desktop.matches ? this.root.dataset.sidebar !== 'collapsed' : this.isOpen();
    }

    toggle() {
        if (this.desktop.matches) {
            const state = this.isExpanded() ? 'collapsed' : 'expanded';

            this.root.dataset.sidebar = state;
            localStorage.setItem(AdminSidebar.STORAGE_KEY, state);
        } else {
            this.root.classList.toggle(AdminSidebar.OPEN_CLASS);
            this.center();
        }

        this.sync();
    }

    center() {
        const current = this.nav?.querySelector('[aria-current="page"]');

        if (!this.isOpen() || !current) {
            return;
        }

        this.nav.scrollTop = current.offsetTop - (this.nav.clientHeight - current.offsetHeight) / 2;
    }

    close() {
        this.root.classList.remove(AdminSidebar.OPEN_CLASS);
        this.sync();
    }

    sync() {
        const expanded = this.isExpanded();

        this.button.setAttribute('aria-expanded', String(expanded));
        this.button.setAttribute('aria-label', expanded ? this.button.dataset.labelCollapse : this.button.dataset.labelExpand);
    }

    onKeydown(event) {
        if (event.key === 'Escape' && this.isOpen()) {
            this.close();
            this.button.focus();
        }
    }

    onDocumentClick(event) {
        if (this.isOpen() && !this.sidebar.contains(event.target)) {
            this.close();
        }
    }
}

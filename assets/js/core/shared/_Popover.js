export default class Popover {
    static SELECTOR = '[data-component="popover"]';
    static TOGGLE_SELECTOR = '[popovertarget]';
    static PANEL_SELECTOR = '[popover]';
    static GAP = 8;

    static instances = new WeakMap();

    static mount(root = document) {
        return [...root.querySelectorAll(Popover.SELECTOR)].map((element) => (
            Popover.instances.get(element) ?? new Popover(element)
        ));
    }

    constructor(element) {
        this.button = element.querySelector(Popover.TOGGLE_SELECTOR);
        this.panel = element.querySelector(Popover.PANEL_SELECTOR);
        this.onScroll = (event) => {
            if (!this.panel.contains(event.target)) {
                this.follow();
            }
        };
        this.onResize = () => this.follow();

        Popover.instances.set(element, this);

        this.panel.addEventListener('toggle', (event) => this.onToggle(event.newState === 'open'));
    }

    onToggle(open) {
        this.button.setAttribute('aria-expanded', String(open));

        if (open) {
            this.place();
            window.addEventListener('scroll', this.onScroll, {capture: true, passive: true});
            window.addEventListener('resize', this.onResize);
        } else {
            window.removeEventListener('scroll', this.onScroll, {capture: true});
            window.removeEventListener('resize', this.onResize);
        }
    }

    follow() {
        const anchor = this.button.getBoundingClientRect();

        if (anchor.bottom < 0 || anchor.top > window.innerHeight) {
            this.panel.hidePopover();
        } else {
            this.place();
        }
    }

    place() {
        const anchor = this.button.getBoundingClientRect();
        const {offsetWidth: width, offsetHeight: height} = this.panel;
        const right = document.documentElement.clientWidth - width - Popover.GAP;
        const start = getComputedStyle(this.button).direction === 'rtl' ? anchor.right - width : anchor.left;
        const below = anchor.bottom + Popover.GAP;
        const above = anchor.top - Popover.GAP - height;
        const top = below + height > window.innerHeight && above >= 0 ? above : below;

        this.panel.style.left = `${Math.max(Popover.GAP, Math.min(start, right))}px`;
        this.panel.style.top = `${Math.max(Popover.GAP, Math.min(top, window.innerHeight - height - Popover.GAP))}px`;
    }
}

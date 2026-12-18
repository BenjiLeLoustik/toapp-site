import Request from '@helper/Request';
import Text from '@helper/Text';

export default class Sortable {
    static SELECTOR = '[data-component="sortable"]';
    static ITEM_SELECTOR = '[data-sortable-item]';
    static HANDLE_SELECTOR = '[data-sortable-handle]';
    static DRAGGING_CLASS = 'is-dragging';
    static ERROR_CLASS = 'is-error';
    static SAVE_DELAY = 500;

    static instances = new WeakMap();

    static mount(root = document) {
        return [...root.querySelectorAll(Sortable.SELECTOR)].map((element) => (
            Sortable.instances.get(element) ?? new Sortable(element)
        ));
    }

    constructor(element) {
        this.element = element;
        this.status = element.querySelector('[data-sortable-status]');
        this.dragged = null;
        this.pointer = null;
        this.start = [];
        this.timer = null;
        this.saving = false;
        this.saved = this.items();

        Sortable.instances.set(element, this);

        element.addEventListener('pointerdown', (event) => this.onPointerDown(event));
        element.addEventListener('keydown', (event) => this.onKeydown(event));
        document.addEventListener('pointermove', (event) => this.onPointerMove(event));
        document.addEventListener('pointerup', (event) => this.onPointerEnd(event, false));
        document.addEventListener('pointercancel', (event) => this.onPointerEnd(event, true));
        document.addEventListener('keydown', (event) => this.onEscape(event));
        window.addEventListener('beforeunload', (event) => {
            if (this.timer || this.saving) {
                event.preventDefault();
            }
        });
    }

    items() {
        return [...this.element.querySelectorAll(Sortable.ITEM_SELECTOR)];
    }

    visibleItems() {
        return this.items().filter((item) => !item.hidden);
    }

    isSame(first, second) {
        return first.length === second.length && first.every((item, index) => item === second[index]);
    }

    onPointerDown(event) {
        const handle = event.target.closest(Sortable.HANDLE_SELECTOR);

        if (!handle || event.button !== 0 || this.dragged) {
            return;
        }

        event.preventDefault();
        handle.focus({preventScroll: true});
        this.dragged = handle.closest(Sortable.ITEM_SELECTOR);
        this.pointer = event.pointerId;
        this.start = this.items();
        this.dragged.classList.add(Sortable.DRAGGING_CLASS);
    }

    onPointerMove(event) {
        if (!this.dragged || event.pointerId !== this.pointer) {
            return;
        }

        event.preventDefault();

        const items = this.visibleItems();
        const index = items.indexOf(this.dragged);
        const before = items.slice(0, index).find((item) => event.clientY < this.middle(item));
        const after = items.slice(index + 1).findLast((item) => event.clientY > this.middle(item));

        if (before ?? after) {
            this.move(this.dragged, before ?? after);
            this.dragged.scrollIntoView({block: 'nearest'});
        }
    }

    onPointerEnd(event, cancelled) {
        if (this.dragged && event.pointerId === this.pointer) {
            this.drop(cancelled);
        }
    }

    onEscape(event) {
        if (this.dragged && event.key === 'Escape') {
            event.preventDefault();
            this.drop(true);
        }
    }

    onKeydown(event) {
        const handle = event.target.closest(Sortable.HANDLE_SELECTOR);
        const step = {ArrowUp: -1, ArrowDown: 1}[event.key];

        if (!handle || !step || this.dragged) {
            return;
        }

        event.preventDefault();

        const item = handle.closest(Sortable.ITEM_SELECTOR);
        const items = this.visibleItems();
        const target = items[items.indexOf(item) + step];

        if (target) {
            this.move(item, target);
            item.scrollIntoView({block: 'nearest'});
            this.schedule(item);
        }
    }

    middle(item) {
        const box = item.getBoundingClientRect();

        return box.top + box.height / 2;
    }

    move(item, target) {
        const items = this.items();
        const from = items.indexOf(item);
        const to = items.indexOf(target);

        if (to < from) {
            item.after(...items.slice(to, from));
        } else {
            item.before(...items.slice(from + 1, to + 1));
        }
    }

    drop(cancelled) {
        const item = this.dragged;

        item.classList.remove(Sortable.DRAGGING_CLASS);
        this.dragged = null;
        this.pointer = null;

        if (cancelled) {
            this.arrange(this.start);
        } else if (!this.isSame(this.items(), this.start)) {
            this.schedule(item);
        }
    }

    arrange(items) {
        items[0]?.parentElement.append(...items);
    }

    schedule(item) {
        const items = this.items();

        this.say('moved', {name: item.dataset.name, position: items.indexOf(item) + 1, total: items.length});
        window.clearTimeout(this.timer);
        this.timer = window.setTimeout(() => this.save(), Sortable.SAVE_DELAY);
    }

    async save() {
        this.timer = null;

        if (this.saving) {
            return;
        }

        if (this.dragged) {
            this.timer = window.setTimeout(() => this.save(), Sortable.SAVE_DELAY);

            return;
        }

        const items = this.items();

        if (this.isSame(items, this.saved)) {
            return;
        }

        this.saving = true;

        try {
            await Request.post(this.element.dataset.url, {ids: items.map((item) => Number(item.dataset.sortableItem))});
            this.saved = items;
            this.say('saved');
        } catch (error) {
            window.clearTimeout(this.timer);
            this.timer = null;

            if (this.dragged) {
                this.drop(true);
            }

            this.arrange(this.saved);
            this.say('failed', {message: error.message}, true);
        } finally {
            this.saving = false;
        }

        if (!this.timer && !this.dragged && !this.isSame(this.items(), this.saved)) {
            this.save();
        }
    }

    say(key, parameters = {}, failed = false) {
        this.status.textContent = Text.get(`sortable.${key}`, parameters, this.element);
        this.status.classList.toggle(Sortable.ERROR_CLASS, failed);
    }
}

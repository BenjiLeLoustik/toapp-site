export default class TablePager {
    static SELECTOR = '[data-component="table-pager"]';
    static ITEM_SELECTOR = '[data-list-item]';

    static instances = new WeakMap();

    static mount(root = document) {
        return [...root.querySelectorAll(TablePager.SELECTOR)].map((element) => (
            TablePager.instances.get(element) ?? new TablePager(element)
        ));
    }

    static links(current, count) {
        const links = [];
        let previous = 0;

        for (let number = 1; number <= count; number += 1) {
            if (number !== 1 && number !== count && Math.abs(number - current) > 1) {
                continue;
            }

            if (number - previous > 1) {
                links.push(null);
            }

            links.push(number);
            previous = number;
        }

        return links;
    }

    constructor(element) {
        this.element = element;
        this.list = element.dataset.list ? document.querySelector(element.dataset.list) : null;
        this.size = Number(element.dataset.size) || 25;
        this.page = 1;
        this.summary = element.querySelector('[data-pager-summary]');
        this.nav = element.querySelector('[data-pager-nav]');
        this.pages = element.querySelector('[data-pager-pages]');
        this.previous = element.querySelector('[data-pager-previous]');
        this.next = element.querySelector('[data-pager-next]');
        this.select = element.querySelector('[data-pager-size]');
        this.linkTemplate = element.querySelector('template[data-pager-link]');
        this.gapTemplate = element.querySelector('template[data-pager-gap]');

        TablePager.instances.set(element, this);

        if (!this.list) {
            return;
        }

        this.previous?.addEventListener('click', () => this.go(this.page - 1));
        this.next?.addEventListener('click', () => this.go(this.page + 1));
        this.select?.addEventListener('change', () => {
            this.size = Number(this.select.value) || this.size;
            this.page = 1;
            this.render();
        });
        this.list.addEventListener('list-filter:change', () => {
            this.page = 1;
            this.render();
        });

        this.render();
    }

    items() {
        const marked = [...this.list.querySelectorAll(TablePager.ITEM_SELECTOR)];

        return marked.length > 0 ? marked : [...this.list.querySelectorAll('tbody > tr')];
    }

    go(number) {
        this.page = number;
        this.render();
        this.list.scrollIntoView({block: 'nearest', behavior: 'smooth'});
    }

    render() {
        const matched = this.items().filter((item) => !item.hasAttribute('data-filtered-out'));
        const total = matched.length;
        const count = Math.max(1, Math.ceil(total / this.size));

        this.page = Math.min(Math.max(1, this.page), count);

        const from = (this.page - 1) * this.size;
        const to = Math.min(total, from + this.size);

        matched.forEach((item, index) => {
            item.hidden = index < from || index >= to;
        });

        this.element.hidden = total === 0;

        if (this.summary) {
            this.summary.textContent = (this.element.dataset.summary ?? '')
                .replace('__from__', String(total === 0 ? 0 : from + 1))
                .replace('__to__', String(to))
                .replace('__total__', String(total));
        }

        if (this.nav) {
            this.nav.hidden = count <= 1;
        }

        if (this.previous) {
            this.previous.disabled = this.page <= 1;
        }

        if (this.next) {
            this.next.disabled = this.page >= count;
        }

        this.renderPages(count);
    }

    renderPages(count) {
        if (!this.pages || !this.linkTemplate || !this.gapTemplate) {
            return;
        }

        this.pages.replaceChildren(...TablePager.links(this.page, count).map((number) => {
            if (number === null) {
                return this.gapTemplate.content.firstElementChild.cloneNode(true);
            }

            const link = this.linkTemplate.content.firstElementChild.cloneNode(true);

            link.textContent = String(number);
            link.setAttribute('aria-label', (this.element.dataset.pageLabel ?? '').replace('__page__', String(number)));

            if (number === this.page) {
                link.classList.add('is-current');
                link.setAttribute('aria-current', 'page');
            } else {
                link.addEventListener('click', () => this.go(number));
            }

            return link;
        }));
    }
}

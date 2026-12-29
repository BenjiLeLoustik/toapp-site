import Icon from '@helper/Icon';
import LucideIcon from '@helper/LucideIcon';
import Text from '@helper/Text';
import ListFilter from '@core/shared/ListFilter';
import SearchSelect from '@core/shared/SearchSelect';

export default class IconPicker extends SearchSelect {
    static SELECTOR = '[data-component="icon-picker"]';
    static PREVIEW_SELECTOR = '[data-icon-picker-preview]';
    static STATUS_SELECTOR = '[data-icon-picker-status]';
    static ITEM_SELECTOR = '[data-collection-item]';
    static TARGET_SELECTOR = '[data-icon-picker-target]';
    static PACKS_SELECTOR = '[data-icon-picker-packs]';
    static PACK_SELECTOR = '[data-icon-picker-pack]';
    static CURRENT_SELECTOR = '[data-icon-picker-current]';
    static SEARCH_DELAY = 200;
    static LIMIT = 50;
    static MIN_KEYWORD_LENGTH = 3;
    static SUGGESTIONS = [
        'music', 'mic', 'headphones', 'guitar', 'drum', 'piano', 'disc-3', 'party-popper', 'martini', 'wine',
        'beer', 'coffee', 'utensils', 'pizza', 'cake', 'theater', 'drama', 'clapperboard', 'film', 'camera',
        'palette', 'brush', 'book-open', 'graduation-cap', 'presentation', 'briefcase', 'handshake', 'users', 'heart', 'baby',
        'trophy', 'volleyball', 'dumbbell', 'bike', 'footprints', 'mountain', 'tent', 'trees', 'flower', 'sun',
        'waves', 'ship', 'gamepad-2', 'dices', 'puzzle', 'shopping-bag', 'store', 'sparkles', 'star', 'tag',
    ];

    static names = null;
    static listening = false;

    static mount(root = document) {
        if (!IconPicker.listening) {
            IconPicker.listening = true;
            document.addEventListener('collection:change', (event) => IconPicker.mount(event.target));
        }

        return [...root.querySelectorAll(IconPicker.SELECTOR)].map((element) => (
            SearchSelect.instances.get(element) ?? new IconPicker(element)
        ));
    }

    enhance() {
        const label = this.select.labels?.[0];

        if (label) {
            label.id ||= `${this.select.id}_label`;
            label.htmlFor = this.toggleButton.id;
            this.toggleButton.setAttribute('aria-labelledby', `${label.id} ${this.value.id}`);
        }

        this.preview = this.element.querySelector(IconPicker.PREVIEW_SELECTOR);
        this.status = this.element.querySelector(IconPicker.STATUS_SELECTOR);
        this.target = this.element.closest(IconPicker.ITEM_SELECTOR)?.querySelector(IconPicker.TARGET_SELECTOR) ?? null;
        this.packs = this.element.querySelector(IconPicker.PACKS_SELECTOR);
        this.pack = this.element.querySelector(IconPicker.PACK_SELECTOR);
        this.keywords = IconPicker.parse(this.element.dataset.keywords ?? '');
        this.select.value ||= this.element.dataset.default ?? '';
        this.select.hidden = this.select.closest('details') === null;
        this.toggleButton.hidden = false;
        this.searchTimer = null;
        this.searchId = 0;
        this.select.addEventListener('input', () => this.sync());
        this.remember();
        this.pack.addEventListener('input', (event) => event.stopPropagation());
        this.pack.addEventListener('change', (event) => this.onPackChange(event));
        Icon.load(this.element.dataset.iconsUrl).then(() => this.onLoad());
    }

    remember() {
        const current = this.element.querySelector(IconPicker.CURRENT_SELECTOR);

        if (current) {
            Icon.remember(this.select.value.trim(), current.innerHTML.trim());
        }
    }

    onLoad() {
        this.pack.replaceChildren(...Icon.packs.map((pack) => new Option(pack.label, pack.name)));
        this.packs.hidden = Icon.packs.length < 2;
        this.choosePack();
        this.sync();

        if (this.isOpen()) {
            this.filter();
        }
    }

    onPackChange(event) {
        event.stopPropagation();
        this.input.value = '';
        this.filter();
        this.input.focus({ preventScroll: true });
    }

    choosePack() {
        const pack = Icon.pack(this.select.value.trim());
        const available = [...this.pack.options].some((option) => option.value === pack);

        this.pack.value = available ? pack : this.pack.options[0]?.value ?? '';
    }

    setOpen(open) {
        if (open) {
            this.choosePack();
        }

        super.setOpen(open);
    }

    sync() {
        const value = this.select.value.trim();
        const icon = value.startsWith('<') ? null : Icon.create(value);

        this.preview.replaceChildren(...(icon ? [icon] : []));

        if (icon) {
            this.target?.replaceChildren(icon.cloneNode(true));
        }

        this.value.textContent = this.label(value);
        this.value.classList.toggle(SearchSelect.PLACEHOLDER_CLASS, value === '');
        this.options.forEach((option) => option.setAttribute('aria-selected', String(this.isSelected(option))));
    }

    label(value) {
        if (value === '') {
            return Text.get('icon.placeholder', {}, this.element);
        }

        return value.startsWith('<') ? Text.get('icon.custom', {}, this.element) : Icon.find(value)?.label ?? value;
    }

    filter() {
        const query = ListFilter.normalize(this.input.value);

        window.clearTimeout(this.searchTimer);
        this.searchId += 1;

        if (this.pack.value !== '' && this.pack.value !== Icon.LUCIDE) {
            this.searchTimer = window.setTimeout(() => this.request(this.pack.value, query), query === '' ? 0 : IconPicker.SEARCH_DELAY);

            return;
        }

        const names = query === '' ? this.suggestions() : this.search(query);

        this.show(names, query, query === '' ? 0 : names.length);
    }

    async request(pack, query) {
        const id = this.searchId;
        const words = query.split(/[\s-]+/).filter(Boolean).map((word) => (
            [...new Set(this.terms(word).map(({term}) => term))].join('|')
        ));

        try {
            const { total, icons } = await Icon.search(pack, words.join(' '));

            if (id === this.searchId) {
                this.show(icons.map((icon) => icon.value), query, total);
            }
        } catch {
            if (id === this.searchId) {
                this.show([], query, 0);
            }
        }
    }

    show(names, query, total) {
        this.options = names.slice(0, IconPicker.LIMIT).map((name) => this.createOption(name, this.label(name), Icon.create(name)));
        this.options.forEach((option, index) => { option.id = `${this.list.id}_${index}`; });
        this.list.replaceChildren(...this.options);
        this.list.scrollTop = 0;
        this.empty.hidden = this.options.length > 0;
        this.status.hidden = total <= IconPicker.LIMIT;
        this.status.textContent = Text.get('icon.limited', {count: IconPicker.LIMIT, total}, this.element);
        this.setActive((query === '' ? this.options.find((option) => this.isSelected(option)) : null) ?? this.options[0] ?? null);
    }

    suggestions() {
        const names = [this.select.value.trim(), ...IconPicker.SUGGESTIONS];

        return LucideIcon.unique(names.filter((name) => this.isAvailable(name))).slice(0, IconPicker.LIMIT);
    }

    search(query) {
        const groups = query.split(/[\s-]+/).filter(Boolean).map((word) => this.terms(word));
        const names = IconPicker.all()
            .filter((name) => this.isAvailable(name))
            .map((name) => ({name, rank: Math.max(...groups.map((terms) => IconPicker.rank(name, terms)))}))
            .filter(({rank}) => rank < Infinity)
            .sort((first, second) => first.rank - second.rank || first.name.length - second.name.length || first.name.localeCompare(second.name))
            .map(({name}) => name);

        return LucideIcon.unique(names);
    }

    terms(word) {
        const terms = [{term: word, cost: 0}];

        if (word.length < IconPicker.MIN_KEYWORD_LENGTH) {
            return terms;
        }

        this.keywords.filter(([keyword]) => keyword.startsWith(word)).forEach(([keyword, names]) => {
            names.forEach((term, index) => terms.push({term, cost: (keyword === word ? 1 : 3) + index / 100}));
        });

        return terms;
    }

    isAvailable(name) {
        return name !== '' && Icon.pack(name) === Icon.LUCIDE && LucideIcon.has(name);
    }

    createOption(value, title, icon) {
        const option = document.createElement('li');

        option.className = 'icon-picker__option';
        option.title = title;
        option.dataset.searchSelectOption = value;
        option.setAttribute('role', 'option');
        option.setAttribute('aria-label', title);
        option.setAttribute('aria-selected', String(this.isSelected(option)));
        option.append(icon);

        return option;
    }

    columns() {
        const top = this.options[0]?.offsetTop;

        return Math.max(1, this.options.filter((option) => option.offsetTop === top).length);
    }

    go(step) {
        const index = this.options.indexOf(this.active) + step;

        if (index >= 0 && index < this.options.length) {
            this.setActive(this.options[index]);
        }
    }

    onListKeydown(event) {
        const sign = getComputedStyle(this.list).direction === 'rtl' ? -1 : 1;
        const steps = {
            ArrowLeft: -sign,
            ArrowRight: sign,
            ArrowUp: -this.columns(),
            ArrowDown: this.columns(),
        };

        if (event.isComposing || !(event.key in steps)) {
            super.onListKeydown(event);

            return;
        }

        event.preventDefault();
        event.stopPropagation();
        this.go(steps[event.key]);
    }

    static all() {
        IconPicker.names ??= LucideIcon.names();

        return IconPicker.names;
    }

    static rank(name, terms) {
        const words = name.split('-');

        return Math.min(...terms.map(({term, cost}) => {
            if (name === term) {
                return cost;
            }

            if (words.includes(term)) {
                return cost + 1;
            }

            return cost + (words.some((word) => word.startsWith(term)) ? 2 : (name.includes(term) ? 3 : Infinity));
        }));
    }

    static parse(source) {
        return source.split(';').map((entry) => {
            const [keywords, names = ''] = entry.split(':');

            return keywords.split(',').map((keyword) => [ListFilter.normalize(keyword), names.trim().split(/\s+/).filter(Boolean)]);
        }).flat().filter(([keyword, names]) => keyword !== '' && names.length > 0);
    }
}

import LucideIcon from '@helper/LucideIcon';

export default class Icon {
    static LUCIDE = 'lucide';
    static SEPARATOR = ':';

    static packs = [];
    static library = new Map();
    static loading = null;
    static url = '';

    static load(url) {
        Icon.url = url;
        Icon.loading ??= Icon.fetch(url);

        return Icon.loading;
    }

    static async fetch(url) {
        try {
            const response = await fetch(url, {headers: {Accept: 'application/json'}});

            if (!response.ok) {
                return;
            }

            const { packs } = await response.json();

            Icon.packs = packs;
        } catch {
            Icon.packs = [];
        }
    }

    static async search(pack, query) {
        const response = await fetch(`${Icon.url}/${pack}?${new URLSearchParams({q: query})}`, {headers: {Accept: 'application/json'}});

        if (!response.ok) {
            return { total: 0, icons: [] };
        }

        const result = await response.json();

        result.icons.forEach((icon) => Icon.library.set(icon.value, icon));

        return result;
    }

    static remember(reference, svg) {
        const name = reference.split(Icon.SEPARATOR).pop().replaceAll('-', ' ');

        if (!Icon.library.has(reference)) {
            Icon.library.set(reference, {value: reference, label: name.charAt(0).toUpperCase() + name.slice(1), svg});
        }
    }

    static pack(reference) {
        return reference.includes(Icon.SEPARATOR) ? reference.split(Icon.SEPARATOR, 1)[0] : Icon.LUCIDE;
    }

    static find(reference) {
        return Icon.library.get(reference) ?? null;
    }

    static create(reference) {
        if (reference === '') {
            return null;
        }

        if (Icon.pack(reference) === Icon.LUCIDE) {
            return LucideIcon.create(reference);
        }

        const icon = Icon.find(reference);

        if (!icon) {
            return null;
        }

        const template = document.createElement('template');

        template.innerHTML = icon.svg;

        return template.content.firstElementChild;
    }
}

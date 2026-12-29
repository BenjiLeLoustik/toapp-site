import LucideIcon from '@helper/LucideIcon';

export default class Icon {
    static LUCIDE = 'lucide';
    static SEPARATOR = ':';

    static packs = [];
    static library = new Map();
    static loading = null;

    static load(url) {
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
            packs.forEach((pack) => pack.icons.forEach((icon) => Icon.library.set(icon.value, icon)));
        } catch {
            Icon.packs = [];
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

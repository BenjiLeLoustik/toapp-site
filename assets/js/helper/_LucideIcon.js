import { createElement, icons } from 'lucide';

export default class LucideIcon {
    static ATTRIBUTE = 'data-lucide';
    static SELECTOR = '[data-lucide]:not(svg)';
    static CLASS = 'lucide';

    static observer = null;

    static has (name) {
        return Object.hasOwn(icons, LucideIcon.pascal(name));
    }

    static create(name, attributes = {}) {
        const node = icons[LucideIcon.pascal(name)];

        if (!node) {
            return null;
        }

        const {
            class: className = '',
            ...rest
        } = attributes;

        const accessible = ['aria-label', 'aria-labelledby', 'title', 'role'].some((attribute) => Object.hasOwn(rest, attribute));

        return createElement(node, {
            ...(accessible ? {} : {'aria-hidden': 'true'}),
            ...rest,
            [LucideIcon.ATTRIBUTE]: name,
            class: LucideIcon.classes(name, className)
        });
    }

    static replace(element) {
        const name = element.getAttribute(LucideIcon.ATTRIBUTE);
        const icon = name ? LucideIcon.create(name, LucideIcon.attributes(element)) : null;

        if (icon) {
            element.replaceWith(icon);
        }

        return icon;
    }

    static change(element, name) {
        const {
            class: className = '',
            ...attributes
        } = LucideIcon.attributes(element);

        const previous = element.getAttribute(LucideIcon.ATTRIBUTE);
        const classes = className.split(/\s+/).filter((value) => value !== LucideIcon.CLASS && value !== `${LucideIcon.CLASS}-${previous}`).join(' ');
        const icon = LucideIcon.create(name, {
                ...attributes,
                class: classes
            });

        if (icon) {
            element.replaceWith(icon);
        }

        return icon;
    }

    static render(root = document) {
        if (root instanceof Element && root.matches(LucideIcon.SELECTOR)) {
            LucideIcon.replace(root);

            return;
        }

        root.querySelectorAll(LucideIcon.SELECTOR).forEach((element) => LucideIcon.replace(element));
    }

    static observe(root = document.body) {
        if (LucideIcon.observer) {
            return;
        }

        LucideIcon.observer = new MutationObserver((records) => {
            records.forEach((record) => record.addedNodes.forEach((node) => {
                if (node instanceof Element) {
                    LucideIcon.render(node);
                }
            }));
        });

        LucideIcon.observer.observe(root, {
            childList: true,
            subtree: true
        });
    }

    static disconnect() {
        LucideIcon.observer?.disconnect();
        LucideIcon.observer = null;
    }

    static attributes(element) {
        return Object.fromEntries([...element.attributes].map((attribute) => [attribute.name, attribute.value]));
    }

    static classes(name, className = '') {
        return [
            ...new Set([LucideIcon.CLASS, `${LucideIcon.CLASS}-${name}`,
            ...String(className).split(/\s+/)])
        ].filter(Boolean).join(' ');
    }

    static names() {
        return Object.keys(icons).map((key) => LucideIcon.kebab(key)).filter((name) => LucideIcon.has(name));
    }

    static unique(names) {
        const drawings = new Set();

        return names.filter((name) => {
            const drawing = JSON.stringify(icons[LucideIcon.pascal(name)]);

            return !drawings.has(drawing) && drawings.add(drawing);
        });
    }

    static kebab(name) {
        return String(name)
            .replace(/(?<=.)(?=[A-Z])/g, '-')
            .replace(/(?<=[a-z])(?<!\dx)(?=\d)/gi, '-')
            .toLowerCase();
    }

    static pascal(name) {
        return String(name).replace(/(^|[-_\s]+)(\w)/g, (match, separator, letter) => letter.toUpperCase());
    }
}
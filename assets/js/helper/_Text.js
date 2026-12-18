import NumberFormat from '@helper/NumberFormat';

export default class Text {
    static ATTRIBUTE = 'data-texts';
    static KEY_ATTRIBUTE = 'data-text';
    static PARAMETERS_ATTRIBUTE = 'data-text-parameters';

    static cache = new WeakMap();

    static get(key, parameters = {}, element = document.body) {
        let current = element instanceof Element ? element.closest(`[${Text.ATTRIBUTE}]`) : null;

        while (current) {
            const texts = Text.read(current);

            if (Object.hasOwn(texts, key)) {
                return Text.format(texts[key], parameters);
            }

            current = current.parentElement?.closest(`[${Text.ATTRIBUTE}]`) ?? null;
        }

        return key;
    }

    static has(key, element = document.body) {
        return Text.get(key, {}, element) !== key;
    }

    static format(message, parameters = {}) {
        return String(message).replace(/\{(\w+)\}/g, (match, name) => (
            Object.hasOwn(parameters, name)
                ? (typeof parameters[name] === 'number' ? NumberFormat.compact(parameters[name]) : String(parameters[name]))
                : match
        ));
    }

    static set(target, key, parameters = {}) {
        target.textContent = Text.get(key, parameters, target);

        return target;
    }

    static render(root = document) {
        const targets = [...root.querySelectorAll(`[${Text.KEY_ATTRIBUTE}]`)];

        if (root instanceof Element && root.hasAttribute(Text.KEY_ATTRIBUTE)) {
            targets.unshift(root);
        }

        targets.forEach((target) => {
            Text.set(target, target.getAttribute(Text.KEY_ATTRIBUTE), Text.parse(target.getAttribute(Text.PARAMETERS_ATTRIBUTE)));
        });
    }

    static read(element) {
        const source = element.getAttribute(Text.ATTRIBUTE) ?? '';
        const cached = Text.cache.get(element);

        if (cached?.source === source) {
            return cached.texts;
        }

        const texts = Text.parse(source);
        Text.cache.set(element, {source, texts});

        return texts;
    }

    static parse(json) {
        if (!json) {
            return {};
        }

        try {
            const value = JSON.parse(json);

            return value !== null && typeof value === 'object' ? value : {};
        } catch {
            return {};
        }
    }
}
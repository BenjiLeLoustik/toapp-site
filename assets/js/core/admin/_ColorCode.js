export default class ColorCode {
    static INPUT_SELECTOR = '[data-color-code]';
    static PREVIEW_SELECTOR = '[data-color-code-preview]';
    static PATTERN = /^#?([0-9a-f]{3}|[0-9a-f]{6})$/i;
    static PROPERTY = '--swatch';
    static EMPTY_CLASS = 'is-empty';

    static bound = false;

    static mount(root = document) {
        if (!ColorCode.bound) {
            ColorCode.bound = true;
            document.addEventListener('input', (event) => ColorCode.onInput(event));
            document.addEventListener('change', (event) => ColorCode.onChange(event));
        }

        root.querySelectorAll(ColorCode.INPUT_SELECTOR).forEach((input) => ColorCode.refresh(input));

        return [];
    }

    static onInput(event) {
        if (event.target.matches?.(ColorCode.INPUT_SELECTOR)) {
            ColorCode.refresh(event.target);
        }
    }

    static onChange(event) {
        if (!event.target.matches?.(ColorCode.INPUT_SELECTOR)) {
            return;
        }

        event.target.value = ColorCode.normalize(event.target.value) ?? event.target.value.trim();
        ColorCode.refresh(event.target);
    }

    static refresh(input) {
        const preview = input.parentElement?.querySelector(ColorCode.PREVIEW_SELECTOR);
        const color = ColorCode.normalize(input.value);

        if (!preview || (color === null && input.value.trim() !== '')) {
            return;
        }

        preview.classList.toggle(ColorCode.EMPTY_CLASS, color === null);
        preview.style.setProperty(ColorCode.PROPERTY, color ?? 'transparent');
    }

    static normalize(value) {
        const match = ColorCode.PATTERN.exec(value.trim());

        if (!match) {
            return null;
        }

        const code = match[1].length === 3 ? [...match[1]].map((part) => part + part).join('') : match[1];

        return `#${code.toUpperCase()}`;
    }
}

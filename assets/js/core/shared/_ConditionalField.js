export default class ConditionalField {
    static SELECTOR = '[data-condition]';
    static CHECKED = 'checked';
    static UNCHECKED = 'unchecked';
    static FILLED = 'filled';

    static bound = false;

    static mount(root = document) {
        ConditionalField.bind();
        ConditionalField.refresh(root);

        return [];
    }

    static bind() {
        if (ConditionalField.bound) {
            return;
        }

        ConditionalField.bound = true;

        document.addEventListener('change', () => ConditionalField.refresh(document));
        document.addEventListener('collection:change', () => ConditionalField.refresh(document));
    }

    static refresh(root = document) {
        root.querySelectorAll(ConditionalField.SELECTOR).forEach((element) => {
            element.hidden = !ConditionalField.matches(element);
        });
    }

    static matches(element) {
        const scope = element.closest('form') ?? document;
        const fields = [...scope.querySelectorAll(`[name="${CSS.escape(element.dataset.condition)}"]`)];
        const expected = (element.dataset.conditionValue ?? ConditionalField.CHECKED).split(' ');

        if (fields.length === 0) {
            return true;
        }

        return fields.some((field) => {
            const value = ConditionalField.value(field);

            return expected.includes(value) || (expected.includes(ConditionalField.FILLED) && Boolean(value));
        });
    }

    static value(field) {
        if (field.type === 'checkbox') {
            return field.checked ? ConditionalField.CHECKED : ConditionalField.UNCHECKED;
        }

        if (field.type === 'radio') {
            return field.checked ? field.value : null;
        }

        return field.value;
    }
}

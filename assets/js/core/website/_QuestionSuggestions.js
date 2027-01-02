import Collection from '@core/shared/Collection';

export default class QuestionSuggestions {
    static SELECTOR = '[data-component="question-suggestions"]';
    static BUTTON_SELECTOR = '[data-question-suggestion]';
    static TEXT_SELECTOR = '[data-question-text]';
    static ANSWER_SELECTOR = '[data-question-answer]';

    static instances = new WeakMap();

    static mount(root = document) {
        return [...root.querySelectorAll(QuestionSuggestions.SELECTOR)].map((element) => (
            QuestionSuggestions.instances.get(element) ?? new QuestionSuggestions(element)
        ));
    }

    constructor(element) {
        this.element = element;
        this.container = element.closest(Collection.SELECTOR);
        this.buttons = [...element.querySelectorAll(QuestionSuggestions.BUTTON_SELECTOR)];

        QuestionSuggestions.instances.set(element, this);

        if (!this.container) {
            return;
        }

        this.buttons.forEach((button) => button.addEventListener('click', () => this.choose(button)));
        this.container.addEventListener('collection:change', () => this.update());
        this.container.addEventListener('input', () => this.update());
        this.update();
    }

    fields() {
        return [...this.container.querySelectorAll(QuestionSuggestions.TEXT_SELECTOR)];
    }

    choose(button) {
        const collection = Collection.instances.get(this.container);
        const known = new Set(this.fields());

        collection?.add();

        const field = this.fields().find((candidate) => !known.has(candidate));

        if (!field) {
            return;
        }

        field.value = button.textContent.trim();
        field.dispatchEvent(new Event('input', {bubbles: true}));
        field.closest(Collection.ITEM_SELECTOR).querySelector(QuestionSuggestions.ANSWER_SELECTOR)?.focus();
    }

    update() {
        const used = new Set(this.fields().map((field) => field.value.trim()));

        this.buttons.forEach((button) => {
            button.hidden = used.has(button.textContent.trim());
        });
        this.element.hidden = this.buttons.every((button) => button.hidden);
    }
}

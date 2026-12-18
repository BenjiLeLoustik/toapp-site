export default class ModalSteps {
    static SELECTOR = '[data-modal-steps]';
    static PANEL_SELECTOR = '[data-modal-step]';
    static VISIBLE_SELECTOR = '[data-modal-step-visible]';
    static NEXT_SELECTOR = '[data-modal-step-next]';
    static PREVIOUS_SELECTOR = '[data-modal-step-previous]';
    static FIELD_SELECTOR = 'input, select, textarea';
    static FOCUS_SELECTOR = 'input:not([type="hidden"]), select, textarea, button, a[href]';

    static instances = new WeakMap();

    static mount(root = document) {
        return [...root.querySelectorAll(ModalSteps.SELECTOR)].map((element) => (
            ModalSteps.instances.get(element) ?? new ModalSteps(element)
        ));
    }

    constructor(dialog) {
        this.dialog = dialog;
        this.panels = [...dialog.querySelectorAll(ModalSteps.PANEL_SELECTOR)];
        this.visibles = [...dialog.querySelectorAll(ModalSteps.VISIBLE_SELECTOR)];
        this.index = 0;

        ModalSteps.instances.set(dialog, this);

        dialog.addEventListener('click', (event) => this.onClick(event));
        dialog.addEventListener('close', () => this.reset());
        this.show(0, false);
    }

    current() {
        return this.panels[this.index];
    }

    show(index, focus = true) {
        this.index = Math.max(0, Math.min(this.panels.length - 1, index));

        const step = this.current()?.dataset.modalStep;

        this.panels.forEach((panel, position) => {
            panel.hidden = position !== this.index;
        });

        this.visibles.forEach((element) => {
            element.hidden = element.dataset.modalStepVisible !== step;
        });

        if (focus) {
            this.current()?.querySelector(ModalSteps.FOCUS_SELECTOR)?.focus();
        }
    }

    isValid() {
        const fields = [...(this.current()?.querySelectorAll(ModalSteps.FIELD_SELECTOR) ?? [])];
        const invalid = fields.find((field) => !field.checkValidity());

        invalid?.reportValidity();

        return !invalid;
    }

    next() {
        if (this.isValid()) {
            this.show(this.index + 1);
        }
    }

    previous() {
        this.show(this.index - 1);
    }

    reset() {
        this.dialog.querySelectorAll('form').forEach((form) => form.reset());
        this.show(0, false);
    }

    onClick(event) {
        if (event.target.closest(ModalSteps.NEXT_SELECTOR)) {
            this.next();

            return;
        }

        if (event.target.closest(ModalSteps.PREVIOUS_SELECTOR)) {
            this.previous();
        }
    }
}

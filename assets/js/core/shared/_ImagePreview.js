export default class ImagePreview {
    static SELECTOR = '[data-component="image-preview"]';
    static INPUT_SELECTOR = '[data-image-preview-input]';
    static IMAGE_SELECTOR = '[data-image-preview-image]';
    static PLACEHOLDER_SELECTOR = '[data-image-preview-placeholder]';
    static CHANGE_SELECTOR = '[data-image-preview-change]';
    static NAME_SELECTOR = '[data-image-preview-name]';
    static DROPPING_CLASS = 'is-dropping';

    static instances = new WeakMap();

    static mount(root = document) {
        return [...root.querySelectorAll(ImagePreview.SELECTOR)].map((element) => (
            ImagePreview.instances.get(element) ?? new ImagePreview(element)
        ));
    }

    constructor(element) {
        this.element = element;
        this.input = element.querySelector(ImagePreview.INPUT_SELECTOR);
        this.image = element.querySelector(ImagePreview.IMAGE_SELECTOR);
        this.placeholder = element.querySelector(ImagePreview.PLACEHOLDER_SELECTOR);
        this.change = element.querySelector(ImagePreview.CHANGE_SELECTOR);
        this.name = element.querySelector(ImagePreview.NAME_SELECTOR);
        this.url = null;

        ImagePreview.instances.set(element, this);

        this.input?.addEventListener('change', () => this.preview());
        element.addEventListener('dragover', (event) => this.onDragOver(event));
        element.addEventListener('dragleave', (event) => this.onDragLeave(event));
        element.addEventListener('drop', (event) => this.onDrop(event));
    }

    onDragOver(event) {
        if (this.input && event.dataTransfer?.types.includes('Files')) {
            event.preventDefault();
            this.element.classList.add(ImagePreview.DROPPING_CLASS);
        }
    }

    onDragLeave(event) {
        if (!this.element.contains(event.relatedTarget)) {
            this.element.classList.remove(ImagePreview.DROPPING_CLASS);
        }
    }

    onDrop(event) {
        if (!this.input || !event.dataTransfer?.types.includes('Files')) {
            return;
        }

        event.preventDefault();
        this.element.classList.remove(ImagePreview.DROPPING_CLASS);

        const file = [...event.dataTransfer.files].find((item) => item.type.startsWith('image/'));

        if (!file) {
            return;
        }

        const transfer = new DataTransfer();

        transfer.items.add(file);
        this.input.files = transfer.files;
        this.input.dispatchEvent(new Event('change', {bubbles: true}));
    }

    preview() {
        const file = this.input.files?.[0];

        if (!file || !file.type.startsWith('image/') || !this.image) {
            return;
        }

        if (this.url) {
            URL.revokeObjectURL(this.url);
        }

        this.url = URL.createObjectURL(file);
        this.image.src = this.url;
        this.image.hidden = false;

        if (this.placeholder) {
            this.placeholder.hidden = true;
        }

        if (this.change) {
            this.change.hidden = false;
        }

        if (this.name) {
            this.name.textContent = file.name;
        }
    }
}

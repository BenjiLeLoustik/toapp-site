export default class PhotoUpload {
    static SELECTOR = '[data-component="photo-upload"]';
    static INPUT_SELECTOR = '[data-photo-upload-input]';
    static ZONE_SELECTOR = '[data-photo-upload-zone]';
    static PENDING_SELECTOR = '[data-photo-upload-pending]';
    static LIST_SELECTOR = '[data-photo-upload-list]';
    static TEMPLATE_SELECTOR = '[data-photo-upload-template]';
    static COUNT_SELECTOR = '[data-photo-upload-count]';
    static CLEAR_SELECTOR = '[data-photo-upload-clear]';
    static IMAGE_SELECTOR = '[data-photo-upload-image]';
    static REMOVE_SELECTOR = '[data-photo-upload-remove]';
    static DROPPING_CLASS = 'is-dropping';

    static instances = new WeakMap();

    static mount(root = document) {
        return [...root.querySelectorAll(PhotoUpload.SELECTOR)].map((element) => (
            PhotoUpload.instances.get(element) ?? new PhotoUpload(element)
        ));
    }

    constructor(element) {
        this.element = element;
        this.input = element.querySelector(PhotoUpload.INPUT_SELECTOR);
        this.zone = element.querySelector(PhotoUpload.ZONE_SELECTOR);
        this.pending = element.querySelector(PhotoUpload.PENDING_SELECTOR);
        this.list = element.querySelector(PhotoUpload.LIST_SELECTOR);
        this.template = element.querySelector(PhotoUpload.TEMPLATE_SELECTOR);
        this.count = element.querySelector(PhotoUpload.COUNT_SELECTOR);
        this.max = Number.parseInt(element.dataset.max ?? '0', 10) || Infinity;
        this.files = [];
        this.urls = [];

        PhotoUpload.instances.set(element, this);

        this.input?.addEventListener('change', () => this.add([...this.input.files]));
        element.querySelector(PhotoUpload.CLEAR_SELECTOR)?.addEventListener('click', () => this.clear());
        this.list?.addEventListener('click', (event) => this.onRemove(event));
        this.zone?.addEventListener('dragover', (event) => this.onDragOver(event));
        this.zone?.addEventListener('dragleave', (event) => this.onDragLeave(event));
        this.zone?.addEventListener('drop', (event) => this.onDrop(event));
    }

    add(files) {
        const images = files.filter((file) => file.type.startsWith('image/'));
        const known = new Set(this.files.map((file) => this.key(file)));

        images.forEach((file) => {
            if (!known.has(this.key(file)) && this.files.length < this.max) {
                this.files.push(file);
                known.add(this.key(file));
            }
        });

        this.render();
    }

    clear() {
        this.files = [];
        this.render();
    }

    onRemove(event) {
        const button = event.target.closest(PhotoUpload.REMOVE_SELECTOR);

        if (!button) {
            return;
        }

        this.files.splice(Number.parseInt(button.dataset.index, 10), 1);
        this.render();
    }

    onDragOver(event) {
        if (event.dataTransfer?.types.includes('Files')) {
            event.preventDefault();
            this.zone.classList.add(PhotoUpload.DROPPING_CLASS);
        }
    }

    onDragLeave(event) {
        if (!this.zone.contains(event.relatedTarget)) {
            this.zone.classList.remove(PhotoUpload.DROPPING_CLASS);
        }
    }

    onDrop(event) {
        if (!event.dataTransfer?.types.includes('Files')) {
            return;
        }

        event.preventDefault();
        this.zone.classList.remove(PhotoUpload.DROPPING_CLASS);
        this.add([...event.dataTransfer.files]);
    }

    render() {
        const transfer = new DataTransfer();

        this.files.forEach((file) => transfer.items.add(file));
        this.input.files = transfer.files;

        this.urls.forEach((url) => URL.revokeObjectURL(url));
        this.urls = this.files.map((file) => URL.createObjectURL(file));
        this.list.replaceChildren(...this.files.map((file, index) => this.item(index)));

        if (this.count) {
            const label = this.files.length > 1 ? this.element.dataset.labelOther : this.element.dataset.labelOne;

            this.count.textContent = (label ?? '').replace('{count}', String(this.files.length));
        }

        this.pending.hidden = this.files.length === 0;
    }

    item(index) {
        const fragment = this.template.content.cloneNode(true);
        const image = fragment.querySelector(PhotoUpload.IMAGE_SELECTOR);
        const remove = fragment.querySelector(PhotoUpload.REMOVE_SELECTOR);

        image.src = this.urls[index];
        remove.dataset.index = String(index);

        return fragment;
    }

    key(file) {
        return `${file.name}:${file.size}:${file.lastModified}`;
    }
}

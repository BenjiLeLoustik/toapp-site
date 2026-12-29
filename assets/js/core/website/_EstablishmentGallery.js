export default class EstablishmentGallery {
    static SELECTOR = '[data-component="establishment-gallery"]';
    static ITEM_SELECTOR = '[data-gallery-index]';

    static instances = new WeakMap();

    static mount(root = document) {
        return [...root.querySelectorAll(EstablishmentGallery.SELECTOR)].map((element) => (
            EstablishmentGallery.instances.get(element) ?? new EstablishmentGallery(element)
        ));
    }

    constructor(element) {
        this.element = element;
        this.photos = EstablishmentGallery.parse(element.dataset.photos);
        this.index = 0;
        this.dialog = null;

        EstablishmentGallery.instances.set(element, this);

        if (this.photos.length === 0) {
            return;
        }

        element.addEventListener('click', (event) => {
            const item = event.target.closest(EstablishmentGallery.ITEM_SELECTOR);

            if (item && element.contains(item)) {
                this.open(Number(item.dataset.galleryIndex) || 0);
            }
        });
    }

    static parse(value) {
        try {
            const photos = JSON.parse(value ?? '[]');

            return Array.isArray(photos) ? photos.filter((photo) => typeof photo === 'string') : [];
        } catch {
            return [];
        }
    }

    open(index) {
        this.dialog ??= this.build();
        this.show(index);
        this.dialog.showModal();
        this.dialog.querySelector('[data-gallery-next]')?.focus();
    }

    build() {
        const dialog = document.createElement('dialog');
        dialog.className = 'place-viewer';
        dialog.innerHTML = `
            <button type="button" class="place-viewer__close" data-gallery-close></button>
            <button type="button" class="place-viewer__nav place-viewer__nav--previous" data-gallery-previous></button>
            <figure class="place-viewer__figure"><img class="place-viewer__image" alt="" data-gallery-image></figure>
            <button type="button" class="place-viewer__nav place-viewer__nav--next" data-gallery-next></button>
            <p class="place-viewer__counter" data-gallery-counter aria-live="polite"></p>
        `;

        this.button(dialog, '[data-gallery-close]', 'close', this.element.dataset.labelClose);
        this.button(dialog, '[data-gallery-previous]', 'previous', this.element.dataset.labelPrevious);
        this.button(dialog, '[data-gallery-next]', 'next', this.element.dataset.labelNext);

        dialog.addEventListener('click', (event) => {
            if (event.target.closest('[data-gallery-close]') || event.target === dialog) {
                dialog.close();
            } else if (event.target.closest('[data-gallery-previous]')) {
                this.show(this.index - 1);
            } else if (event.target.closest('[data-gallery-next]')) {
                this.show(this.index + 1);
            }
        });

        dialog.addEventListener('keydown', (event) => {
            if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
                const sign = getComputedStyle(dialog).direction === 'rtl' ? -1 : 1;

                event.preventDefault();
                this.show(this.index + sign * (event.key === 'ArrowRight' ? 1 : -1));
            }
        });

        document.body.append(dialog);

        return dialog;
    }

    button(dialog, selector, icon, label) {
        const button = dialog.querySelector(selector);

        button.setAttribute('aria-label', label ?? '');
        button.title = label ?? '';
        button.append(this.element.querySelector(`[data-gallery-icon="${icon}"]`).content.cloneNode(true));
    }

    show(index) {
        const count = this.photos.length;
        this.index = (index + count) % count;

        this.dialog.querySelector('[data-gallery-image]').src = this.photos[this.index];
        this.dialog.querySelector('[data-gallery-counter]').textContent = (this.element.dataset.labelCounter ?? '')
            .replace('{position}', String(this.index + 1))
            .replace('{count}', String(count));
        this.dialog.querySelectorAll('[data-gallery-previous], [data-gallery-next]').forEach((button) => {
            button.hidden = count < 2;
        });
    }
}

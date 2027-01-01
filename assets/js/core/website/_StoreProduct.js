export default class StoreProduct {
    static SELECTOR = '[data-component="store-product"]';
    static FALLBACK_SELECTOR = '[data-store-fallback]';
    static OPTIONS_SELECTOR = '[data-store-options]';
    static VARIANT_SELECTOR = '[data-store-variant]';
    static PRICE_SELECTOR = '[data-store-price]';
    static DISCOUNT_SELECTOR = '[data-store-discount]';
    static ORIGINAL_SELECTOR = '[data-store-original]';
    static RATE_SELECTOR = '[data-store-rate]';
    static STOCK_SELECTOR = '[data-store-stock]';
    static COLOR_NAME_SELECTOR = '[data-store-color-name]';
    static QUANTITY_SELECTOR = '[data-store-quantity]';
    static STEP_SELECTOR = '[data-store-step]';
    static SUBMIT_SELECTOR = '[data-store-submit]';
    static IMAGE_SELECTOR = '[data-store-image]';
    static PHOTO_SELECTOR = '[data-store-photo]';
    static STOCK_CLASSES = { out: 'store-stock--out', low: 'store-stock--low' };
    static UNAVAILABLE_CLASS = 'is-out';

    static instances = new WeakMap();

    static mount(root = document) {
        return [...root.querySelectorAll(StoreProduct.SELECTOR)].map((element) => (
            StoreProduct.instances.get(element) ?? new StoreProduct(element)
        ));
    }

    constructor(element) {
        this.element = element;
        this.variants = StoreProduct.parse(element.dataset.variants);
        this.field = element.querySelector(StoreProduct.VARIANT_SELECTOR);
        this.quantity = element.querySelector(StoreProduct.QUANTITY_SELECTOR);
        this.image = element.querySelector(StoreProduct.IMAGE_SELECTOR);
        this.photos = [...element.querySelectorAll(StoreProduct.PHOTO_SELECTOR)];
        this.radios = [...element.querySelectorAll(`${StoreProduct.OPTIONS_SELECTOR} input[type="radio"]`)];

        StoreProduct.instances.set(element, this);

        element.addEventListener('click', (event) => this.onClick(event));

        if (!this.field || this.variants.length === 0) {
            return;
        }

        this.current = this.variants.find((variant) => String(variant.id) === this.field.value) ?? this.variants[0];
        this.quantity?.addEventListener('change', () => this.setQuantity(Number.parseInt(this.quantity.value, 10)));
        this.field.addEventListener('change', () => this.select(this.variants.find((variant) => String(variant.id) === this.field.value)));
        this.radios.forEach((radio) => radio.addEventListener('change', () => this.onOption(radio)));

        if (this.isSelectable()) {
            element.querySelectorAll(StoreProduct.OPTIONS_SELECTOR).forEach((options) => {
                options.hidden = false;
            });
            element.querySelector(StoreProduct.FALLBACK_SELECTOR)?.setAttribute('hidden', '');
        }

        this.refresh(false);
    }

    isSelectable() {
        const keys = this.variants.map((variant) => `${variant.color}|${variant.size}`);

        return this.radios.length > 0
            && new Set(keys).size === keys.length
            && this.variants.every((variant) => (
                (variant.color !== '' || !this.hasOption('color')) && (variant.size !== '' || !this.hasOption('size'))
            ));
    }

    hasOption(name) {
        return this.radios.some((radio) => radio.name === name);
    }

    onOption(radio) {
        const wanted = { color: this.current.color, size: this.current.size, [radio.name]: radio.value };
        const candidates = this.variants.filter((variant) => variant[radio.name] === radio.value);

        this.select(
            candidates.find((variant) => variant.color === wanted.color && variant.size === wanted.size)
            ?? candidates.find((variant) => variant.available)
            ?? candidates[0],
        );
    }

    onClick(event) {
        const step = event.target.closest(StoreProduct.STEP_SELECTOR);

        if (step && this.quantity) {
            this.setQuantity(Number.parseInt(this.quantity.value, 10) + Number.parseInt(step.dataset.storeStep, 10));

            return;
        }

        const photo = event.target.closest(StoreProduct.PHOTO_SELECTOR);

        if (photo) {
            this.show(photo);
        }
    }

    select(variant) {
        if (!variant) {
            return;
        }

        const changed = variant.color !== this.current.color;

        this.current = variant;
        this.refresh(changed);
    }

    refresh(showPhoto) {
        const { current } = this;
        const stock = this.element.querySelector(StoreProduct.STOCK_SELECTOR);
        const submit = this.element.querySelector(StoreProduct.SUBMIT_SELECTOR);
        const colorName = this.element.querySelector(StoreProduct.COLOR_NAME_SELECTOR);

        this.field.value = String(current.id);
        this.element.querySelector(StoreProduct.PRICE_SELECTOR).textContent = current.price;
        stock.textContent = current.stock;
        Object.entries(StoreProduct.STOCK_CLASSES).forEach(([state, name]) => stock.classList.toggle(name, current.state === state));
        this.element.querySelector(StoreProduct.DISCOUNT_SELECTOR).hidden = current.original === '';
        this.element.querySelector(StoreProduct.ORIGINAL_SELECTOR).textContent = current.original;
        this.element.querySelector(StoreProduct.RATE_SELECTOR).textContent = current.rate;

        if (colorName) {
            colorName.textContent = current.color;
        }

        if (submit) {
            submit.disabled = !current.available || submit.dataset.locked !== undefined;
        }

        this.radios.forEach((radio) => this.refreshRadio(radio));

        if (this.quantity) {
            this.quantity.max = String(Math.max(1, current.limit));
            this.setQuantity(Number.parseInt(this.quantity.value, 10));
        }

        if (showPhoto) {
            const photo = this.photos.find((item) => item.dataset.color === current.color);

            if (photo) {
                this.show(photo);
            }
        }
    }

    refreshRadio(radio) {
        radio.checked = radio.value === this.current[radio.name];

        const available = this.variants.some((variant) => (
            variant[radio.name] === radio.value
            && variant.available
            && (radio.name === 'color' || variant.color === this.current.color)
        ));

        radio.closest('label').classList.toggle(StoreProduct.UNAVAILABLE_CLASS, !available);
    }

    setQuantity(value) {
        const max = Number.parseInt(this.quantity.max, 10) || 1;
        const quantity = Math.min(max, Math.max(1, Number.isNaN(value) ? 1 : value));

        this.quantity.value = String(quantity);
        this.element.querySelectorAll(StoreProduct.STEP_SELECTOR).forEach((button) => {
            button.disabled = Number.parseInt(button.dataset.storeStep, 10) < 0 ? quantity <= 1 : quantity >= max;
        });
    }

    show(photo) {
        if (this.image) {
            this.image.src = photo.dataset.storePhoto;
        }

        this.photos.forEach((item) => item.setAttribute('aria-pressed', String(item === photo)));
    }

    static parse(value) {
        try {
            const variants = JSON.parse(value ?? '[]');

            return Array.isArray(variants) ? variants : [];
        } catch {
            return [];
        }
    }
}

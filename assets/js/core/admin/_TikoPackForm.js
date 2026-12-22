import Money from '@helper/Money';

export default class TikoPackForm {
    static SELECTOR = '[data-component="tiko-pack-form"]';
    static PERCENT = 'percent';
    static SCALE = 10 ** Money.TIKO_DECIMALS;
    static PERCENT_BASE = 10000;

    static instances = new WeakMap();

    static mount(root = document) {
        return [...root.querySelectorAll(TikoPackForm.SELECTOR)].map((element) => (
            TikoPackForm.instances.get(element) ?? new TikoPackForm(element)
        ));
    }

    constructor(element) {
        this.element = element;
        this.tikos = element.querySelector('[name$="[tikos]"]');
        this.type = element.querySelector('[name$="[discountType]"]');
        this.discount = element.querySelector('[name$="[discount]"]');
        this.zone = element.querySelector('[data-pack-discount]');
        this.unit = element.querySelector('[data-pack-unit]');
        this.price = element.querySelector('[data-pack-price]');
        this.original = element.querySelector('[data-pack-original]');
        this.options = Money.options(element);

        TikoPackForm.instances.set(element, this);

        element.addEventListener('input', () => this.refresh());
        element.addEventListener('change', () => this.refresh());
        this.refresh();
    }

    read(input) {
        const value = Number.parseFloat(input.value);

        return Number.isFinite(value) ? Math.max(0, Math.round(value * TikoPackForm.SCALE)) : 0;
    }

    reduction(value) {
        if (!this.type.value) {
            return 0;
        }

        const discount = this.read(this.discount);

        return this.type.value === TikoPackForm.PERCENT
            ? Math.round((value * discount) / TikoPackForm.PERCENT_BASE)
            : discount;
    }

    refresh() {
        const value = this.read(this.tikos);
        const price = Math.max(0, value - this.reduction(value));

        this.zone.hidden = !this.type.value;
        this.discount.disabled = !this.type.value;
        this.unit.textContent = this.type.value === TikoPackForm.PERCENT ? this.unit.dataset.percent : this.unit.dataset.amount;
        this.price.textContent = value > 0 ? Money.format(price, this.options) : this.price.dataset.empty;
        this.original.hidden = price === value;
        this.original.textContent = Money.format(value, this.options);
    }
}

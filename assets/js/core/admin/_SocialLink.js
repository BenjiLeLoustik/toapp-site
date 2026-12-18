export default class SocialLink {
    static SELECTOR = '[data-component="social-link"]';
    static NAMESPACE = 'http://www.w3.org/2000/svg';
    static DEFAULT_VIEW_BOX = '0 0 24 24';
    static NAME_PATTERN = /^[a-z0-9]+(?:-[a-z0-9]+)*$/;

    static instances = new WeakMap();

    static mount(root = document) {
        return [...root.querySelectorAll(SocialLink.SELECTOR)].map((element) => (
            SocialLink.instances.get(element) ?? new SocialLink(element)
        ));
    }

    constructor(element) {
        this.element = element;

        SocialLink.instances.set(element, this);

        element.addEventListener('input', (event) => this.onUpdate(event));
        element.addEventListener('change', (event) => this.onUpdate(event));
    }

    onUpdate(event) {
        if (!event.target.matches('[data-social-icon]')) {
            return;
        }

        const value = event.target.value.trim();
        const brands = [...this.element.querySelectorAll('[data-icon-picker-preset]')];
        const brand = brands.find((element) => element.dataset.iconPickerPreset === value);

        if (brand) {
            this.rename(this.element.querySelector('[data-social-name]'), brand, brands);
        }

        const icon = brand?.firstElementChild.cloneNode(true) ?? this.svg(value) ?? this.lucide(value);

        this.element.querySelector('[data-social-preview]').replaceChildren(...(icon ? [icon] : []));
    }

    rename(field, brand, brands) {
        const name = field.value.trim();

        if (name === '' || brands.some((element) => element.title === name)) {
            field.value = brand.title;
        }
    }

    svg(value) {
        if (!value.startsWith('<')) {
            return null;
        }

        const source = new DOMParser().parseFromString(value, 'text/html').querySelector('svg');
        const svg = document.createElementNS(SocialLink.NAMESPACE, 'svg');

        svg.setAttribute('viewBox', source?.getAttribute('viewBox') ?? SocialLink.DEFAULT_VIEW_BOX);
        source?.querySelectorAll('path').forEach((shape) => {
            const path = document.createElementNS(SocialLink.NAMESPACE, 'path');

            path.setAttribute('d', shape.getAttribute('d') ?? '');

            if (shape.getAttribute('fill-rule') === 'evenodd') {
                path.setAttribute('fill-rule', 'evenodd');
            }

            svg.append(path);
        });

        const wrapper = document.createElement('span');

        wrapper.className = 'social-icon';
        wrapper.append(svg);

        return wrapper;
    }

    lucide(value) {
        if (!SocialLink.NAME_PATTERN.test(value)) {
            return null;
        }

        const icon = document.createElement('i');

        icon.dataset.lucide = value;

        return icon;
    }
}

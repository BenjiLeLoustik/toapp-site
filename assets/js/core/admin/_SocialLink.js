import Icon from '@helper/Icon';

export default class SocialLink {
    static SELECTOR = '[data-component="social-link"]';
    static NAMESPACE = 'http://www.w3.org/2000/svg';
    static DEFAULT_VIEW_BOX = '0 0 24 24';
    static BRAND = 'brand';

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
        const brands = Icon.packs.find((pack) => pack.name === SocialLink.BRAND)?.icons ?? [];
        const brand = brands.find((item) => item.value === value);

        if (brand) {
            this.rename(this.element.querySelector('[data-social-name]'), brand, brands);
        }

        const icon = value.startsWith('<') ? this.svg(value) : Icon.create(value);

        this.element.querySelector('[data-social-preview]').replaceChildren(...(icon ? [icon] : []));
    }

    rename(field, brand, brands) {
        const name = field.value.trim();

        if (name === '' || brands.some((item) => item.label === name)) {
            field.value = brand.label;
        }
    }

    svg(value) {
        const source = new DOMParser().parseFromString(value, 'text/html').querySelector('svg');
        const svg = document.createElementNS(SocialLink.NAMESPACE, 'svg');

        svg.setAttribute('class', 'lucide');
        svg.setAttribute('fill', 'currentColor');
        svg.setAttribute('viewBox', source?.getAttribute('viewBox') ?? SocialLink.DEFAULT_VIEW_BOX);
        source?.querySelectorAll('path').forEach((shape) => {
            const path = document.createElementNS(SocialLink.NAMESPACE, 'path');

            path.setAttribute('d', shape.getAttribute('d') ?? '');

            if (shape.getAttribute('fill-rule') === 'evenodd') {
                path.setAttribute('fill-rule', 'evenodd');
            }

            svg.append(path);
        });

        return svg;
    }
}

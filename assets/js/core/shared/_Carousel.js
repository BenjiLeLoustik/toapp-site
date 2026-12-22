export default class Carousel {
    static SELECTOR = '[data-component="carousel"]';
    static TRACK_SELECTOR = '[data-carousel-track]';
    static PREVIOUS_SELECTOR = '[data-carousel-previous]';
    static NEXT_SELECTOR = '[data-carousel-next]';
    static SCROLLABLE_CLASS = 'is-scrollable';
    static EDGE = 2;

    static instances = new WeakMap();

    static mount(root = document) {
        return [...root.querySelectorAll(Carousel.SELECTOR)].map((element) => (
            Carousel.instances.get(element) ?? new Carousel(element)
        ));
    }

    constructor(element) {
        this.element = element;
        this.track = element.querySelector(Carousel.TRACK_SELECTOR);
        this.previous = element.querySelector(Carousel.PREVIOUS_SELECTOR);
        this.next = element.querySelector(Carousel.NEXT_SELECTOR);
        this.frame = null;

        Carousel.instances.set(element, this);

        if (!this.track) {
            return;
        }

        this.previous?.addEventListener('click', () => this.move(-1));
        this.next?.addEventListener('click', () => this.move(1));
        this.track.addEventListener('scroll', () => this.schedule(), { passive: true });
        this.track.addEventListener('keydown', (event) => this.onKeydown(event));
        new ResizeObserver(() => this.schedule()).observe(this.track);

        this.update();
    }

    get sign() {
        return getComputedStyle(this.track).direction === 'rtl' ? -1 : 1;
    }

    step() {
        const item = this.track.firstElementChild;

        if (!item) {
            return this.track.clientWidth;
        }

        const gap = parseFloat(getComputedStyle(this.track).columnGap) || 0;
        const perView = Math.max(1, Math.floor((this.track.clientWidth + gap) / (item.offsetWidth + gap)));

        return perView * (item.offsetWidth + gap);
    }

    move(direction) {
        const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        this.track.scrollBy({ left: this.sign * direction * this.step(), behavior: reduce ? 'auto' : 'smooth' });
    }

    schedule() {
        if (this.frame) {
            return;
        }

        this.frame = requestAnimationFrame(() => {
            this.frame = null;
            this.update();
        });
    }

    update() {
        const max = this.track.scrollWidth - this.track.clientWidth;
        const position = Math.abs(this.track.scrollLeft);
        const scrollable = max > Carousel.EDGE;

        this.element.classList.toggle(Carousel.SCROLLABLE_CLASS, scrollable);

        if (this.previous) {
            this.previous.disabled = !scrollable || position <= Carousel.EDGE;
        }

        if (this.next) {
            this.next.disabled = !scrollable || position >= max - Carousel.EDGE;
        }
    }

    onKeydown(event) {
        if (event.target !== this.track) {
            return;
        }

        if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
            event.preventDefault();
            this.move(this.sign * (event.key === 'ArrowLeft' ? -1 : 1));
        }
    }
}

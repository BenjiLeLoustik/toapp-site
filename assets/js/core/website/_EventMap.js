import CookieConsent from '@core/website/CookieConsent';
import LucideIcon from '@helper/LucideIcon';

export default class EventMap {
    static SELECTOR = '[data-component="event-map"]';
    static CANVAS_SELECTOR = '[data-map-canvas]';
    static CONSENT_SELECTOR = '[data-map-consent]';
    static LOADED_CLASS = 'is-loaded';
    static COLOR_PROPERTY = '--color-primary';

    static instances = new WeakMap();

    static mount(root = document) {
        return [...root.querySelectorAll(EventMap.SELECTOR)].map((element) => (
            EventMap.instances.get(element) ?? new EventMap(element)
        ));
    }

    constructor(element) {
        this.element = element;
        this.canvas = element.querySelector(EventMap.CANVAS_SELECTOR);
        this.consent = element.querySelector(EventMap.CONSENT_SELECTOR);
        this.category = element.dataset.consent;
        this.map = null;

        EventMap.instances.set(element, this);

        if (!this.canvas) {
            return;
        }

        document.addEventListener(CookieConsent.EVENT, () => this.refresh());
        this.refresh();
    }

    refresh() {
        if (this.map || !CookieConsent.allows(this.category)) {
            return;
        }

        if (this.consent) {
            this.consent.hidden = true;
        }

        this.load();
    }

    async load() {
        const L = await import('leaflet');
        const data = this.element.dataset;
        const center = [Number(data.latitude), Number(data.longitude)];
        const color = getComputedStyle(this.element).getPropertyValue(EventMap.COLOR_PROPERTY).trim() || 'currentColor';

        this.map = L.map(this.canvas, {
            center,
            zoom: Number(data.zoom),
            scrollWheelZoom: false,
            zoomControl: false,
            attributionControl: false,
        });

        L.control.zoom({position: 'topright', zoomInTitle: data.zoomIn, zoomOutTitle: data.zoomOut}).addTo(this.map);
        L.control.attribution({prefix: false}).addAttribution(data.attribution).addTo(this.map);
        L.tileLayer(data.tiles, {maxZoom: 18, minZoom: 5}).addTo(this.map);
        L.circle(center, {
            radius: Number(data.radius),
            color,
            weight: 2,
            fillColor: color,
            fillOpacity: 0.15,
        }).addTo(this.map);

        this.element.classList.add(EventMap.LOADED_CLASS);
        LucideIcon.render(this.element);
        window.requestAnimationFrame(() => this.map.invalidateSize());
    }
}

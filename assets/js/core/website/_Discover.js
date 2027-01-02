import CookieConsent from '@core/website/CookieConsent';
import Favorite from '@core/website/Favorite';
import Request from '@helper/Request';

export default class Discover {
    static SELECTOR = '[data-component="discover"]';
    static FORM_SELECTOR = '[data-discover-form]';
    static LIST_SELECTOR = '[data-discover-list]';
    static COUNT_SELECTOR = '[data-discover-count]';
    static EMPTY_SELECTOR = '[data-discover-empty]';
    static MORE_SELECTOR = '[data-discover-more]';
    static RESET_SELECTOR = '[data-discover-reset]';
    static ALERT_SELECTOR = '[data-discover-alert]';
    static TOGGLE_SELECTOR = '[data-discover-toggle]';
    static CANVAS_SELECTOR = '[data-discover-canvas]';
    static CONSENT_SELECTOR = '[data-discover-consent]';
    static EVENT_SELECTOR = '[data-event]';
    static MAP_CLASS = 'is-map';
    static LOADING_CLASS = 'is-loading';
    static ACTIVE_CLASS = 'is-active';
    static PLACES = ['locality', 'radius'];
    static DELAY = 350;
    static PIN_SIZE = 46;
    static PRECISION = 5;
    static MAX_ZOOM = 18;
    static START_ZOOM = 13;
    static FRONT = 1000;

    static instances = new WeakMap();

    static mount(root = document) {
        return [...root.querySelectorAll(Discover.SELECTOR)].map((element) => (
            Discover.instances.get(element) ?? new Discover(element)
        ));
    }

    constructor(element) {
        this.element = element;
        this.form = element.querySelector(Discover.FORM_SELECTOR);
        this.list = element.querySelector(Discover.LIST_SELECTOR);
        this.count = element.querySelector(Discover.COUNT_SELECTOR);
        this.empty = element.querySelector(Discover.EMPTY_SELECTOR);
        this.more = element.querySelector(Discover.MORE_SELECTOR);
        this.reset = element.querySelector(Discover.RESET_SELECTOR);
        this.alert = element.querySelector(Discover.ALERT_SELECTOR);
        this.toggle = element.querySelector(Discover.TOGGLE_SELECTOR);
        this.canvas = element.querySelector(Discover.CANVAS_SELECTOR);
        this.consent = element.querySelector(Discover.CONSENT_SELECTOR);
        this.bounds = JSON.parse(element.dataset.bounds);
        this.page = Number(element.dataset.page);
        this.box = null;
        this.map = null;
        this.loading = false;
        this.silent = false;
        this.panning = false;
        this.timer = null;
        this.recenter = false;
        this.requests = {};
        this.pins = new Map();

        Discover.instances.set(element, this);

        this.form.addEventListener('change', (event) => this.onFilter(event));
        this.form.addEventListener('input', (event) => this.onInput(event));
        this.form.addEventListener('submit', (event) => this.onSubmit(event));
        this.more.addEventListener('click', (event) => this.onMore(event));
        this.reset.addEventListener('click', () => this.onReset());
        this.toggle.addEventListener('click', () => this.onToggle());
        this.list.addEventListener('pointerover', (event) => this.highlight(event.target.closest(Discover.EVENT_SELECTOR)));
        this.list.addEventListener('pointerleave', () => this.highlight(null));
        this.list.addEventListener('focusin', (event) => this.highlight(event.target.closest(Discover.EVENT_SELECTOR)));
        document.addEventListener(CookieConsent.EVENT, () => this.refreshMap());
        window.addEventListener('resize', () => this.refreshMap());
        this.refreshMap();
    }

    onFilter(event) {
        if (event.target.name) {
            this.recenter ||= Discover.PLACES.includes(event.target.name);
            this.schedule(0);
        }
    }

    onInput(event) {
        if (event.target.type === 'search') {
            this.schedule(Discover.DELAY);
        }
    }

    onSubmit(event) {
        event.preventDefault();
        this.schedule(0);
    }

    async onMore(event) {
        event.preventDefault();
        await this.load(this.page + 1);
    }

    onReset() {
        this.box = null;
        this.fit();
        this.load(1);
        this.loadPins();
    }

    onToggle() {
        const open = this.element.classList.toggle(Discover.MAP_CLASS);

        this.toggle.setAttribute('aria-pressed', String(open));
        window.scrollTo({top: 0});
        this.refreshMap();
    }

    schedule(delay) {
        window.clearTimeout(this.timer);
        this.timer = window.setTimeout(() => this.update(), delay);
    }

    async update() {
        const recenter = this.recenter;

        this.recenter = false;

        if (recenter) {
            this.box = null;
        }

        this.syncUrl();

        const loaded = await this.load(1);

        if (loaded && recenter) {
            this.fit();
        }

        this.loadPins();
    }

    filters() {
        return Object.fromEntries([...new FormData(this.form).entries()].filter(([name]) => name !== 'country'));
    }

    syncUrl() {
        const query = new URLSearchParams(Object.entries(this.filters()).filter(([name, value]) => value !== '' || name === 'locality'));

        window.history.replaceState(window.history.state, '', `${window.location.pathname}?${query}`);

        if (this.alert) {
            this.alert.href = `${this.alert.pathname}?${query}`;
        }
    }

    signal(name) {
        this.requests[name]?.abort();
        this.requests[name] = new AbortController();

        return this.requests[name].signal;
    }

    async load(page) {
        const signal = this.signal('results');

        this.element.classList.add(Discover.LOADING_CLASS);

        try {
            const data = await Request.get(this.element.dataset.results, {...this.filters(), page, box: this.box}, {signal});
            const template = document.createElement('template');

            template.innerHTML = data.html;

            if (page === 1) {
                this.list.replaceChildren();
            }

            this.list.append(template.content);
            this.page = data.page;
            this.bounds = data.bounds;
            this.count.textContent = data.count;
            this.more.hidden = !data.more;
            this.empty.hidden = this.list.querySelector(Discover.EVENT_SELECTOR) !== null;
            this.reset.hidden = this.box === null;
            Favorite.mount(this.list);

            return true;
        } catch (error) {
            if (!signal.aborted) {
                this.count.textContent = error.message;
            }

            return false;
        } finally {
            if (!signal.aborted) {
                this.element.classList.remove(Discover.LOADING_CLASS);
            }
        }
    }

    async refreshMap() {
        if (!CookieConsent.allows(this.element.dataset.consent)) {
            return;
        }

        this.consent.hidden = true;

        if (this.canvas.clientWidth === 0) {
            return;
        }

        if (this.map) {
            this.silently(() => this.map.invalidateSize({animate: false}));
        } else if (!this.loading) {
            this.loading = true;
            await this.createMap();
        }
    }

    async createMap() {
        const data = this.element.dataset;

        this.leaflet = await import('leaflet');
        this.map = this.leaflet.map(this.canvas, {zoomControl: false, attributionControl: false, worldCopyJump: true});
        this.leaflet.control.zoom({position: 'topright', zoomInTitle: data.zoomIn, zoomOutTitle: data.zoomOut}).addTo(this.map);
        this.leaflet.control.attribution({prefix: false}).addAttribution(data.attribution).addTo(this.map);
        this.leaflet.tileLayer(data.tiles, {maxZoom: Discover.MAX_ZOOM, minZoom: 3}).addTo(this.map);
        this.fit();
        this.map.on('autopanstart', () => {
            this.panning = true;
        });
        this.map.on('moveend', () => this.onMove());
        this.loadPins();
    }

    silently(action) {
        this.silent = true;
        action();
        this.silent = false;
    }

    fit() {
        if (this.map) {
            this.silently(() => this.map.fitBounds(this.bounds, {animate: false, padding: [32, 32], maxZoom: Discover.START_ZOOM}));
        }
    }

    onMove() {
        if (this.silent) {
            return;
        }

        if (this.panning) {
            this.panning = false;

            return;
        }

        this.box = this.area(0);
        this.loadPins();
        window.clearTimeout(this.timer);
        this.timer = window.setTimeout(() => this.load(1), Discover.DELAY);
    }

    area(padding) {
        const bounds = this.map.getBounds().pad(padding);

        return [bounds.getSouth(), bounds.getWest(), bounds.getNorth(), bounds.getEast()]
            .map((value) => value.toFixed(Discover.PRECISION))
            .join(',');
    }

    async loadPins() {
        if (!this.map) {
            return;
        }

        const signal = this.signal('pins');

        try {
            const {pins} = await Request.get(this.element.dataset.pins, {
                ...this.filters(),
                box: this.area(0.15),
                zoom: this.map.getZoom(),
            }, {signal});

            this.renderPins(pins);
        } catch {
            return;
        }
    }

    renderPins(pins) {
        const previous = this.pins;

        this.pins = new Map();

        pins.forEach((pin) => {
            const key = [pin.latitude, pin.longitude, pin.count, pin.ids[0], pin.image].join('|');
            const known = previous.get(key);

            previous.delete(key);
            this.pins.set(key, known ?? {pin, marker: this.createMarker(pin)});
        });

        previous.forEach(({marker}) => marker.remove());
    }

    createMarker(pin) {
        const icon = this.leaflet.divIcon({
            className: 'discover-pin',
            html: this.createPin(pin),
            iconSize: [Discover.PIN_SIZE, Discover.PIN_SIZE],
        });
        const marker = this.leaflet.marker([pin.latitude, pin.longitude], {icon, title: pin.count === 1 ? pin.title : ''});

        return marker.on('click', () => this.onPin(pin)).addTo(this.map);
    }

    createPin(pin) {
        const content = document.createElement('span');

        content.className = 'discover-pin__image';

        if (pin.image) {
            const image = document.createElement('img');

            image.src = pin.image;
            image.alt = pin.title;
            content.append(image);
        } else {
            content.innerHTML = pin.icon;
        }

        const wrapper = document.createElement('span');

        wrapper.className = 'discover-pin__wrapper';
        wrapper.append(content);

        if (pin.count > 1) {
            const count = document.createElement('span');

            count.className = 'discover-pin__count';
            count.textContent = String(pin.count);
            wrapper.append(count);
        }

        return wrapper;
    }

    async onPin(pin) {
        if (!pin.spot && this.map.getZoom() < Discover.MAX_ZOOM) {
            this.map.fitBounds(pin.bounds, {padding: [64, 64], maxZoom: Discover.MAX_ZOOM});

            return;
        }

        const signal = this.signal('spot');

        try {
            const {html} = await Request.get(this.element.dataset.spot, {
                ...this.filters(),
                box: pin.bounds.flat().join(','),
            }, {signal});

            this.leaflet.popup({offset: [0, -Discover.PIN_SIZE / 2], minWidth: 260, maxWidth: 300, maxHeight: 320, className: 'discover-popup'})
                .setLatLng([pin.latitude, pin.longitude])
                .setContent(html)
                .openOn(this.map);
        } catch {
            return;
        }
    }

    highlight(tile) {
        const id = Number(tile?.dataset.event ?? 0);

        this.pins.forEach(({pin, marker}) => {
            const active = id > 0 && pin.ids.includes(id);

            marker.getElement()?.classList.toggle(Discover.ACTIVE_CLASS, active);
            marker.setZIndexOffset(active ? Discover.FRONT : 0);
        });
    }
}

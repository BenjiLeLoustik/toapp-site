export default class ServiceWorker {
    static SELECTOR = 'meta[name="service-worker"]';

    static ready = null;

    static supported() {
        return 'serviceWorker' in navigator && Boolean(document.querySelector(ServiceWorker.SELECTOR));
    }

    static register() {
        if (!ServiceWorker.supported()) {
            return Promise.resolve(null);
        }

        ServiceWorker.ready ??= navigator.serviceWorker
            .register(document.querySelector(ServiceWorker.SELECTOR).content, { scope: '/' })
            .then(() => navigator.serviceWorker.ready)
            .catch(() => null);

        return ServiceWorker.ready;
    }

    static standalone() {
        return window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
    }

    static ios() {
        return /iphone|ipad|ipod/i.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    }
}

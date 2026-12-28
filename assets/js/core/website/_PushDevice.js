import Request from '@helper/Request';
import ServiceWorker from '@helper/ServiceWorker';

export default class PushDevice {
    static SELECTOR = '[data-component="push-device"]';
    static LOGOUT_SELECTOR = '[data-push-logout]';
    static BUTTON_SELECTOR = '[data-push-button]';
    static STATE_SELECTOR = '[data-push-state]';
    static ERROR_SELECTOR = '[data-push-error]';
    static LOGOUT_DELAY = 1500;

    static instances = new WeakMap();

    static mount(root = document) {
        root.querySelectorAll(PushDevice.LOGOUT_SELECTOR).forEach((form) => {
            form.addEventListener('submit', (event) => PushDevice.onLogout(event, form), { once: true });
        });

        return [...root.querySelectorAll(PushDevice.SELECTOR)].map((element) => (
            PushDevice.instances.get(element) ?? new PushDevice(element)
        ));
    }

    static supported() {
        return ServiceWorker.supported() && 'PushManager' in window && 'Notification' in window;
    }

    static async subscription() {
        const registration = PushDevice.supported() ? await ServiceWorker.register() : null;

        return registration?.pushManager.getSubscription() ?? null;
    }

    static async onLogout(event, form) {
        event.preventDefault();

        const leave = PushDevice.subscription().then((subscription) => subscription?.unsubscribe()).catch(() => null);
        const delay = new Promise((resolve) => window.setTimeout(resolve, PushDevice.LOGOUT_DELAY));

        await Promise.race([leave, delay]);
        form.submit();
    }

    static key(value) {
        const text = window.atob(value.replace(/-/g, '+').replace(/_/g, '/').padEnd(Math.ceil(value.length / 4) * 4, '='));

        return Uint8Array.from(text, (character) => character.charCodeAt(0));
    }

    constructor(element) {
        this.element = element;
        this.button = element.querySelector(PushDevice.BUTTON_SELECTOR);
        this.states = [...element.querySelectorAll(PushDevice.STATE_SELECTOR)];
        this.error = element.querySelector(PushDevice.ERROR_SELECTOR);
        this.active = false;

        PushDevice.instances.set(element, this);
        this.button.addEventListener('click', () => this.toggle());
        this.load();
    }

    async load() {
        if (!PushDevice.supported()) {
            this.render(ServiceWorker.ios() && !ServiceWorker.standalone() ? 'install' : 'unsupported');

            return;
        }

        if (Notification.permission === 'denied') {
            this.render('denied');

            return;
        }

        try {
            const subscription = await PushDevice.subscription();
            const { active } = subscription ? await this.send('status', subscription) : { active: false };

            this.active = active;
        } catch (error) {
            this.fail(error);
        }

        this.render(this.active ? 'on' : 'off');
    }

    async toggle() {
        this.button.disabled = true;
        this.fail(null);

        try {
            if (this.active) {
                await this.disable();
            } else {
                await this.enable();
            }
        } catch (error) {
            this.fail(error);
        }

        this.button.disabled = false;
        this.render(Notification.permission === 'denied' ? 'denied' : (this.active ? 'on' : 'off'));
    }

    async enable() {
        if (await Notification.requestPermission() !== 'granted') {
            return;
        }

        const registration = await ServiceWorker.register();

        if (!registration) {
            throw new Error(this.element.dataset.failed);
        }

        await (await registration.pushManager.getSubscription())?.unsubscribe();

        let subscription;

        try {
            subscription = await registration.pushManager.subscribe({
                userVisibleOnly: true,
                applicationServerKey: PushDevice.key(this.element.dataset.key),
            });
        } catch {
            throw new Error(this.element.dataset.failed);
        }

        try {
            this.active = (await this.send('add', subscription)).active;
        } catch (error) {
            await subscription.unsubscribe();

            throw error;
        }
    }

    async disable() {
        const subscription = await PushDevice.subscription();

        if (subscription) {
            await this.send('remove', subscription);
            await subscription.unsubscribe();
        }

        this.active = false;
    }

    send(action, subscription) {
        return Request.post(this.element.dataset.url.replace('status', action), subscription.toJSON());
    }

    fail(error) {
        this.error.textContent = error?.message ?? '';
        this.error.hidden = !error;
    }

    render(state) {
        this.states.forEach((element) => {
            element.hidden = element.dataset.pushState !== state;
        });
        this.button.hidden = !['on', 'off'].includes(state);
        this.button.textContent = state === 'on' ? this.element.dataset.disable : this.element.dataset.enable;
        this.button.classList.toggle('btn--primary', state !== 'on');
        this.button.classList.toggle('btn--secondary', state === 'on');
    }
}

import ServiceWorker from '@helper/ServiceWorker';

let promptEvent = null;

window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault();
    promptEvent = event;
    InstallApp.refresh();
});

window.addEventListener('appinstalled', () => {
    promptEvent = null;
    InstallApp.refresh();
});

export default class InstallApp {
    static SELECTOR = '[data-component="install-app"]';
    static BUTTON_SELECTOR = '[data-install-button]';
    static HINT_SELECTOR = '[data-install-hint]';

    static instances = new Map();

    static mount(root = document) {
        ServiceWorker.register();

        return [...root.querySelectorAll(InstallApp.SELECTOR)].map((element) => (
            InstallApp.instances.get(element) ?? new InstallApp(element)
        ));
    }

    static refresh() {
        InstallApp.instances.forEach((instance) => instance.render());
    }

    constructor(element) {
        this.element = element;
        this.button = element.querySelector(InstallApp.BUTTON_SELECTOR);
        this.hint = element.querySelector(InstallApp.HINT_SELECTOR);

        InstallApp.instances.set(element, this);
        this.button?.addEventListener('click', () => this.install());
        this.render();
    }

    async install() {
        if (!promptEvent) {
            return;
        }

        const event = promptEvent;

        promptEvent = null;
        await event.prompt();
        this.render();
    }

    render() {
        const manual = ServiceWorker.ios() && Boolean(this.hint);

        this.element.hidden = ServiceWorker.standalone() || (!promptEvent && !manual);

        if (this.button) {
            this.button.hidden = !promptEvent;
        }

        if (this.hint) {
            this.hint.hidden = Boolean(promptEvent) || !manual;
        }
    }
}

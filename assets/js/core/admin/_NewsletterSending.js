import NumberFormat from '@helper/NumberFormat';
import Request from '@helper/Request';
import Text from '@helper/Text';

export default class NewsletterSending {
    static SELECTOR = '[data-component="newsletter-sending"]';
    static TIMEOUT = 90000;

    static instances = new WeakMap();

    static mount(root = document) {
        return [...root.querySelectorAll(NewsletterSending.SELECTOR)].map((element) => (
            NewsletterSending.instances.get(element) ?? new NewsletterSending(element)
        ));
    }

    constructor(element) {
        this.element = element;
        this.startButton = element.querySelector('[data-sending-start]');
        this.pauseButton = element.querySelector('[data-sending-pause]');
        this.bar = element.querySelector('[data-sending-bar]');
        this.status = element.querySelector('[data-sending-status]');
        this.counter = element.querySelector('[data-sending-counter]');
        this.error = element.querySelector('[data-sending-error]');
        this.running = false;
        this.paused = false;

        NewsletterSending.instances.set(element, this);

        this.startButton.addEventListener('click', () => this.run());
        this.pauseButton.addEventListener('click', () => this.pause());
        window.addEventListener('beforeunload', (event) => {
            if (this.running) {
                event.preventDefault();
            }
        });

        if (element.hasAttribute('data-autostart')) {
            this.forgetAutostart();
            this.run();
        }
    }

    forgetAutostart() {
        const url = new URL(window.location.href);

        url.searchParams.delete('run');
        window.history.replaceState(window.history.state, '', url);
    }

    pause() {
        this.paused = true;
        this.pauseButton.disabled = true;
        this.say('pausing');
    }

    async run() {
        if (this.running) {
            return;
        }

        this.paused = false;
        this.error.textContent = '';
        this.toggle(true);
        this.say('running');

        try {
            while (!this.paused) {
                const progress = await Request.post(this.element.dataset.url, {}, {timeout: NewsletterSending.TIMEOUT});

                this.bar.value = progress.percent;
                this.counter.textContent = `${NumberFormat.compact(progress.sent + progress.failed)} / ${NumberFormat.compact(progress.total)}`;

                if (progress.finished) {
                    this.running = false;
                    window.location.reload();

                    return;
                }

                if (progress.blocked) {
                    throw new Error(Text.get('sending.blocked', {}, this.element));
                }
            }
        } catch (error) {
            this.error.textContent = error.message;
        }

        this.toggle(false);
        this.say('paused');
    }

    toggle(running) {
        this.running = running;
        this.startButton.hidden = running;
        this.pauseButton.hidden = !running;
        this.pauseButton.disabled = false;
    }

    say(key) {
        this.status.textContent = Text.get(`sending.${key}`, {}, this.element);
    }
}

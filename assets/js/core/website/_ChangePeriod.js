import Request from '@helper/Request';

export default class ChangePeriod {
    static SELECTOR = '[data-component="change-period"]';
    static OPTION_SELECTOR = '[data-period-mode]';
    static ERROR_SELECTOR = '[data-error]';
    static AUTO = 'auto';
    static DEFAULT_PERIOD = 'day';
    static TIMEZONE_COOKIE = 'timezone';
    static COOKIE_LIFETIME = 31536000;
    static CHECK_INTERVAL = 60000;
    static RELOAD_KEY = 'period-reload';

    static instances = new WeakMap();

    static mount(root = document) {
        ChangePeriod.syncTimezone();

        return [...root.querySelectorAll(ChangePeriod.SELECTOR)].map((element) => (
            ChangePeriod.instances.get(element) ?? new ChangePeriod(element)
        ));
    }

    static syncTimezone() {
        const timezone = Intl.DateTimeFormat().resolvedOptions().timeZone;

        if (!timezone) {
            return;
        }

        const cookie = `${ChangePeriod.TIMEZONE_COOKIE}=${encodeURIComponent(timezone)}`;

        if (!document.cookie.split('; ').includes(cookie)) {
            document.cookie = `${cookie}; path=/; max-age=${ChangePeriod.COOKIE_LIFETIME}; samesite=lax`;
        }
    }

    static minutes(time) {
        const [hours, minutes] = String(time).split(':').map(Number);

        return hours * 60 + minutes;
    }

    static contains({start, end}, now) {
        const from = ChangePeriod.minutes(start);
        const to = ChangePeriod.minutes(end);

        if (from === to) {
            return true;
        }

        return from < to ? now >= from && now < to : now >= from || now < to;
    }

    constructor(element) {
        this.element = element;
        this.url = element.dataset.url;
        this.mode = element.dataset.mode ?? ChangePeriod.AUTO;
        this.period = element.dataset.period ?? ChangePeriod.DEFAULT_PERIOD;
        this.ranges = this.parseRanges(element.dataset.ranges);
        this.busy = false;
        this.timer = null;

        element.addEventListener('click', (event) => this.onClick(event));
        ChangePeriod.instances.set(element, this);

        if (this.mode === ChangePeriod.AUTO) {
            this.watch();
        }
    }

    onClick(event) {
        const option = event.target.closest(ChangePeriod.OPTION_SELECTOR);

        if (!option || !this.element.contains(option) || option.dataset.periodMode === this.mode) {
            return;
        }

        event.preventDefault();
        this.change(option.dataset.periodMode);
    }

    async change(mode) {
        if (this.busy || !this.url) {
            return;
        }

        this.setBusy(true);
        this.showError(null);

        try {
            const data = await Request.post(this.url, {period: mode});

            window.sessionStorage.removeItem(ChangePeriod.RELOAD_KEY);
            window.location.assign(data.redirect ?? window.location.href);
        } catch (error) {
            this.setBusy(false);
            this.showError(error.message);
        }
    }

    watch() {
        this.check();
        this.timer = window.setInterval(() => this.check(), ChangePeriod.CHECK_INTERVAL);
    }

    stop() {
        window.clearInterval(this.timer);
        this.timer = null;
    }

    check() {
        const current = this.current();

        if (current === this.period || window.sessionStorage.getItem(ChangePeriod.RELOAD_KEY) === current) {
            return;
        }

        window.sessionStorage.setItem(ChangePeriod.RELOAD_KEY, current);
        window.location.reload();
    }

    current() {
        const date = new Date();
        const now = date.getHours() * 60 + date.getMinutes();
        const match = Object.entries(this.ranges).find(([, range]) => ChangePeriod.contains(range, now));

        return match ? match[0] : ChangePeriod.DEFAULT_PERIOD;
    }

    parseRanges(json) {
        try {
            const ranges = JSON.parse(json ?? '{}');

            return ranges !== null && typeof ranges === 'object' ? ranges : {};
        } catch {
            return {};
        }
    }

    setBusy(busy) {
        this.busy = busy;
        this.element.setAttribute('aria-busy', String(busy));
        this.element.querySelectorAll(ChangePeriod.OPTION_SELECTOR).forEach((option) => {
            option.disabled = busy;
        });
    }

    showError(message) {
        const target = this.element.querySelector(ChangePeriod.ERROR_SELECTOR);

        if (!target) {
            return;
        }

        target.textContent = message ?? '';
        target.hidden = !message;
    }
}
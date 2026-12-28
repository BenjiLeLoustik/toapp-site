import Money from '@helper/Money';
import SearchSelect from '@core/shared/SearchSelect';
import Request from '@helper/Request';

export default class Booking {
    static SELECTOR = '[data-component="booking"]';
    static LIST_SELECTOR = '[data-booking-list]';
    static TEMPLATE_SELECTOR = '[data-booking-template]';
    static PARTICIPANT_SELECTOR = '[data-booking-participant]';
    static ADD_SELECTOR = '[data-booking-add]';
    static REMOVE_SELECTOR = '[data-booking-remove]';
    static NUMBER_SELECTOR = '[data-booking-number]';
    static TICKET_SELECTOR = '[data-booking-ticket]';
    static EXTRA_SELECTOR = '[data-booking-extra]';
    static ITEM_SELECTOR = '[data-booking-item]';
    static QUANTITY_SELECTOR = '[data-booking-quantity]';
    static SHARED_SELECTOR = '[data-booking-shared]';
    static STEP_SELECTOR = '[data-step]';
    static SUMMARY_SELECTOR = '[data-booking-summary]';
    static SUMMARY_QUANTITY_SELECTOR = '[data-booking-summary-quantity]';
    static SUMMARY_AMOUNT_SELECTOR = '[data-booking-summary-amount]';
    static TOTAL_SELECTOR = '[data-booking-total]';
    static CONVERTED_SELECTOR = '[data-booking-converted]';
    static PAYMENT_SELECTOR = '[data-booking-payment]';
    static TIKO_TOTAL_SELECTOR = '[data-booking-tiko-total]';
    static WALLET_SELECTOR = '[data-booking-wallet]';
    static WALLET_AFTER_SELECTOR = '[data-booking-wallet-after]';
    static WALLET_MISSING_SELECTOR = '[data-booking-wallet-missing]';
    static WALLET_AMOUNT_SELECTOR = '[data-booking-wallet-amount]';
    static PROMO_SELECTOR = '[data-booking-promo]';
    static PROMO_INPUT_SELECTOR = '[data-booking-promo-input]';
    static PROMO_APPLY_SELECTOR = '[data-booking-promo-apply]';
    static PROMO_ERROR_SELECTOR = '[data-booking-promo-error]';
    static DISCOUNT_SELECTOR = '[data-booking-discount]';
    static DISCOUNT_CODE_SELECTOR = '[data-booking-discount-code]';
    static DISCOUNT_AMOUNT_SELECTOR = '[data-booking-discount-amount]';
    static SUBMIT_SELECTOR = '[data-booking-submit]';
    static FOCUS_SELECTOR = '[data-search-select-toggle], input:not([type="hidden"]), textarea';

    static instances = new WeakMap();

    static mount(root = document) {
        return [...root.querySelectorAll(Booking.SELECTOR)].map((element) => (
            Booking.instances.get(element) ?? new Booking(element)
        ));
    }

    constructor(form) {
        this.form = form;
        this.list = form.querySelector(Booking.LIST_SELECTOR);
        this.template = form.querySelector(Booking.TEMPLATE_SELECTOR);
        this.addButton = form.querySelector(Booking.ADD_SELECTOR);
        this.total = form.querySelector(Booking.TOTAL_SELECTOR);
        this.converted = form.querySelector(Booking.CONVERTED_SELECTOR);
        this.summaries = [...form.querySelectorAll(Booking.SUMMARY_SELECTOR)];
        this.tikoTotal = form.querySelector(Booking.TIKO_TOTAL_SELECTOR);
        this.wallet = form.querySelector(Booking.WALLET_SELECTOR);
        this.submit = form.querySelector(Booking.SUBMIT_SELECTOR);
        this.promo = form.querySelector(Booking.PROMO_SELECTOR);
        this.promoInput = form.querySelector(Booking.PROMO_INPUT_SELECTOR);
        this.promoError = form.querySelector(Booking.PROMO_ERROR_SELECTOR);
        this.discount = form.querySelector(Booking.DISCOUNT_SELECTOR);
        this.promoCode = null;
        this.promoValue = '';
        this.balance = Booking.number(form.dataset.balance, 0);
        this.max = Booking.number(form.dataset.max, Infinity);
        this.money = Money.options(form);
        this.prototypeName = this.template?.dataset.prototypeName || '__name__';
        this.nextIndex = this.participants().reduce((max, participant) => (
            Math.max(max, Booking.number(participant.dataset.bookingIndex, -1) + 1)
        ), 0);

        Booking.instances.set(form, this);

        if (!this.list) {
            return;
        }

        form.addEventListener('click', (event) => this.onClick(event));
        form.addEventListener('change', () => this.update());
        this.promoInput?.addEventListener('change', () => this.applyPromo());
        this.promoInput?.addEventListener('keydown', (event) => this.onPromoKey(event));
        this.update();
        this.applyPromo();
    }

    participants() {
        return [...(this.list?.querySelectorAll(Booking.PARTICIPANT_SELECTOR) ?? [])];
    }

    add() {
        if (!this.template || this.participants().length >= this.max) {
            return;
        }

        const html = this.template.innerHTML.replaceAll(this.prototypeName, String(this.nextIndex));
        const fragment = document.createRange().createContextualFragment(html);
        const participant = fragment.querySelector(Booking.PARTICIPANT_SELECTOR);

        this.nextIndex++;
        this.list.append(fragment);
        SearchSelect.mount(participant);
        this.update();
        participant.querySelector(Booking.FOCUS_SELECTOR)?.focus();
    }

    remove(participant) {
        if (this.participants().length <= 1) {
            return;
        }

        participant.remove();
        this.update();
        this.addButton?.focus();
    }

    step(button) {
        const item = button.closest(Booking.ITEM_SELECTOR);
        const input = item?.querySelector(Booking.QUANTITY_SELECTOR);

        if (!input) {
            return;
        }

        const max = Booking.number(item.dataset.max, Infinity);
        const value = Booking.number(input.value, 0) + Number(button.dataset.step);

        input.value = String(Math.max(0, Math.min(max, value)));
        this.update();
    }

    onClick(event) {
        if (event.target.closest(Booking.ADD_SELECTOR)) {
            this.add();

            return;
        }

        const remove = event.target.closest(Booking.REMOVE_SELECTOR);

        if (remove) {
            this.remove(remove.closest(Booking.PARTICIPANT_SELECTOR));

            return;
        }

        if (event.target.closest(Booking.PROMO_APPLY_SELECTOR)) {
            this.applyPromo();

            return;
        }

        const step = event.target.closest(Booking.STEP_SELECTOR);

        if (step) {
            this.step(step);
        }
    }

    onPromoKey(event) {
        if (event.key === 'Enter') {
            event.preventDefault();
            this.applyPromo();
        }
    }

    async applyPromo() {
        const value = this.promoInput?.value.trim().toUpperCase() ?? '';

        if (!this.promo || value === this.promoValue) {
            return;
        }

        this.promoValue = value;
        this.promoCode = null;
        this.promoInput.value = value;
        this.showPromoError('');
        this.update();

        if (value === '') {
            return;
        }

        try {
            const code = await Request.post(this.promo.dataset.url, new URLSearchParams({ code: value }));

            if (value === this.promoValue) {
                this.promoCode = code;
            }
        } catch (error) {
            if (value === this.promoValue) {
                this.promoValue = null;
                this.showPromoError(error.message);
            }
        }

        this.update();
    }

    showPromoError(message) {
        this.promoError.textContent = message;
        this.promoError.hidden = message === '';
        this.promoInput.setAttribute('aria-invalid', String(message !== ''));
    }

    reduction(total, amount) {
        if (!this.promoCode) {
            return 0;
        }

        return this.promoCode.rate === null ? Math.min(total, amount) : Math.round(total * this.promoCode.rate / 100);
    }

    updateDiscount(amount, tikos, payment) {
        if (!this.discount) {
            return;
        }

        this.discount.hidden = !this.promoCode || amount === 0;

        if (!this.discount.hidden) {
            this.discount.querySelector(Booking.DISCOUNT_CODE_SELECTOR).textContent = this.promoCode.code;
            this.discount.querySelector(Booking.DISCOUNT_AMOUNT_SELECTOR).textContent = `− ${Money.price(amount, tikos, this.money, payment)}`;
        }
    }

    counts() {
        const counts = new Map();
        const increment = (key, quantity = 1) => counts.set(key, (counts.get(key) ?? 0) + quantity);

        this.participants().forEach((participant) => {
            const ticket = participant.querySelector(Booking.TICKET_SELECTOR)?.value;

            if (ticket) {
                increment(`ticket:${ticket}`);
            }

            participant.querySelectorAll(`${Booking.EXTRA_SELECTOR}:checked`).forEach((extra) => increment(`extra:${extra.value}`));
        });

        this.form.querySelectorAll(Booking.SHARED_SELECTOR).forEach((input) => {
            increment(`extra:${input.dataset.bookingShared}`, Booking.number(input.value, 0));
        });

        return counts;
    }

    payment() {
        return this.form.querySelector(`${Booking.PAYMENT_SELECTOR}:checked`)?.value ?? this.money.payment;
    }

    updateWallet(tikos, payment) {
        const charged = payment === Money.TIKO && tikos > 0;
        const missing = charged && tikos > this.balance;

        if (this.tikoTotal) {
            this.tikoTotal.value = payment === Money.TIKO ? String(tikos) : '';
        }

        if (this.submit) {
            this.submit.disabled = missing;
        }

        if (!this.wallet) {
            return;
        }

        this.wallet.hidden = !charged;

        [[Booking.WALLET_AFTER_SELECTOR, !missing], [Booking.WALLET_MISSING_SELECTOR, missing]].forEach(([selector, visible]) => {
            const line = this.wallet.querySelector(selector);

            line.hidden = !visible;
            line.querySelector(Booking.WALLET_AMOUNT_SELECTOR).textContent = Money.tiko(Math.abs(this.balance - tikos), this.money);
        });
    }

    update() {
        const participants = this.participants();
        const counts = this.counts();
        const payment = this.payment();
        let total = 0;
        let tikos = 0;

        participants.forEach((participant, index) => {
            participant.querySelectorAll(Booking.NUMBER_SELECTOR).forEach((number) => {
                number.textContent = String(index + 1);
            });

            const remove = participant.querySelector(Booking.REMOVE_SELECTOR);

            if (remove) {
                remove.hidden = participants.length <= 1;
            }
        });

        if (this.addButton) {
            this.addButton.disabled = participants.length >= this.max;
        }

        this.form.querySelectorAll(Booking.ITEM_SELECTOR).forEach((item) => {
            const input = item.querySelector(Booking.QUANTITY_SELECTOR);
            const value = Booking.number(input?.value, 0);
            const max = Booking.number(item.dataset.max, Infinity);

            item.querySelectorAll(Booking.STEP_SELECTOR).forEach((button) => {
                button.disabled = Number(button.dataset.step) < 0 ? value <= 0 : value >= max;
            });
        });

        this.summaries.forEach((summary) => {
            const quantity = counts.get(summary.dataset.bookingSummary) ?? 0;
            const amount = quantity * Booking.number(summary.dataset.price, 0);

            const amountTikos = quantity * Booking.number(summary.dataset.tikos, 0);

            total += amount;
            tikos += amountTikos;
            summary.hidden = quantity === 0;
            summary.querySelector(Booking.SUMMARY_QUANTITY_SELECTOR).textContent = String(quantity);
            summary.querySelector(Booking.SUMMARY_AMOUNT_SELECTOR).textContent = Money.price(amount, amountTikos, this.money, payment);
        });

        const discount = this.reduction(total, this.promoCode?.amount);
        const discountTikos = this.reduction(tikos, this.promoCode?.tikos);

        this.updateDiscount(discount, discountTikos, payment);
        total -= discount;
        tikos -= discountTikos;

        if (this.total) {
            this.total.textContent = Money.price(total, tikos, this.money, payment);
        }

        if (this.converted) {
            this.converted.textContent = Money.original(total, this.money, payment);
        }

        this.updateWallet(tikos, payment);
    }

    static number(value, fallback) {
        const number = Number.parseInt(value ?? '', 10);

        return Number.isNaN(number) ? fallback : number;
    }
}

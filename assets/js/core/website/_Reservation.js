import Money from '@helper/Money';

export default class Reservation {
    static SELECTOR = '[data-component="reservation"]';
    static TICKETS_SELECTOR = '[data-reservation-tickets]';
    static ITEM_SELECTOR = '[data-reservation-item]';
    static QUANTITY_SELECTOR = '[data-reservation-quantity]';
    static STEP_SELECTOR = '[data-step]';
    static SUMMARY_SELECTOR = '[data-reservation-summary]';
    static SUMMARY_QUANTITY_SELECTOR = '[data-reservation-summary-quantity]';
    static SUMMARY_AMOUNT_SELECTOR = '[data-reservation-summary-amount]';
    static TOTAL_SELECTOR = '[data-reservation-total]';
    static CONVERTED_SELECTOR = '[data-reservation-converted]';

    static instances = new WeakMap();

    static mount(root = document) {
        return [...root.querySelectorAll(Reservation.SELECTOR)].map((element) => (
            Reservation.instances.get(element) ?? new Reservation(element)
        ));
    }

    constructor(element) {
        this.element = element;
        this.tickets = element.querySelector(Reservation.TICKETS_SELECTOR);
        this.ticketsMax = Reservation.number(this.tickets?.dataset.max, Infinity);
        this.total = element.querySelector(Reservation.TOTAL_SELECTOR);
        this.converted = element.querySelector(Reservation.CONVERTED_SELECTOR);
        this.money = Money.options(element);
        this.items = new Map(
            [...element.querySelectorAll(Reservation.ITEM_SELECTOR)].map((line) => [line.dataset.reservationItem, this.createItem(line)])
        );

        Reservation.instances.set(element, this);

        element.addEventListener('click', (event) => this.onClick(event));
        this.update();
    }

    createItem(line) {
        const id = line.dataset.reservationItem;

        return {
            id,
            line,
            input: line.querySelector(Reservation.QUANTITY_SELECTOR),
            decrease: line.querySelector(`${Reservation.STEP_SELECTOR}[data-step="-1"]`),
            increase: line.querySelector(`${Reservation.STEP_SELECTOR}[data-step="1"]`),
            price: Reservation.number(line.dataset.price, 0),
            tikos: Reservation.number(line.dataset.tikos, 0),
            max: Reservation.number(line.dataset.max, Infinity),
            perPerson: line.hasAttribute('data-per-person'),
            ticket: this.tickets?.contains(line) ?? false,
            summary: this.element.querySelector(`${Reservation.SUMMARY_SELECTOR}[data-reservation-summary="${CSS.escape(id)}"]`),
        };
    }

    quantity(item) {
        return Reservation.number(item.input?.value, 0);
    }

    participants() {
        return [...this.items.values()]
            .filter((item) => item.ticket)
            .reduce((sum, item) => sum + this.quantity(item), 0);
    }

    bounds(item) {
        const quantity = this.quantity(item);
        const participants = this.participants();

        if (item.ticket) {
            return {
                min: participants - quantity > 0 ? 0 : 1,
                max: Math.min(item.max, this.ticketsMax - (participants - quantity)),
            };
        }

        return {
            min: 0,
            max: item.perPerson ? Math.min(item.max, participants) : item.max,
        };
    }

    setQuantity(item, value) {
        const { min, max } = this.bounds(item);

        item.input.value = String(Math.max(min, Math.min(max, value)));
        this.update();
    }

    onClick(event) {
        const step = event.target.closest(Reservation.STEP_SELECTOR);
        const item = this.items.get(step?.closest(Reservation.ITEM_SELECTOR)?.dataset.reservationItem);

        if (item) {
            this.setQuantity(item, this.quantity(item) + Number(step.dataset.step));
        }
    }

    update() {
        let total = 0;
        let tikos = 0;

        this.items.forEach((item) => {
            if (item.perPerson) {
                item.input.value = String(Math.min(this.quantity(item), this.participants()));
            }
        });

        this.items.forEach((item) => {
            const quantity = this.quantity(item);
            const { min, max } = this.bounds(item);
            const amount = quantity * item.price;

            total += amount;
            tikos += quantity * item.tikos;

            if (item.decrease) {
                item.decrease.disabled = quantity <= min;
            }

            if (item.increase) {
                item.increase.disabled = quantity >= max;
            }

            if (item.summary) {
                item.summary.hidden = quantity === 0;
                item.summary.querySelector(Reservation.SUMMARY_QUANTITY_SELECTOR).textContent = String(quantity);
                item.summary.querySelector(Reservation.SUMMARY_AMOUNT_SELECTOR).textContent = Money.price(amount, quantity * item.tikos, this.money);
            }
        });

        if (this.total) {
            this.total.textContent = Money.price(total, tikos, this.money);
        }

        if (this.converted) {
            this.converted.textContent = Money.original(total, this.money);
        }
    }

    static number(value, fallback) {
        const number = Number.parseInt(value ?? '', 10);

        return Number.isNaN(number) ? fallback : number;
    }
}

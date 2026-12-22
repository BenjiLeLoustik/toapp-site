export default class Money {
    static ON_SITE = 'on_site';
    static TIKO = 'tiko';
    static BOTH = 'both';
    static TIKO_CURRENCY = 'EUR';
    static TIKO_DECIMALS = 2;

    static formatters = new Map();

    static options(element) {
        const decimals = Number.parseInt(element?.dataset.decimals ?? '', 10);

        return {
            locale: element?.dataset.locale || document.documentElement.lang || undefined,
            currency: element?.dataset.currency || 'EUR',
            decimals: Number.isNaN(decimals) ? 2 : decimals,
            free: element?.dataset.free || null,
            conversion: element?.dataset.conversion ? JSON.parse(element.dataset.conversion) : null,
            payment: element?.dataset.payment || Money.ON_SITE,
            symbol: element?.dataset.tiko || '',
        };
    }

    static format(amount, options = {}) {
        const { locale, currency = 'EUR', decimals = 2, free = null } = options;

        if (amount === 0 && free) {
            return free;
        }

        return Money.formatter(locale, currency, decimals).format(amount / 10 ** decimals);
    }

    static convert(amount, options = {}) {
        const { locale, decimals = 2, conversion } = options;

        if (!conversion || amount === 0) {
            return '';
        }

        const value = (amount / 10 ** decimals) * conversion.rate;

        return `≈\u00A0${Money.formatter(locale, conversion.currency, conversion.decimals).format(value)}`;
    }

    static price(amount, tikos, options = {}, payment = options.payment) {
        if (amount === 0) {
            return Money.format(amount, options);
        }

        if (payment === Money.TIKO) {
            return Money.tiko(tikos, options);
        }

        const price = Money.convert(amount, options) || Money.format(amount, options);

        return payment === Money.BOTH ? `${price} (${Money.tiko(tikos, options)})` : price;
    }

    static original(amount, options = {}, payment = options.payment) {
        return payment !== Money.TIKO && Money.convert(amount, options) ? Money.format(amount, options) : '';
    }

    static tiko(amount, { locale, symbol = '' } = {}) {
        return Money.formatter(locale, Money.TIKO_CURRENCY, Money.TIKO_DECIMALS)
            .formatToParts(amount / 10 ** Money.TIKO_DECIMALS)
            .map((part) => (part.type === 'currency' ? symbol : part.value))
            .join('');
    }

    static formatter(locale, currency, decimals) {
        const key = `${locale}|${currency}|${decimals}`;

        if (!Money.formatters.has(key)) {
            Money.formatters.set(key, new Intl.NumberFormat(locale, {
                style: 'currency',
                currency,
                minimumFractionDigits: decimals,
                maximumFractionDigits: decimals,
            }));
        }

        return Money.formatters.get(key);
    }
}

export default class Money {
    static formatters = new Map();

    static options(element) {
        const decimals = Number.parseInt(element?.dataset.decimals ?? '', 10);

        return {
            locale: element?.dataset.locale || document.documentElement.lang || undefined,
            currency: element?.dataset.currency || 'EUR',
            decimals: Number.isNaN(decimals) ? 2 : decimals,
            free: element?.dataset.free || null,
            conversion: element?.dataset.conversion ? JSON.parse(element.dataset.conversion) : null,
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

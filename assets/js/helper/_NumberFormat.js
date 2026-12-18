export default class NumberFormat {
    static UNITS = [
        [1_000_000_000, 'Md'],
        [1_000_000, 'M'],
        [1_000, 'k'],
    ];

    static THRESHOLD = 1000;
    static DECIMAL_LIMIT = 100;

    static separators = new Map();

    static compact(value, locale = document.documentElement.lang || 'fr') {
        const number = Number(value);

        if (value === null || value === '' || !Number.isFinite(number)) {
            return String(value ?? '');
        }

        const absolute = Math.abs(number);

        if (absolute < NumberFormat.THRESHOLD) {
            return NumberFormat.decimal(Number.isInteger(number) ? number : Math.round(number * 100) / 100, locale);
        }

        const sign = number < 0 ? '-' : '';

        for (let index = 0; index < NumberFormat.UNITS.length; index++) {
            let [divisor, unit] = NumberFormat.UNITS[index];

            if (absolute < divisor) {
                continue;
            }

            const scaled = absolute / divisor;
            let rounded = scaled < NumberFormat.DECIMAL_LIMIT ? Math.floor(scaled * 10) / 10 : Math.floor(scaled);

            if (rounded >= NumberFormat.THRESHOLD && index > 0) {
                [divisor, unit] = NumberFormat.UNITS[index - 1];
                rounded = Math.floor((absolute / divisor) * 10) / 10;
            }

            return `${sign}${NumberFormat.decimal(rounded, locale)}${unit}`;
        }

        return String(number);
    }

    static decimal(number, locale) {
        return String(number).replace('.', NumberFormat.separator(locale));
    }

    static separator(locale) {
        if (!NumberFormat.separators.has(locale)) {
            const part = new Intl.NumberFormat(locale).formatToParts(1.5).find((item) => item.type === 'decimal');

            NumberFormat.separators.set(locale, part?.value ?? '.');
        }

        return NumberFormat.separators.get(locale);
    }
}

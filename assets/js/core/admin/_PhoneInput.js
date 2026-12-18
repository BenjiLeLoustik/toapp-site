import Text from '@helper/Text';

export default class PhoneInput {
    static SELECTOR = '[data-component="phone-input"]';
    static CLASS = 'phone-input';

    static instances = new WeakMap();

    static mount(root = document) {
        return [...root.querySelectorAll(PhoneInput.SELECTOR)].map((element) => (
            PhoneInput.instances.get(element) ?? new PhoneInput(element)
        ));
    }

    constructor(element) {
        this.element = element;
        this.formats = JSON.parse(element.dataset.formats ?? '{}');
        this.country = element.querySelector('select');
        this.native = element.querySelector('input[inputmode="tel"]');
        this.boxes = [];

        PhoneInput.instances.set(element, this);

        if (!this.country || !this.native) {
            return;
        }

        this.label = this.native.labels?.[0] ?? null;
        this.group = document.createElement('div');
        this.group.className = PhoneInput.CLASS;
        this.group.setAttribute('role', 'group');

        if (this.label) {
            this.label.id ||= `${this.native.id}_label`;
            this.group.setAttribute('aria-labelledby', this.label.id);
        }

        this.native.after(this.group);
        this.group.addEventListener('input', (event) => this.onInput(event));
        this.group.addEventListener('keydown', (event) => this.onKeydown(event));
        this.group.addEventListener('paste', (event) => this.onPaste(event));
        this.group.addEventListener('focusin', (event) => event.target.select());
        this.country.addEventListener('change', () => this.build());
        this.build();
    }

    format() {
        return this.formats[this.country.value] ?? null;
    }

    build() {
        const format = this.format();

        this.native.hidden = format !== null;
        this.group.hidden = format === null;
        this.boxes = (format?.groups ?? []).map((length, index) => this.box(length, index));
        this.group.replaceChildren(...this.boxes);

        if (this.label) {
            this.label.htmlFor = this.boxes[0]?.id ?? this.native.id;
        }

        if (format) {
            this.fill(0, this.national(this.native.value));
        }
    }

    box(length, index) {
        const input = document.createElement('input');

        input.type = 'text';
        input.id = `${this.native.id}_${index}`;
        input.className = 'input';
        input.inputMode = 'numeric';
        input.autocomplete = 'off';
        input.dataset.length = String(length);
        input.style.setProperty('--phone-digits', String(length));
        input.setAttribute('aria-label', Text.get('phone.group', { number: index + 1 }, this.element));

        if (this.native.getAttribute('aria-invalid') === 'true') {
            input.setAttribute('aria-invalid', 'true');
        }

        return input;
    }

    length(box) {
        return Number(box.dataset.length);
    }

    national(value) {
        const { dial, trunk } = this.format();
        const text = value.trim();
        const digits = text.replace(/\D/g, '');

        if (text.startsWith('+') && digits.startsWith(dial)) {
            return this.withTrunk(digits.slice(dial.length), trunk);
        }

        if (digits.startsWith(`00${dial}`)) {
            return this.withTrunk(digits.slice(dial.length + 2), trunk);
        }

        return digits;
    }

    withTrunk(digits, trunk) {
        return digits.startsWith(trunk) ? digits : trunk + digits;
    }

    fill(start, digits) {
        let rest = digits;
        let last = start;

        for (let index = start; index < this.boxes.length && (rest !== '' || index === start); index += 1) {
            const box = this.boxes[index];

            box.value = rest.slice(0, this.length(box));
            rest = rest.slice(this.length(box));
            last = index;
        }

        this.save();

        return last;
    }

    save() {
        this.native.value = this.boxes.map((box) => box.value).join('');
    }

    focusAfter(index) {
        const box = this.boxes[index];
        const next = this.boxes[index + 1];

        if (next && box.value.length >= this.length(box)) {
            next.focus();
        } else {
            box.focus();
            box.setSelectionRange(box.value.length, box.value.length);
        }
    }

    onInput(event) {
        const index = this.boxes.indexOf(event.target);
        const box = event.target;
        const caret = box.selectionStart;
        const digits = box.value.replace(/\D/g, '');

        if (digits.length > this.length(box)) {
            this.focusAfter(this.fill(index, digits));

            return;
        }

        const changed = digits !== box.value;

        box.value = digits;
        this.save();

        if (event.inputType?.startsWith('delete')) {
            return;
        }

        if (digits.length === this.length(box) && (changed || caret === digits.length)) {
            this.focusAfter(index);
        }
    }

    onKeydown(event) {
        const index = this.boxes.indexOf(event.target);
        const box = event.target;
        const atStart = box.selectionStart === 0 && box.selectionEnd === 0;
        const atEnd = box.selectionStart === box.value.length && box.selectionEnd === box.value.length;
        const previous = this.boxes[index - 1];
        const next = this.boxes[index + 1];

        if (event.key === 'Backspace' && atStart && previous) {
            event.preventDefault();
            previous.value = previous.value.slice(0, -1);
            this.save();
            previous.focus();
            previous.setSelectionRange(previous.value.length, previous.value.length);
        } else if (event.key === 'ArrowLeft' && atStart && previous) {
            event.preventDefault();
            previous.focus();
        } else if (event.key === 'ArrowRight' && atEnd && next) {
            event.preventDefault();
            next.focus();
        }
    }

    onPaste(event) {
        const text = event.clipboardData?.getData('text') ?? '';
        const digits = this.national(text);

        if (digits === '') {
            return;
        }

        const total = this.boxes.reduce((sum, box) => sum + this.length(box), 0);
        const start = digits.length >= total - 1 ? 0 : this.boxes.indexOf(event.target);

        event.preventDefault();
        this.focusAfter(this.fill(start, digits));
    }
}

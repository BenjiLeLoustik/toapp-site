export default class DatePlanner {
    static SELECTOR = '[data-component="date-planner"]';
    static FREQUENCY_SELECTOR = 'input[type="radio"]:checked';
    static UNTIL_SELECTOR = '[data-planner-until]';
    static PRESET_SELECTOR = '[data-planner-preset]';
    static DATE_SELECTOR = '[data-planner-date]';
    static LIST_SELECTOR = '[data-planner-list]';
    static COUNT_SELECTOR = '[data-planner-count]';
    static EMPTY_SELECTOR = '[data-planner-empty]';
    static LIMIT_SELECTOR = '[data-planner-limit]';
    static SUBMIT_SELECTOR = '[data-planner-submit]';

    static instances = new WeakMap();

    static mount(root = document) {
        return [...root.querySelectorAll(DatePlanner.SELECTOR)].map((element) => (
            DatePlanner.instances.get(element) ?? new DatePlanner(element)
        ));
    }

    constructor(element) {
        this.element = element;
        this.until = element.querySelector(DatePlanner.UNTIL_SELECTOR);
        this.presets = [...element.querySelectorAll(DatePlanner.PRESET_SELECTOR)];
        this.dates = [...element.querySelectorAll(DatePlanner.DATE_SELECTOR)];
        this.list = element.querySelector(DatePlanner.LIST_SELECTOR);
        this.count = element.querySelector(DatePlanner.COUNT_SELECTOR);
        this.empty = element.querySelector(DatePlanner.EMPTY_SELECTOR);
        this.limit = element.querySelector(DatePlanner.LIMIT_SELECTOR);
        this.submit = element.querySelector(DatePlanner.SUBMIT_SELECTOR);
        this.max = Number(element.dataset.limit);

        DatePlanner.instances.set(element, this);

        if (!this.until) {
            return;
        }

        this.presets.forEach((preset) => preset.addEventListener('click', () => this.select(preset)));
        element.addEventListener('input', () => this.update());
        element.addEventListener('change', () => this.update());
        this.update();
    }

    select(preset) {
        this.until.value = preset.dataset.plannerPreset;
        this.update();
    }

    update() {
        const until = this.until.value;
        const frequency = this.element.querySelector(DatePlanner.FREQUENCY_SELECTOR)?.value;
        const planned = this.dates.filter((date) => (
            date.dataset.frequency === frequency && until !== '' && date.dataset.plannerDate <= until
        ));
        const exceeded = planned.length > this.max;
        const visible = new Set(planned.slice(0, this.max));

        this.dates.forEach((date) => {
            date.hidden = !visible.has(date);
        });
        this.presets.forEach((preset) => {
            preset.setAttribute('aria-pressed', String(preset.dataset.plannerPreset === until));
        });

        this.list.hidden = visible.size === 0;
        this.count.textContent = exceeded ? `${this.max}+` : String(planned.length);
        this.empty.hidden = planned.length > 0;
        this.limit.hidden = !exceeded;
        this.submit.disabled = planned.length === 0 || exceeded;
    }
}

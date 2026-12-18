export default class ReportDecision {
    static SELECTOR = '[data-component="report-decision"]';
    static ORGANIZER_SELECTOR = '[data-report-organizer] input[type="checkbox"]';
    static DECISION_PATTERN = /\[decision\]$/;
    static DISMISSED = 'dismissed';

    static instances = new WeakMap();

    static mount(root = document) {
        return [...root.querySelectorAll(ReportDecision.SELECTOR)].map((element) => (
            ReportDecision.instances.get(element) ?? new ReportDecision(element)
        ));
    }

    constructor(form) {
        this.organizer = form.querySelector(ReportDecision.ORGANIZER_SELECTOR);

        ReportDecision.instances.set(form, this);

        form.addEventListener('change', (event) => this.onChange(event));
    }

    onChange(event) {
        if (this.organizer && ReportDecision.DECISION_PATTERN.test(event.target.name)) {
            this.organizer.checked = event.target.value !== ReportDecision.DISMISSED;
        }
    }
}

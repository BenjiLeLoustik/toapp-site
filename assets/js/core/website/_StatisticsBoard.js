export default class StatisticsBoard {
    static SELECTOR = '[data-component="statistics-board"]';
    static TAB_SELECTOR = '[data-board-tab]';
    static PANEL_SELECTOR = '[data-board-panel]';

    static instances = new WeakMap();

    static mount(root = document) {
        return [...root.querySelectorAll(StatisticsBoard.SELECTOR)].map((element) => (
            StatisticsBoard.instances.get(element) ?? new StatisticsBoard(element)
        ));
    }

    constructor(element) {
        this.tabs = [...element.querySelectorAll(StatisticsBoard.TAB_SELECTOR)];
        this.panels = [...element.querySelectorAll(StatisticsBoard.PANEL_SELECTOR)];

        StatisticsBoard.instances.set(element, this);

        this.tabs.forEach((tab, index) => {
            tab.addEventListener('click', () => this.select(index));
            tab.addEventListener('keydown', (event) => this.onKeydown(event, index));
        });
    }

    onKeydown(event, index) {
        const forward = document.documentElement.dir === 'rtl' ? 'ArrowLeft' : 'ArrowRight';
        const backward = forward === 'ArrowRight' ? 'ArrowLeft' : 'ArrowRight';
        const last = this.tabs.length - 1;
        const target = {
            [forward]: index === last ? 0 : index + 1,
            [backward]: index === 0 ? last : index - 1,
            Home: 0,
            End: last,
        }[event.key];

        if (target === undefined) {
            return;
        }

        event.preventDefault();
        this.select(target);
        this.tabs[target].focus();
    }

    select(index) {
        this.tabs.forEach((tab, position) => {
            tab.setAttribute('aria-selected', String(position === index));
            tab.tabIndex = position === index ? 0 : -1;
        });
        this.panels.forEach((panel, position) => {
            panel.hidden = position !== index;
        });
    }
}

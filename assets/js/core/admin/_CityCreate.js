import Request from '@helper/Request';

export default class CityCreate {
    static SELECTOR = '[data-component="city-create"]';
    static BUTTON_SELECTOR = '[data-city-create]';
    static ROW_SELECTOR = '[data-city-row]';
    static STATUS_SELECTOR = '[data-city-status]';
    static ACTIONS_SELECTOR = '[data-city-actions]';
    static ERROR_SELECTOR = '[data-city-error]';

    static instances = new WeakMap();

    static mount(root = document) {
        return [...root.querySelectorAll(CityCreate.SELECTOR)].map((element) => (
            CityCreate.instances.get(element) ?? new CityCreate(element)
        ));
    }

    constructor(element) {
        CityCreate.instances.set(element, this);

        element.addEventListener('click', (event) => {
            const button = event.target.closest(CityCreate.BUTTON_SELECTOR);

            if (button) {
                this.create(button);
            }
        });
    }

    async create(button) {
        const row = button.closest(CityCreate.ROW_SELECTOR);
        const status = row.querySelector(CityCreate.STATUS_SELECTOR);
        const actions = row.querySelector(CityCreate.ACTIONS_SELECTOR);

        button.disabled = true;
        status.querySelector(CityCreate.ERROR_SELECTOR)?.remove();

        try {
            const result = await Request.post(button.dataset.cityCreate);

            status.innerHTML = result.status;
            actions.innerHTML = result.actions;
            actions.querySelector('a')?.focus();
        } catch (error) {
            button.disabled = false;
            this.fail(status, error.message);
        }
    }

    fail(status, message) {
        const error = document.createElement('p');

        error.className = 'data-table__error';
        error.dataset.cityError = '';
        error.setAttribute('role', 'alert');
        error.textContent = message;
        status.append(error);
    }
}

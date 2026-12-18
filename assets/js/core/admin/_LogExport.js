import Request from '@helper/Request';
import Text from '@helper/Text';
import Modal from '@core/shared/Modal';
import ModalSteps from '@core/shared/ModalSteps';

export default class LogExport {
    static SELECTOR = '[data-component="log-export"]';
    static CUSTOM = 'custom';
    static REVOKE_DELAY = 60000;

    static instances = new WeakMap();

    static mount(root = document) {
        return [...root.querySelectorAll(LogExport.SELECTOR)].map((element) => (
            LogExport.instances.get(element) ?? new LogExport(element)
        ));
    }

    constructor(form) {
        this.form = form;
        this.dialog = form.closest('dialog');
        this.filters = form.querySelector('[data-export-filters]');
        this.groups = [...form.querySelectorAll('[data-export-group]')];
        this.error = form.querySelector('[data-export-error]');
        this.submitButtons = [...document.querySelectorAll(`button[type="submit"][form="${form.id}"]`)];
        this.loading = false;

        LogExport.instances.set(form, this);

        form.addEventListener('change', () => this.refresh());
        form.addEventListener('click', (event) => this.onClick(event));
        form.addEventListener('submit', (event) => this.submit(event));
        form.addEventListener('reset', () => window.setTimeout(() => this.refresh()));
        this.refresh();
    }

    refresh() {
        this.error.textContent = '';
        this.groups.forEach((group) => {
            const toggle = group.querySelector('[data-export-toggle]');

            if (toggle) {
                toggle.textContent = Text.get(this.isComplete(group) ? 'export.uncheck_all' : 'export.check_all', {}, this.form);
            }
        });
    }

    onClick(event) {
        const group = event.target.closest('[data-export-toggle]')?.closest('[data-export-group]');

        if (!group) {
            return;
        }

        const checked = !this.isComplete(group);

        this.boxes(group).forEach((box) => {
            box.checked = checked;
        });
        this.refresh();
    }

    async submit(event) {
        event.preventDefault();

        if (this.loading) {
            return;
        }

        if (this.filters.hidden && this.isCustom()) {
            ModalSteps.instances.get(this.dialog)?.next();

            return;
        }

        this.error.textContent = '';
        this.load(true);

        try {
            const { blob, name } = await Request.download(this.form.action, new FormData(this.form));

            this.save(blob, name);
            Modal.instances.get(this.dialog)?.close();
        } catch (error) {
            this.error.textContent = error.message;
            this.error.scrollIntoView({ block: 'nearest' });
        } finally {
            this.load(false);
        }
    }

    load(loading) {
        this.loading = loading;
        this.submitButtons.forEach((button) => {
            button.disabled = loading;
        });
    }

    isCustom() {
        return this.form.querySelector('[data-export-scope]:checked')?.value === LogExport.CUSTOM;
    }

    save(blob, name) {
        const link = document.createElement('a');

        link.href = URL.createObjectURL(blob);
        link.download = name;
        document.body.append(link);
        link.click();
        link.remove();
        window.setTimeout(() => URL.revokeObjectURL(link.href), LogExport.REVOKE_DELAY);
    }

    boxes(group) {
        return [...group.querySelectorAll('input[type="checkbox"]')];
    }

    isComplete(group) {
        return this.boxes(group).every((box) => box.checked);
    }
}

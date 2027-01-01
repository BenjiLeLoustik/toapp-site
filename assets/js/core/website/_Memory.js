import Request from '@helper/Request';
import Text from '@helper/Text';
import Dropdown from '@core/shared/Dropdown';
import Modal from '@core/shared/Modal';

export default class Memory {
    static SELECTOR = '[data-component="memory"]';
    static LONG_PRESS = 450;
    static MENTION_LIMIT = 6;
    static MAX_DOTS = 10;
    static SCROLL_DELAY = 120;

    static instances = new WeakMap();

    static mount(root = document) {
        return [...root.querySelectorAll(Memory.SELECTOR)].map((element) => (
            Memory.instances.get(element) ?? new Memory(element)
        ));
    }

    static normalize(value) {
        return String(value).normalize('NFD').replace(/\p{Diacritic}/gu, '').toLowerCase().trim();
    }

    static initials(name) {
        return name.split(/\s+/).filter(Boolean).slice(0, 2).map((word) => word[0].toUpperCase()).join('');
    }

    constructor(element) {
        this.element = element;
        this.reactUrl = element.dataset.reactUrl;
        this.token = element.dataset.token;
        this.members = Text.parse(element.dataset.members);
        this.members = Array.isArray(this.members) ? this.members : [];
        this.posts = element.querySelector('[data-memory-posts]');
        this.empty = element.querySelector('[data-memory-empty]');
        this.composer = document.querySelector('[data-memory-composer]');
        this.viewer = document.querySelector('[data-memory-viewer]');
        this.sheet = document.querySelector('[data-memory-sheet-dialog]');
        this.sheetBody = this.sheet?.querySelector('[data-memory-sheet-body]');
        this.sheetRequest = null;
        this.recent = element.querySelector('[data-memory-recent]');
        this.album = document.querySelector('[data-memory-album]');
        this.albumMore = document.querySelector('[data-memory-album-more]');
        this.albumError = document.querySelector('[data-memory-album-error]');
        this.albumNext = null;
        this.albumRequest = null;
        this.files = [];
        this.mention = null;
        this.pressTimer = null;
        this.slides = [];
        this.index = 0;
        this.threadRequest = null;
        this.scrollTimer = null;

        Memory.instances.set(element, this);

        this.bindComposer();
        this.bindViewer();
        this.resizeFields();
        window.addEventListener('resize', () => this.resizeFields());
        this.sheet?.addEventListener('close', () => this.onSheetClose());

        document.addEventListener('click', (event) => this.onClick(event));
        document.addEventListener('submit', (event) => this.onSubmit(event));
        document.addEventListener('input', (event) => this.onInput(event));
        document.addEventListener('keydown', (event) => this.onKeydown(event), true);
        document.addEventListener('pointerdown', (event) => this.onPointerDown(event));
        document.addEventListener('pointerup', () => this.cancelPress());
        document.addEventListener('pointercancel', () => this.cancelPress());
        document.addEventListener('focusout', (event) => this.onFocusOut(event));

        const media = Number(element.dataset.openMedia || 0);

        if (media) {
            this.openMedia(media);
        }
    }

    bindComposer() {
        if (!this.composer) {
            return;
        }

        this.fileInput = this.composer.querySelector('[data-memory-files]');
        this.previews = document.querySelector('[data-memory-previews]');
        this.previewTemplate = this.composer.querySelector('[data-memory-preview-template]');
        this.error = document.querySelector('[data-memory-error]');
        this.picker = this.composer.closest('dialog')?.querySelector('[data-memory-pick]');
        this.submit = document.querySelector('[data-memory-submit]');
        this.maxFiles = Number(this.fileInput?.dataset.max || 1);

        this.fileInput?.addEventListener('change', () => this.addFiles());
        this.composer.closest('dialog')?.addEventListener('close', () => this.showError(null));
        this.previews?.addEventListener('click', (event) => {
            const button = event.target.closest('[data-memory-preview-remove]');

            if (button) {
                this.removeFile(button.closest('[data-index]'));
            }
        });
    }

    addFiles() {
        const added = [...this.fileInput.files];

        this.fileInput.value = '';
        this.showError(null);

        if (this.files.length + added.length > this.maxFiles) {
            this.showError(Text.get('memory.composer.too_many', {}, this.element));
        }

        added.slice(0, Math.max(0, this.maxFiles - this.files.length)).forEach((file) => this.files.push(file));
        this.renderPreviews();
        this.previews.lastElementChild?.scrollIntoView({ block: 'nearest', inline: 'end' });
    }

    removeFile(preview) {
        if (!preview) {
            return;
        }

        this.files.splice(Number(preview.dataset.index), 1);
        this.showError(null);
        this.renderPreviews();
    }

    renderPreviews() {
        this.previews.querySelectorAll('[data-object-url]').forEach((node) => URL.revokeObjectURL(node.dataset.objectUrl));
        this.previews.replaceChildren(...this.files.map((file, index) => {
            const preview = this.previewTemplate.content.firstElementChild.cloneNode(true);
            const url = URL.createObjectURL(file);
            const media = document.createElement(file.type.startsWith('video/') ? 'video' : 'img');

            media.src = url;
            media.dataset.objectUrl = url;

            if (media instanceof HTMLVideoElement) {
                media.muted = true;
                media.preload = 'metadata';
            } else {
                media.alt = '';
            }

            preview.dataset.index = String(index);
            preview.prepend(media);

            return preview;
        }));
        this.previews.hidden = this.files.length === 0;

        if (this.picker) {
            this.picker.disabled = this.files.length >= this.maxFiles;
        }
    }

    showError(message) {
        if (!this.error) {
            return;
        }

        this.error.querySelector('[data-memory-error-text]').textContent = message ?? '';
        this.error.hidden = !message;
    }

    async publish(form) {
        if (this.submit.getAttribute('aria-busy') === 'true') {
            return;
        }

        const data = new FormData(form);
        const name = this.fileInput.name;

        data.delete(name);
        this.files.forEach((file) => data.append(name, file));

        this.showError(null);
        this.submit.setAttribute('aria-busy', 'true');

        try {
            const { html } = await Request.post(form.action, data, { timeout: 120000 });

            this.prepend(html);

            if (this.files.length > 0) {
                this.refreshRecent();
            }

            form.reset();
            this.files = [];
            this.renderPreviews();
            this.autogrow(form.querySelector('textarea'));
            this.closeMention();
            Modal.instances.get(form.closest('dialog'))?.close();
        } catch (error) {
            this.showError(error.message);
        } finally {
            this.submit.removeAttribute('aria-busy');
        }
    }

    prepend(html) {
        const node = this.fragment(html).firstElementChild;

        if (!node) {
            return;
        }

        node.classList.add('is-new');
        this.posts.prepend(node);
        this.refreshEmpty();
    }

    fragment(html) {
        const template = document.createElement('template');

        template.innerHTML = html.trim();
        Dropdown.mount(template.content);

        return template.content;
    }

    refreshEmpty() {
        if (this.empty) {
            this.empty.hidden = this.posts.querySelector('[data-memory-post]') !== null;
        }
    }

    onClick(event) {
        const target = event.target;
        const choice = target.closest('.memory-react__choice');
        const toggle = target.closest('[data-memory-react-toggle]');

        if (choice || toggle) {
            if (this.pressed) {
                this.pressed = false;
                event.preventDefault();

                return;
            }

            const react = (choice ?? toggle).closest('[data-memory-react]');

            this.react(react.closest('[data-memory-reactions]').dataset.memoryReactions, (choice ?? toggle).dataset.type, react);

            return;
        }

        const mention = target.closest('[data-mention-index]');

        if (mention && this.mention) {
            event.preventDefault();
            this.chooseMention(Number(mention.dataset.mentionIndex));

            return;
        }

        if (!target.closest('[data-memory-react]')) {
            document.querySelectorAll('.memory-react.is-open').forEach((node) => node.classList.remove('is-open'));
        }

        if (target.closest('[data-memory-pick]')) {
            this.fileInput?.click();

            return;
        }

        const tile = target.closest('[data-memory-slide]');

        if (tile) {
            const tiles = [...tile.closest('[data-memory-slides]').querySelectorAll('[data-memory-slide]')];

            this.openViewer(tiles.map((node) => Text.parse(node.dataset.memorySlide)), tiles.indexOf(tile));

            return;
        }

        if (target.closest('[data-memory-album-open]')) {
            this.openAlbum();

            return;
        }

        if (target.closest('[data-memory-album-more]')) {
            this.loadAlbum();

            return;
        }

        const opener = target.closest('[data-memory-open]');

        if (opener) {
            const gallery = opener.closest('[data-memory-gallery]');

            this.openViewer(Text.parse(gallery.dataset.media), Number(opener.dataset.memoryOpen));

            return;
        }

        const post = target.closest('[data-memory-post]');

        if (target.closest('[data-memory-comment-focus]') && post) {
            post.querySelector('[data-memory-comment-form] textarea')?.focus();

            return;
        }

        const sheet = target.closest('[data-memory-sheet]');

        if (sheet) {
            this.openSheet(sheet.dataset.memorySheet);

            return;
        }

        if (this.sheet?.open && (target.closest('[data-memory-sheet-close]') || target === this.sheet)) {
            this.sheet.close();

            return;
        }

        const more = target.closest('[data-memory-more]');

        if (more) {
            event.preventDefault();
            this.loadMore(more);

            return;
        }

        if (this.viewer?.open) {
            if (target.closest('[data-memory-viewer-close]')) {
                this.viewer.close();
            } else if (target.closest('[data-memory-viewer-previous]')) {
                this.go(this.index - 1);
            } else if (target.closest('[data-memory-viewer-next]')) {
                this.go(this.index + 1);
            } else if (target === this.viewer) {
                this.viewer.close();
            }
        }
    }

    openAlbum() {
        if (!this.album) {
            return;
        }

        this.albumRequest?.abort();
        this.albumRequest = null;
        this.albumNext = this.album.dataset.memoryAlbum;
        this.albumMore.hidden = true;
        this.album.replaceChildren();
        this.loadAlbum();
    }

    async loadAlbum() {
        if (!this.albumNext || this.albumRequest) {
            return;
        }

        const controller = new AbortController();

        this.albumRequest = controller;
        this.album.setAttribute('aria-busy', 'true');
        this.albumMore.disabled = true;
        this.albumError.hidden = true;

        try {
            const { html, next } = await Request.get(this.albumNext, {}, { signal: controller.signal });

            if (this.albumRequest === controller) {
                this.album.append(this.fragment(html));
                this.albumNext = next;
                this.albumMore.hidden = !next;
            }
        } catch (error) {
            if (error.name !== 'AbortError' && this.albumRequest === controller) {
                this.albumError.hidden = false;
            }
        } finally {
            if (this.albumRequest === controller) {
                this.album.removeAttribute('aria-busy');
                this.albumMore.disabled = false;
                this.albumRequest = null;
            }
        }
    }

    async refreshRecent() {
        if (!this.recent) {
            return;
        }

        try {
            const { html } = await Request.get(this.recent.dataset.memoryRecent);

            this.recent.replaceChildren(this.fragment(html));
        } catch {
        }
    }

    async openSheet(url) {
        if (!this.sheet) {
            return;
        }

        this.sheetRequest?.abort();

        const controller = new AbortController();

        this.sheetRequest = controller;
        this.sheetBody.setAttribute('aria-busy', 'true');

        if (!this.sheet.open) {
            this.sheet.showModal();
        }

        try {
            const { html } = await Request.get(url, {}, { signal: controller.signal });

            if (this.sheetRequest === controller) {
                this.sheetBody.replaceChildren(this.fragment(html));
            }
        } catch (error) {
            if (error.name !== 'AbortError' && this.sheetRequest === controller) {
                const message = document.createElement('p');

                message.className = 'memory-thread__empty';
                message.textContent = Text.get('memory.thread.error', {}, this.element);
                this.sheetBody.replaceChildren(message);
            }
        } finally {
            if (this.sheetRequest === controller) {
                this.sheetBody.removeAttribute('aria-busy');
                this.sheetRequest = null;
            }
        }
    }

    onSheetClose() {
        this.sheetRequest?.abort();
        this.closeMention();
        this.sheetBody.querySelectorAll('video').forEach((video) => video.pause());
        this.sheetBody.replaceChildren();
    }

    async react(target, type, react) {
        react.classList.remove('is-open');
        react.classList.add('is-closed');
        window.setTimeout(() => react.classList.remove('is-closed'), 400);

        try {
            const { html } = await Request.post(this.reactUrl, { target, type });

            document.querySelectorAll(`[data-memory-reactions="${CSS.escape(target)}"]`).forEach((node) => {
                const fresh = this.fragment(html).firstElementChild;

                if (fresh) {
                    node.replaceWith(fresh);
                }
            });
        } catch {
        }
    }

    onPointerDown(event) {
        const toggle = event.target.closest('[data-memory-react-toggle]');

        this.pressed = false;

        if (!toggle || event.pointerType === 'mouse') {
            return;
        }

        this.cancelPress();
        this.pressTimer = window.setTimeout(() => {
            this.pressed = true;
            toggle.closest('[data-memory-react]')?.classList.add('is-open');
        }, Memory.LONG_PRESS);
    }

    cancelPress() {
        window.clearTimeout(this.pressTimer);
        this.pressTimer = null;
    }

    async onSubmit(event) {
        const form = event.target;

        if (form === this.composer) {
            event.preventDefault();
            this.publish(form);

            return;
        }

        if (form.matches('[data-memory-comment-form]')) {
            event.preventDefault();
            this.comment(form);

            return;
        }

        if (form.matches('[data-memory-remove-form]')) {
            event.preventDefault();
            this.remove(form);
        }
    }

    async comment(form) {
        const textarea = form.querySelector('textarea');
        const button = form.querySelector('[type="submit"]');

        if (textarea.value.trim() === '' || button.disabled) {
            return;
        }

        button.disabled = true;
        textarea.setCustomValidity('');

        try {
            const data = await Request.post(form.action, new FormData(form));

            document.querySelectorAll(`[data-memory-comments="${CSS.escape(data.thread)}"]`).forEach((list) => {
                const node = this.fragment(data.html).firstElementChild;

                if (node) {
                    node.classList.add('is-new');
                    list.append(node);
                }
            });
            this.updateCounter(data);
            textarea.value = '';
            this.autogrow(textarea);
            this.closeMention();
        } catch (error) {
            textarea.setCustomValidity(error.message);
            textarea.reportValidity();
            textarea.addEventListener('input', () => textarea.setCustomValidity(''), { once: true });
        } finally {
            button.disabled = false;
        }
    }

    updateCounter({ thread, count, counter }) {
        if (!thread) {
            return;
        }

        document.querySelectorAll(`[data-memory-comment-count="${CSS.escape(thread)}"]`).forEach((node) => {
            node.textContent = counter;
            node.hidden = count === 0;
        });
        document.querySelectorAll(`[data-memory-thread="${CSS.escape(thread)}"] [data-memory-thread-empty]`).forEach((node) => {
            node.hidden = count > 0;
        });
    }

    async remove(form) {
        const button = document.querySelector(`[form="${form.id}"][type="submit"]`);

        if (button) {
            button.disabled = true;
        }

        try {
            const data = await Request.post(form.action, new FormData(form));

            document.querySelectorAll(`[id="${CSS.escape(data.removed)}"]`).forEach((node) => node.remove());
            this.updateCounter(data);

            if (typeof data.latest === 'string') {
                document.querySelectorAll(`[data-memory-post] [data-memory-comments="${CSS.escape(data.thread)}"]`).forEach((list) => {
                    list.replaceChildren(this.fragment(data.latest));
                    list.closest('[data-memory-post]').querySelectorAll('[data-memory-more-comments]').forEach((button) => {
                        button.hidden = !data.more;
                    });
                });
            }
            this.refreshEmpty();

            if (data.removed.startsWith('memory-post-')) {
                this.refreshRecent();

                if (this.album?.closest('dialog')?.open) {
                    this.openAlbum();
                }
            }

            Modal.instances.get(form.closest('dialog'))?.close();

            if (data.removed.startsWith('memory-post-') && this.sheet?.open && this.sheetBody.querySelector(`[data-memory-thread-post="${CSS.escape(data.removed.slice(12))}"]`)) {
                this.sheet.close();
            }

            if (data.removed.startsWith('memory-post-') && this.viewer?.open && this.slides.some((slide) => slide.thread.includes(`/memories/${data.removed.slice(12)}/`))) {
                this.viewer.close();
            }
        } catch {
            form.submit();
        } finally {
            if (button) {
                button.disabled = false;
            }
        }
    }

    async loadMore(link) {
        if (link.getAttribute('aria-busy') === 'true') {
            return;
        }

        link.setAttribute('aria-busy', 'true');

        try {
            const { html, next } = await Request.get(link.href);

            this.posts.append(this.fragment(html));

            if (next) {
                link.href = next;
            } else {
                link.remove();
            }
        } catch {
            window.location.href = link.href;
        } finally {
            link.removeAttribute('aria-busy');
        }
    }

    onInput(event) {
        const textarea = event.target;

        if (!(textarea instanceof HTMLTextAreaElement)) {
            return;
        }

        if (textarea.matches('[data-memory-autogrow]')) {
            this.autogrow(textarea);
        }

        if (textarea.form === this.composer) {
            this.showError(null);
        }

        if (textarea.closest('[data-memory-mention]')) {
            this.searchMention(textarea);
        }
    }

    resizeFields() {
        this.element.querySelectorAll('[data-memory-autogrow]').forEach((textarea) => {
            if (textarea.getClientRects().length) {
                this.autogrow(textarea);
            }
        });
    }

    autogrow(textarea) {
        if (!textarea || CSS.supports('field-sizing', 'content')) {
            return;
        }

        textarea.style.height = 'auto';
        textarea.style.height = `${textarea.scrollHeight}px`;
    }

    searchMention(textarea) {
        const before = textarea.value.slice(0, textarea.selectionStart);
        const match = before.match(/(?:^|\s)@([^\s@]{0,30}(?: [^\s@]{0,30})?)$/u);

        if (!match) {
            this.closeMention();

            return;
        }

        const query = Memory.normalize(match[1]);
        const results = this.members.filter((member) => {
            const name = Memory.normalize(member.name);

            return query === '' || name.startsWith(query) || name.split(/\s+/).some((word) => word.startsWith(query));
        }).slice(0, Memory.MENTION_LIMIT);

        this.mention = { textarea, start: before.length - match[1].length - 1, end: before.length, results, active: 0 };
        this.renderMention();
    }

    renderMention() {
        const { textarea, results, active } = this.mention;
        const field = textarea.closest('[data-memory-mention]');
        let list = field.querySelector('.memory-mention-list');

        if (!list) {
            list = document.createElement('div');
            list.className = 'memory-mention-list';
            list.setAttribute('role', 'listbox');
            field.append(list);
        }

        if (results.length === 0) {
            const empty = document.createElement('p');

            empty.className = 'memory-mention-list__empty';
            empty.textContent = Text.get('memory.mention.empty', {}, this.element);
            list.replaceChildren(empty);
            list.hidden = false;

            return;
        }

        list.replaceChildren(...results.map((member, index) => {
            const item = document.createElement('button');
            const avatar = document.createElement('span');
            const name = document.createElement('span');

            item.type = 'button';
            item.className = `memory-mention-list__item${index === active ? ' is-active' : ''}`;
            item.dataset.mentionIndex = String(index);
            item.setAttribute('role', 'option');
            item.setAttribute('aria-selected', String(index === active));
            item.tabIndex = -1;

            avatar.className = 'memory-avatar memory-avatar--sm';
            avatar.setAttribute('aria-hidden', 'true');

            if (member.avatar) {
                const image = document.createElement('img');

                image.src = member.avatar;
                image.alt = '';
                avatar.append(image);
            } else {
                avatar.textContent = Memory.initials(member.name);
            }

            name.textContent = member.name;
            item.append(avatar, name);

            return item;
        }));
        list.hidden = false;
    }

    chooseMention(index) {
        const { textarea, start, end, results } = this.mention;
        const member = results[index];

        if (!member) {
            return;
        }

        const insert = `@${member.name} `;

        textarea.value = textarea.value.slice(0, start) + insert + textarea.value.slice(end);
        textarea.focus();
        textarea.setSelectionRange(start + insert.length, start + insert.length);
        this.closeMention();
        this.autogrow(textarea);
    }

    closeMention() {
        if (!this.mention) {
            return;
        }

        const list = this.mention.textarea.closest('[data-memory-mention]')?.querySelector('.memory-mention-list');

        if (list) {
            list.hidden = true;
        }

        this.mention = null;
    }

    onFocusOut(event) {
        if (this.mention && event.target === this.mention.textarea && !event.relatedTarget?.closest('.memory-mention-list')) {
            window.setTimeout(() => {
                if (this.mention && document.activeElement !== this.mention.textarea) {
                    this.closeMention();
                }
            }, 150);
        }
    }

    onKeydown(event) {
        const textarea = event.target;

        if (this.mention && textarea === this.mention.textarea && this.mention.results.length) {
            const count = this.mention.results.length;

            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                this.mention.active = (this.mention.active + (event.key === 'ArrowDown' ? 1 : -1) + count) % count;
                this.renderMention();

                return;
            }

            if (event.key === 'Enter' || event.key === 'Tab') {
                event.preventDefault();
                this.chooseMention(this.mention.active);

                return;
            }
        }

        if (this.mention && event.key === 'Escape') {
            event.preventDefault();
            event.stopPropagation();
            this.closeMention();

            return;
        }

        if (event.key === 'Enter' && !event.shiftKey && textarea instanceof HTMLTextAreaElement && textarea.closest('[data-memory-comment-form]')) {
            event.preventDefault();
            textarea.closest('form').requestSubmit();

            return;
        }

        if (this.viewer?.open && !(textarea instanceof HTMLTextAreaElement) && (event.key === 'ArrowLeft' || event.key === 'ArrowRight')) {
            event.preventDefault();
            this.go(this.index + this.sign * (event.key === 'ArrowRight' ? 1 : -1));
        }
    }

    bindViewer() {
        if (!this.viewer) {
            return;
        }

        this.track = this.viewer.querySelector('[data-memory-viewer-track]');
        this.thread = this.viewer.querySelector('[data-memory-viewer-thread]');
        this.position = this.viewer.querySelector('[data-memory-viewer-position]');
        this.dots = this.viewer.querySelector('[data-memory-viewer-dots]');
        this.previous = this.viewer.querySelector('[data-memory-viewer-previous]');
        this.next = this.viewer.querySelector('[data-memory-viewer-next]');

        this.track.addEventListener('scroll', () => {
            window.clearTimeout(this.scrollTimer);
            this.scrollTimer = window.setTimeout(() => this.onScroll(), Memory.SCROLL_DELAY);
        }, { passive: true });
        this.viewer.addEventListener('close', () => this.onViewerClose());
    }

    openMedia(id) {
        for (const gallery of document.querySelectorAll('[data-memory-gallery]')) {
            const media = Text.parse(gallery.dataset.media);
            const index = Array.isArray(media) ? media.findIndex((item) => item.id === id) : -1;

            if (index >= 0) {
                this.openViewer(media, index);

                return;
            }
        }
    }

    get sign() {
        return getComputedStyle(this.track).direction === 'rtl' ? -1 : 1;
    }

    openViewer(slides, index) {
        if (!this.viewer || !Array.isArray(slides) || slides.length === 0) {
            return;
        }

        this.slides = slides;
        this.index = -1;
        this.track.replaceChildren(...slides.map((slide) => {
            const wrapper = document.createElement('div');
            const media = document.createElement(slide.type === 'video' ? 'video' : 'img');

            wrapper.className = 'memory-viewer__slide';

            if (media instanceof HTMLVideoElement) {
                media.controls = true;
                media.playsInline = true;
                media.preload = slides.length > Memory.MAX_DOTS ? 'none' : 'metadata';
            } else {
                media.alt = '';
                media.decoding = 'async';
                media.loading = 'lazy';
            }

            media.src = slide.src;

            wrapper.append(media);

            return wrapper;
        }));
        this.dots.replaceChildren(...slides.map(() => document.createElement('span')));

        const multiple = slides.length > 1;

        this.previous.hidden = !multiple;
        this.next.hidden = !multiple;
        this.dots.hidden = !multiple || slides.length > Memory.MAX_DOTS;

        if (!this.viewer.open) {
            this.viewer.showModal();
        }

        this.track.scrollTo({ left: this.sign * this.track.clientWidth * index, behavior: 'instant' });
        this.select(index);
    }

    go(index) {
        if (index < 0 || index >= this.slides.length) {
            return;
        }

        const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        this.track.scrollTo({ left: this.sign * this.track.clientWidth * index, behavior: reduce ? 'instant' : 'smooth' });
        this.select(index);
    }

    onScroll() {
        if (!this.viewer.open || this.track.clientWidth === 0) {
            return;
        }

        this.select(Math.round(Math.abs(this.track.scrollLeft) / this.track.clientWidth));
    }

    select(index) {
        index = Math.max(0, Math.min(index, this.slides.length - 1));

        if (index === this.index) {
            return;
        }

        this.index = index;
        this.track.querySelectorAll('video').forEach((video, position) => {
            if (position !== index) {
                video.pause();
            }
        });
        this.position.textContent = this.slides.length > 1
            ? Text.get('memory.viewer.position', { current: String(index + 1), total: String(this.slides.length) }, this.element)
            : '';
        [...this.dots.children].forEach((dot, position) => dot.classList.toggle('is-active', position === index));
        this.previous.disabled = index === 0;
        this.next.disabled = index === this.slides.length - 1;
        this.loadThread(this.slides[index].thread);
    }

    async loadThread(url) {
        this.threadRequest?.abort();

        const controller = new AbortController();

        this.threadRequest = controller;
        this.thread.setAttribute('aria-busy', 'true');

        try {
            const { html } = await Request.get(url, {}, { signal: controller.signal });

            if (this.threadRequest === controller) {
                this.thread.replaceChildren(this.fragment(html));
            }
        } catch (error) {
            if (error.name !== 'AbortError' && this.threadRequest === controller) {
                const message = document.createElement('p');

                message.className = 'memory-thread__empty';
                message.textContent = Text.get('memory.thread.error', {}, this.element);
                this.thread.replaceChildren(message);
            }
        } finally {
            if (this.threadRequest === controller) {
                this.thread.removeAttribute('aria-busy');
                this.threadRequest = null;
            }
        }
    }

    onViewerClose() {
        this.threadRequest?.abort();
        this.closeMention();
        this.track.querySelectorAll('video').forEach((video) => video.pause());
        this.track.replaceChildren();
        this.thread.replaceChildren();
        this.slides = [];
        this.index = 0;
    }
}

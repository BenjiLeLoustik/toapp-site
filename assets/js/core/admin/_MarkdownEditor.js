import Request from '@helper/Request';
import MarkdownEmphasis from '@core/admin/MarkdownEmphasis';

export default class MarkdownEditor {
    static SELECTOR = '[data-component="markdown-editor"]';
    static WORD_BEFORE = /[\p{L}\p{N}_]*$/u;
    static WORD_AFTER = /^[\p{L}\p{N}_]*/u;

    static instances = new WeakMap();

    static mount(root = document) {
        return [...root.querySelectorAll(MarkdownEditor.SELECTOR)].map((element) => (
            MarkdownEditor.instances.get(element) ?? new MarkdownEditor(element)
        ));
    }

    constructor(element) {
        this.element = element;
        this.input = element.querySelector('[data-markdown-input]');
        this.tools = element.querySelector('[data-markdown-tools]');
        this.toggle = element.querySelector('[data-markdown-toggle]');
        this.output = element.querySelector('[data-markdown-preview]');
        this.error = element.querySelector('[data-markdown-error]');

        MarkdownEditor.instances.set(element, this);

        this.tools.addEventListener('click', (event) => this.apply(event.target.closest('button')));
        this.toggle.addEventListener('click', () => this.switch());
    }

    apply(button) {
        if (!button) {
            return;
        }

        const { markdownStyle, markdownLine, markdownBefore, markdownAfter, markdownSample } = button.dataset;

        if (markdownLine) {
            this.prefix(markdownLine);
        } else if (markdownStyle) {
            this.emphasize(markdownStyle, markdownSample);
        } else {
            this.surround(markdownBefore, markdownAfter, markdownSample);
        }
    }

    emphasize(style, sample) {
        const { start, end } = this.selection();

        if (start === end) {
            const mark = MarkdownEmphasis.MARKS[style];

            this.surround(mark, mark, sample);

            return;
        }

        const block = this.lines(start, end);
        const result = MarkdownEmphasis.toggle(block.text, start - block.start, end - block.start, style);

        if (result) {
            this.replace(block.start, block.end, result.text);
            this.input.setSelectionRange(block.start + result.start, block.start + result.end);
        }
    }

    surround(before, after, sample) {
        const { start, end } = this.selection();
        const text = this.input.value.slice(start, end) || sample;

        this.replace(start, end, `${before}${text}${after}`);
        this.input.setSelectionRange(start + before.length, start + before.length + text.length);
    }

    prefix(mark) {
        const { selectionStart, selectionEnd } = this.input;
        const block = this.lines(selectionStart, selectionEnd);
        const lines = block.text.split('\n');
        const filled = lines.filter((line) => line.trim() !== '');
        const active = filled.length > 0 && filled.every((line) => line.startsWith(mark));
        const text = lines.map((line) => {
            if (line.trim() === '' && lines.length > 1) {
                return line;
            }

            return active ? line.slice(mark.length) : `${mark}${line.replace(MarkdownEditor.kind(mark), '')}`;
        }).join('\n');

        this.replace(block.start, block.end, text);

        if (lines.length > 1) {
            this.input.setSelectionRange(block.start, block.start + text.length);
        }
    }

    selection() {
        const { selectionStart, selectionEnd, value } = this.input;

        if (selectionStart === selectionEnd) {
            const before = value.slice(0, selectionStart).match(MarkdownEditor.WORD_BEFORE)[0].length;
            const after = value.slice(selectionEnd).match(MarkdownEditor.WORD_AFTER)[0].length;

            return { start: selectionStart - before, end: selectionEnd + after };
        }

        const text = value.slice(selectionStart, selectionEnd);

        if (text.trim() === '') {
            return { start: selectionEnd, end: selectionEnd };
        }

        return {
            start: selectionStart + text.length - text.trimStart().length,
            end: selectionEnd - text.length + text.trimEnd().length,
        };
    }

    lines(from, to) {
        const { value } = this.input;
        const start = from === 0 ? 0 : value.lastIndexOf('\n', from - 1) + 1;
        const next = value.indexOf('\n', to);
        const end = next === -1 ? value.length : next;

        return { start, end, text: value.slice(start, end) };
    }

    static kind(mark) {
        if (mark.startsWith('#')) {
            return /^#{1,6}\s+/;
        }

        return mark.startsWith('>') ? /^>\s?/ : /^(?:[-*+]|\d+[.)])\s+/;
    }

    replace(start, end, text) {
        this.input.focus();
        this.input.setSelectionRange(start, end);

        if (!document.execCommand('insertText', false, text)) {
            this.input.setRangeText(text, start, end, 'end');
            this.input.dispatchEvent(new Event('input', { bubbles: true }));
        }
    }

    async switch() {
        this.error.hidden = true;

        if (!this.output.hidden) {
            this.show(false);

            return;
        }

        this.toggle.disabled = true;

        try {
            const { html } = await Request.post(this.element.dataset.previewUrl, { content: this.input.value });
            this.output.innerHTML = html;
            this.show(true);
        } catch (error) {
            this.error.textContent = error.message;
            this.error.hidden = false;
        } finally {
            this.toggle.disabled = false;
        }
    }

    show(preview) {
        this.output.hidden = !preview;
        this.input.hidden = preview;
        this.tools.inert = preview;
        this.toggle.setAttribute('aria-pressed', String(preview));
    }
}

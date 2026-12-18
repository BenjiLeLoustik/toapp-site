export default class MarkdownEmphasis {
    static MARKS = { bold: '**', italic: '*' };
    static PREFIX = /^(?:\s*(?:[-*+]|\d+[.)]|#{1,6})\s+|\s*>\s?)*/;
    static RULE = /^\s*(?:\*\s*){3,}$/;
    static TOKEN = /\\.|`[^`]+`|!\[[^\]]*\]\([^)]*\)|\]\([^)]*\)|\*+|[\s\S]/gu;

    static toggle(text, start, end, style) {
        let offset = 0;
        const lines = text.split('\n').map((line) => {
            const atoms = MarkdownEmphasis.parse(line, offset);

            offset += line.length + 1;

            return atoms;
        });
        const selected = lines.flat().filter((atom) => (
            !atom.fixed && !atom.space && atom.from < end && atom.from + atom.text.length > start
        ));

        if (selected.length === 0) {
            return null;
        }

        const active = selected.every((atom) => atom[style]);
        const first = selected[0];
        const last = selected[selected.length - 1];

        lines.flat().forEach((atom) => {
            if (!atom.fixed && atom.from >= first.from && atom.from <= last.from) {
                atom[style] = !active;
            }
        });

        return MarkdownEmphasis.write(lines, first, last);
    }

    static parse(line, offset) {
        const prefix = MarkdownEmphasis.RULE.test(line) ? line : line.match(MarkdownEmphasis.PREFIX)[0];
        const tokens = [...line.slice(prefix.length).matchAll(MarkdownEmphasis.TOKEN)].map((match) => ({
            text: match[0],
            from: offset + prefix.length + match.index,
            space: /^\s$/.test(match[0]),
            fixed: false,
            bold: false,
            italic: false,
        }));
        const atoms = MarkdownEmphasis.read(tokens);

        return prefix === '' ? atoms : [{ text: prefix, from: offset, fixed: true }, ...atoms];
    }

    static read(tokens) {
        const literal = new Set();

        while (true) {
            const opened = { bold: null, italic: null };
            const atoms = [];

            tokens.forEach((token, index) => {
                if (!/^\*{1,3}$/.test(token.text) || literal.has(token) || MarkdownEmphasis.isAlone(tokens, index)) {
                    atoms.push({ ...token, bold: opened.bold !== null, italic: opened.italic !== null });

                    return;
                }

                if (token.text.length !== 1) {
                    opened.bold = opened.bold ? null : token;
                }

                if (token.text.length !== 2) {
                    opened.italic = opened.italic ? null : token;
                }
            });

            const unclosed = [opened.bold, opened.italic].filter(Boolean);

            if (unclosed.length === 0) {
                return atoms;
            }

            unclosed.forEach((token) => literal.add(token));
        }
    }

    static isAlone(tokens, index) {
        return (tokens[index - 1]?.space ?? true) && (tokens[index + 1]?.space ?? true);
    }

    static write(lines, first, last) {
        const result = { text: '', start: 0, end: 0 };

        lines.forEach((atoms, index) => {
            result.text += index > 0 ? '\n' : '';
            MarkdownEmphasis.writeLine(atoms, result, first, last);
        });

        return result;
    }

    static writeLine(atoms, result, first, last) {
        const open = [];
        const close = (wanted) => {
            while (open.some((style) => !wanted(style))) {
                result.text += MarkdownEmphasis.MARKS[open.pop()];
            }
        };

        atoms.forEach((atom, index) => {
            const next = atom.space ? atoms.slice(index).find((item) => !item.space) : atom;

            close((style) => Boolean(atom[style] && next?.[style]));

            if (!atom.space && !atom.fixed) {
                Object.keys(MarkdownEmphasis.MARKS)
                    .filter((style) => atom[style] && !open.includes(style))
                    .sort((a, b) => MarkdownEmphasis.reach(atoms, index, b) - MarkdownEmphasis.reach(atoms, index, a))
                    .forEach((style) => {
                        open.push(style);
                        result.text += MarkdownEmphasis.MARKS[style];
                    });
            }

            if (atom === first) {
                result.start = result.text.length;
            }

            result.text += atom.text;

            if (atom === last) {
                result.end = result.text.length;
            }
        });

        close(() => false);
    }

    static reach(atoms, index, style) {
        const end = atoms.findIndex((atom, position) => position > index && !atom[style]);

        return end === -1 ? atoms.length : end;
    }
}

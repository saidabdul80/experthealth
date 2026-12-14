/**
 * Splits a guide answer into blocks the page can show: paragraphs, lists,
 * fenced code (including diagrams) and tables. The text is never treated as
 * HTML.
 */
export type ReplyBlock =
    | { kind: 'paragraph'; text: string; heading: boolean }
    | { kind: 'list'; ordered: boolean; start: number; items: string[] }
    | { kind: 'code'; language: string; code: string; closed: boolean }
    | { kind: 'table'; header: string[]; rows: string[][] };

export type InlinePart = { kind: 'text' | 'bold' | 'code'; text: string };

const FENCE = /^\s*```\s*([\w+-]*)\s*$/;
const UNORDERED = /^\s*[-•*]\s+/;
const ORDERED = /^\s*(\d+)[.)]\s+/;
const TABLE_ROW = /^\s*\|.*\|\s*$/;
const TABLE_RULE = /^\s*\|?\s*:?-{2,}:?\s*(\|\s*:?-{2,}:?\s*)*\|?\s*$/;

function cells(row: string): string[] {
    return row
        .trim()
        .replace(/^\||\|$/g, '')
        .split('|')
        .map((cell) => cell.trim());
}

export function replyBlocks(text: string): ReplyBlock[] {
    const lines = text.split('\n');
    const blocks: ReplyBlock[] = [];

    for (let index = 0; index < lines.length; index++) {
        const line = lines[index];
        const fence = line.match(FENCE);

        if (fence) {
            const code: string[] = [];
            let closed = false;

            for (index++; index < lines.length; index++) {
                if (/^\s*```\s*$/.test(lines[index])) {
                    closed = true;
                    break;
                }

                code.push(lines[index]);
            }

            blocks.push({
                kind: 'code',
                language: fence[1].toLowerCase(),
                code: code.join('\n'),
                closed,
            });
            continue;
        }

        if (TABLE_ROW.test(line) && TABLE_RULE.test(lines[index + 1] ?? '')) {
            const header = cells(line);
            const rows: string[][] = [];

            for (index += 2; TABLE_ROW.test(lines[index] ?? ''); index++) {
                rows.push(cells(lines[index]));
            }

            index--;
            blocks.push({ kind: 'table', header, rows });
            continue;
        }

        const ordered = line.match(ORDERED);

        if (ordered || UNORDERED.test(line)) {
            const item = line.replace(ordered ? ORDERED : UNORDERED, '').trim();
            const previous = blocks.at(-1);

            if (previous?.kind === 'list' && previous.ordered === !!ordered) {
                previous.items.push(item);
            } else {
                blocks.push({
                    kind: 'list',
                    ordered: !!ordered,
                    start: ordered ? Number(ordered[1]) : 1,
                    items: [item],
                });
            }

            continue;
        }

        if (line.trim() !== '') {
            const trimmed = line.trim();
            blocks.push({
                kind: 'paragraph',
                text: trimmed,
                heading: /^\*\*[^*]+\*\*:?$/.test(trimmed),
            });
        }
    }

    return blocks;
}

/** Code spans first, then bold text outside them. */
export function inlineParts(text: string): InlinePart[] {
    return text.split('`').flatMap((piece, position): InlinePart[] =>
        position % 2
            ? [{ kind: 'code', text: piece }]
            : piece
                  .split('**')
                  .map((part, inner): InlinePart => ({
                      kind: inner % 2 ? 'bold' : 'text',
                      text: part,
                  }))
                  .filter((part) => part.text !== ''),
    );
}

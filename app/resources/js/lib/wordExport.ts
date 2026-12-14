import type { Paragraph as ParagraphType, Table as TableType } from 'docx';
import { drawDiagram, saveFile, svgToPng } from '@/lib/diagrams';
import { inlineParts, replyBlocks } from '@/lib/replyBlocks';
import type { ReplyBlock } from '@/lib/replyBlocks';

export type ExportMessage = { role: 'user' | 'assistant'; content: string };

/** Usable page area of an A4 or Letter page with normal margins, at 96 dpi. */
const MAX_WIDTH = 600;
const MAX_HEIGHT = 860;

/** A file name from the first words of a question. */
function fileNameFrom(text: string, fallback: string): string {
    const words = text
        .toLowerCase()
        .replace(/[^a-z0-9\s-]/g, '')
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 7)
        .join('-');

    return `${words || fallback}.docx`;
}

/**
 * Saves a conversation as a Word document. Questions become headings; answers
 * keep their lists, tables and code, and diagrams become pictures.
 */
export async function downloadWord(
    title: string,
    messages: ExportMessage[],
    fileName: string,
): Promise<void> {
    const {
        AlignmentType,
        Document,
        HeadingLevel,
        ImageRun,
        LevelFormat,
        Packer,
        Paragraph,
        ShadingType,
        Table,
        TableCell,
        TableRow,
        TextRun,
        WidthType,
    } = await import('docx');
    let listCount = 0;

    const runs = (text: string, bold = false) =>
        inlineParts(text).map(
            (part) =>
                new TextRun({
                    text: part.text,
                    bold: bold || part.kind === 'bold',
                    font: part.kind === 'code' ? 'Consolas' : undefined,
                }),
        );

    const codeLines = (label: string, code: string): ParagraphType[] => [
        new Paragraph({
            spacing: { before: 120 },
            children: [new TextRun({ text: label, italics: true, size: 18 })],
        }),
        ...code.split('\n').map(
            (line) =>
                new Paragraph({
                    shading: { type: ShadingType.CLEAR, fill: 'F2F6F4' },
                    children: [
                        new TextRun({ text: line, font: 'Consolas', size: 19 }),
                    ],
                }),
        ),
        new Paragraph({}),
    ];

    async function diagram(code: string): Promise<ParagraphType[]> {
        try {
            const image = await svgToPng(await drawDiagram(code));
            const scale = Math.min(
                1,
                MAX_WIDTH / image.width,
                MAX_HEIGHT / image.height,
            );

            return [
                new Paragraph({
                    alignment: AlignmentType.CENTER,
                    spacing: { before: 120, after: 120 },
                    children: [
                        new ImageRun({
                            type: 'png',
                            data: await image.blob.arrayBuffer(),
                            transformation: {
                                width: Math.round(image.width * scale),
                                height: Math.round(image.height * scale),
                            },
                            altText: {
                                name: 'Diagram',
                                title: 'Diagram',
                                description: code,
                            },
                        }),
                    ],
                }),
            ];
        } catch {
            return codeLines('Diagram (Mermaid code)', code);
        }
    }

    function table(
        header: string[],
        rows: string[][],
    ): (ParagraphType | TableType)[] {
        const row = (cells: string[], heading: boolean) =>
            new TableRow({
                tableHeader: heading,
                children: header.map(
                    (_, column) =>
                        new TableCell({
                            margins: {
                                top: 60,
                                bottom: 60,
                                left: 100,
                                right: 100,
                            },
                            shading: heading
                                ? { type: ShadingType.CLEAR, fill: 'E8EFEC' }
                                : undefined,
                            children: [
                                new Paragraph({
                                    children: runs(
                                        cells[column] ?? '',
                                        heading,
                                    ),
                                }),
                            ],
                        }),
                ),
            });

        return [
            new Table({
                width: { size: 100, type: WidthType.PERCENTAGE },
                rows: [
                    row(header, true),
                    ...rows.map((cells) => row(cells, false)),
                ],
            }),
            new Paragraph({}),
        ];
    }

    async function block(
        item: ReplyBlock,
    ): Promise<(ParagraphType | TableType)[]> {
        switch (item.kind) {
            case 'paragraph':
                return [
                    item.heading
                        ? new Paragraph({
                              heading: HeadingLevel.HEADING_3,
                              children: runs(
                                  item.text
                                      .replace(/\*\*/g, '')
                                      .replace(/:$/, ''),
                              ),
                          })
                        : new Paragraph({
                              spacing: { after: 120 },
                              children: runs(item.text),
                          }),
                ];
            case 'list': {
                const instance = ++listCount;

                return item.items.map(
                    (text) =>
                        new Paragraph({
                            children: runs(text),
                            ...(item.ordered
                                ? {
                                      numbering: {
                                          reference: 'ordered',
                                          level: 0,
                                          instance,
                                      },
                                  }
                                : { bullet: { level: 0 } }),
                        }),
                );
            }
            case 'table':
                return table(item.header, item.rows);
            case 'code':
                return item.language === 'mermaid'
                    ? diagram(item.code)
                    : codeLines(
                          item.language === 'pseudocode'
                              ? 'Pseudocode'
                              : item.language
                                ? item.language.toUpperCase()
                                : 'Text',
                          item.code,
                      );
        }
    }

    const children: (ParagraphType | TableType)[] = [
        new Paragraph({ heading: HeadingLevel.TITLE, text: title }),
    ];

    for (const message of messages) {
        if (message.role === 'user') {
            children.push(
                new Paragraph({
                    heading: HeadingLevel.HEADING_2,
                    children: [new TextRun(message.content)],
                }),
            );
            continue;
        }

        for (const item of replyBlocks(message.content)) {
            children.push(...(await block(item)));
        }
    }

    const document = new Document({
        title,
        creator: title,
        styles: {
            default: { document: { run: { font: 'Calibri', size: 22 } } },
        },
        numbering: {
            config: [
                {
                    reference: 'ordered',
                    levels: [
                        {
                            level: 0,
                            format: LevelFormat.DECIMAL,
                            text: '%1.',
                            alignment: AlignmentType.START,
                            style: {
                                paragraph: {
                                    indent: { left: 720, hanging: 360 },
                                },
                            },
                        },
                    ],
                },
            ],
        },
        sections: [{ children }],
    });

    saveFile(await Packer.toBlob(document), fileName);
}

/** Saves one answer, titled with the question asked before it. */
export function downloadAnswer(
    messages: ExportMessage[],
    index: number,
): Promise<void> {
    const asked = messages[index - 1];
    const title =
        asked?.role === 'user' ? asked.content : 'Guide assistant answer';

    return downloadWord(
        title,
        [messages[index]],
        fileNameFrom(title, 'guide-answer'),
    );
}

/** Saves the whole conversation. */
export function downloadChat(messages: ExportMessage[]): Promise<void> {
    return downloadWord(
        'ExpertHealth guide assistant',
        messages,
        `guide-chat-${new Date().toISOString().slice(0, 10)}.docx`,
    );
}

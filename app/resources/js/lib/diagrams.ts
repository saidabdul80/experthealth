import type { Mermaid } from 'mermaid';

let loading: Promise<Mermaid> | null = null;
let count = 0;

/**
 * Loads the diagram library on first use, styled with the site's colours.
 * Strict mode escapes labels and disables scripts and links in diagrams.
 */
function library(): Promise<Mermaid> {
    loading ??= import('mermaid').then(({ default: mermaid }) => {
        const style = getComputedStyle(document.documentElement);
        const colour = (name: string) => style.getPropertyValue(name).trim();

        mermaid.initialize({
            startOnLoad: false,
            securityLevel: 'strict',
            suppressErrorRendering: true,
            htmlLabels: false,
            theme: 'base',
            fontFamily: getComputedStyle(document.body).fontFamily,
            themeVariables: {
                primaryColor: colour('--color-brand-50'),
                primaryBorderColor: colour('--color-brand-600'),
                primaryTextColor: colour('--color-ink'),
                secondaryColor: colour('--color-well'),
                tertiaryColor: colour('--color-canvas'),
                lineColor: colour('--color-soft'),
                textColor: colour('--color-ink'),
                fontSize: '14px',
            },
            flowchart: { htmlLabels: false, curve: 'basis' },
        });

        return mermaid;
    });

    return loading;
}

/** Resolves to the diagram as SVG text, or rejects when it cannot be drawn. */
export async function drawDiagram(code: string): Promise<string> {
    const mermaid = await library();
    await mermaid.parse(code);
    const { svg } = await mermaid.render(`guide-diagram-${++count}`, code);

    return svg;
}

export function saveFile(blob: Blob, name: string): void {
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = name;
    link.click();
    URL.revokeObjectURL(url);
}

export function downloadSvg(svg: string): void {
    saveFile(new Blob([svg], { type: 'image/svg+xml' }), 'diagram.svg');
}

export type DiagramImage = { blob: Blob; width: number; height: number };

/**
 * A white-backed PNG at twice the drawn size. Width and height are the drawn
 * size, for placing the image in a document.
 */
export function svgToPng(svg: string): Promise<DiagramImage> {
    const parsed = new DOMParser().parseFromString(svg, 'image/svg+xml');
    const box = parsed.documentElement
        .getAttribute('viewBox')
        ?.split(/[\s,]+/)
        .map(Number);
    const width = Math.ceil(box?.[2] ?? 800);
    const height = Math.ceil(box?.[3] ?? 600);
    parsed.documentElement.setAttribute('width', String(width));
    parsed.documentElement.setAttribute('height', String(height));
    const source = new XMLSerializer().serializeToString(parsed);

    return new Promise((resolve, reject) => {
        const image = new Image();
        image.onload = () => {
            const canvas = document.createElement('canvas');
            canvas.width = width * 2;
            canvas.height = height * 2;
            const context = canvas.getContext('2d');

            if (!context) {
                reject(new Error('Canvas unavailable'));

                return;
            }

            context.fillStyle = '#ffffff';
            context.fillRect(0, 0, canvas.width, canvas.height);
            context.scale(2, 2);
            context.drawImage(image, 0, 0, width, height);
            canvas.toBlob((blob) => {
                if (blob) {
                    resolve({ blob, width, height });
                } else {
                    reject(new Error('Image unavailable'));
                }
            }, 'image/png');
        };
        image.onerror = () => reject(new Error('Image unavailable'));
        image.src = `data:image/svg+xml;charset=utf-8,${encodeURIComponent(source)}`;
    });
}

export async function downloadPng(svg: string): Promise<void> {
    saveFile((await svgToPng(svg)).blob, 'diagram.png');
}

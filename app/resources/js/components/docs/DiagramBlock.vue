<script setup lang="ts">
import { ref, watch } from 'vue';
import CodeBlock from '@/components/docs/CodeBlock.vue';
import AppIcon from '@/components/base/AppIcon.vue';
import AppModal from '@/components/base/AppModal.vue';
import { toast } from '@/composables/useToast';
import { downloadPng, downloadSvg, drawDiagram } from '@/lib/diagrams';

const props = defineProps<{ code: string; complete: boolean }>();

const svg = ref('');
const failed = ref(false);
const showCode = ref(false);
const enlarged = ref(false);

watch(
    () => [props.code, props.complete] as const,
    async ([code, complete]) => {
        if (!complete) {
            return;
        }

        try {
            svg.value = await drawDiagram(code);
            failed.value = false;
        } catch {
            svg.value = '';
            failed.value = true;
        }
    },
    { immediate: true },
);

async function copy(): Promise<void> {
    try {
        await navigator.clipboard.writeText(props.code);
        toast.success('Diagram code copied.');
    } catch {
        toast.error('Copying is blocked here. Use Show code instead.');
    }
}

async function png(): Promise<void> {
    try {
        await downloadPng(svg.value);
    } catch {
        toast.error('The image could not be made. Download the SVG instead.');
    }
}

const action =
    'inline-flex items-center gap-1 rounded-md px-1.5 py-1 hover:bg-well hover:text-ink';
</script>

<template>
    <p
        v-if="!complete"
        role="status"
        class="flex items-center gap-2 rounded-xl border border-dashed border-line-strong p-4 text-sm text-soft"
    >
        <span
            class="size-3.5 animate-spin rounded-full border-2 border-brand-200 border-t-brand-600"
            aria-hidden="true"
        />Drawing the diagram…
    </p>
    <div v-else-if="failed" class="flex flex-col gap-2">
        <p class="text-sm text-soft">
            This diagram could not be drawn. Its code is below: paste it into
            any Mermaid editor, or ask again.
        </p>
        <CodeBlock language="mermaid" :code="code" />
    </div>
    <figure
        v-else
        class="overflow-hidden rounded-xl border border-line bg-surface"
    >
        <button
            type="button"
            class="block w-full overflow-x-auto p-3 text-left [&_svg]:mx-auto [&_svg]:h-auto [&_svg]:max-w-full"
            aria-label="Enlarge the diagram"
            @click="enlarged = true"
            v-html="svg"
        />
        <figcaption
            class="flex flex-wrap items-center gap-1 border-t border-line px-2 py-1.5 text-xs font-medium text-soft"
        >
            <button type="button" :class="action" @click="enlarged = true">
                <AppIcon name="search" class="size-3.5" />Enlarge
            </button>
            <button type="button" :class="action" @click="png">
                <AppIcon name="file" class="size-3.5" />PNG
            </button>
            <button type="button" :class="action" @click="downloadSvg(svg)">
                <AppIcon name="file" class="size-3.5" />SVG
            </button>
            <button type="button" :class="action" @click="copy">
                <AppIcon name="copy" class="size-3.5" />Copy code
            </button>
            <button
                type="button"
                :class="[action, 'ml-auto']"
                :aria-expanded="showCode"
                @click="showCode = !showCode"
            >
                {{ showCode ? 'Hide code' : 'Show code' }}
            </button>
        </figcaption>
        <div v-if="showCode" class="border-t border-line p-2">
            <CodeBlock language="mermaid" :code="code" />
        </div>
    </figure>
    <AppModal
        :open="enlarged"
        title="Diagram"
        size="lg"
        @close="enlarged = false"
    >
        <div
            class="overflow-auto [&_svg]:mx-auto [&_svg]:h-auto [&_svg]:max-w-none"
            v-html="svg"
        />
    </AppModal>
</template>

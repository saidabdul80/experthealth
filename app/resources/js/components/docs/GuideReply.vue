<script setup lang="ts">
import { computed } from 'vue';
import CodeBlock from '@/components/docs/CodeBlock.vue';
import DiagramBlock from '@/components/docs/DiagramBlock.vue';
import InlineText from '@/components/docs/InlineText.vue';
import { replyBlocks } from '@/lib/replyBlocks';

const props = defineProps<{ text: string }>();
const blocks = computed(() => replyBlocks(props.text));
</script>

<template>
    <div class="flex flex-col gap-2 text-[15px] leading-relaxed break-words">
        <template v-for="(block, index) in blocks" :key="index">
            <DiagramBlock
                v-if="block.kind === 'code' && block.language === 'mermaid'"
                :code="block.code"
                :complete="block.closed"
            />
            <CodeBlock
                v-else-if="block.kind === 'code'"
                :language="block.language"
                :code="block.code"
            />
            <div
                v-else-if="block.kind === 'table'"
                class="overflow-x-auto rounded-xl border border-line"
            >
                <table class="w-full text-left text-sm">
                    <thead class="bg-canvas">
                        <tr>
                            <th
                                v-for="(cell, column) in block.header"
                                :key="column"
                                class="border-b border-line px-3 py-2 font-semibold"
                            >
                                <InlineText :text="cell" />
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        <tr v-for="(row, line) in block.rows" :key="line">
                            <td
                                v-for="(cell, column) in row"
                                :key="column"
                                class="px-3 py-2 align-top"
                            >
                                <InlineText :text="cell" />
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <component
                :is="block.ordered ? 'ol' : 'ul'"
                v-else-if="block.kind === 'list'"
                :start="block.ordered ? block.start : undefined"
                :class="[
                    'flex flex-col gap-0.5 pl-5 marker:text-brand-600',
                    block.ordered ? 'list-decimal' : 'list-disc',
                ]"
            >
                <li v-for="(item, position) in block.items" :key="position">
                    <InlineText :text="item" />
                </li>
            </component>
            <p
                v-else-if="block.kind === 'paragraph'"
                :class="block.heading && index > 0 && 'mt-2'"
            >
                <InlineText :text="block.text" />
            </p>
        </template>
    </div>
</template>

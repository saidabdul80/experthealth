<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{ text: string }>();

type Block = { kind: 'text' | 'list'; lines: string[] };

const LIST_ITEM = /^\s*(?:[-•*]|\d+[.)])\s+/;

/** Short lists and bold terms only. Nothing is ever rendered as HTML. */
const blocks = computed(() =>
    props.text
        .split('\n')
        .filter((line) => line.trim() !== '')
        .reduce<Block[]>((all, line) => {
            const kind = LIST_ITEM.test(line) ? 'list' : 'text';
            const content = line.replace(LIST_ITEM, '').trim();
            const previous = all.at(-1);

            if (kind === 'list' && previous?.kind === 'list') {
                previous.lines.push(content);
            } else {
                all.push({ kind, lines: [content] });
            }

            return all;
        }, []),
);

/** Odd parts sit between a pair of markers. */
function parts(line: string): string[] {
    return line.split('**');
}
</script>

<template>
    <div class="flex flex-col gap-1.5 text-[15px] leading-relaxed break-words">
        <template v-for="(block, index) in blocks" :key="index">
            <ul
                v-if="block.kind === 'list'"
                class="flex list-disc flex-col gap-0.5 pl-5 marker:text-brand-600"
            >
                <li v-for="(line, item) in block.lines" :key="item">
                    <template
                        v-for="(part, position) in parts(line)"
                        :key="position"
                    >
                        <strong v-if="position % 2" class="font-semibold">{{
                            part
                        }}</strong>
                        <template v-else>{{ part }}</template>
                    </template>
                </li>
            </ul>
            <p v-else>
                <template
                    v-for="(part, position) in parts(block.lines[0] ?? '')"
                    :key="position"
                >
                    <strong v-if="position % 2" class="font-semibold">{{
                        part
                    }}</strong>
                    <template v-else>{{ part }}</template>
                </template>
            </p>
        </template>
    </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { inlineParts } from '@/lib/replyBlocks';

const props = defineProps<{ text: string }>();
const parts = computed(() => inlineParts(props.text));
</script>

<template>
    <template v-for="(part, index) in parts" :key="index">
        <strong v-if="part.kind === 'bold'" class="font-semibold">{{
            part.text
        }}</strong>
        <code
            v-else-if="part.kind === 'code'"
            class="rounded bg-well px-1 py-0.5 font-mono text-[0.9em]"
            >{{ part.text }}</code
        >
        <template v-else>{{ part.text }}</template>
    </template>
</template>

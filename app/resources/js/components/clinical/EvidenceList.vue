<script setup lang="ts">
import AppIcon from '@/components/base/AppIcon.vue';
import type { IconName } from '@/components/base/AppIcon.vue';

defineProps<{
    title: string;
    items: string[];
    kind: 'for' | 'against' | 'missing';
}>();

const icons: Record<'for' | 'against' | 'missing', IconName> = {
    for: 'check',
    against: 'x',
    missing: 'help',
};

const tones = {
    for: 'text-brand-700',
    against: 'text-red-700',
    missing: 'text-faint',
};
</script>

<template>
    <div v-if="items.length" class="flex flex-col gap-1">
        <p class="eyebrow">{{ title }}</p>
        <ul class="flex flex-col gap-1">
            <li
                v-for="item in items"
                :key="item"
                class="flex items-start gap-2 text-sm leading-snug"
            >
                <AppIcon
                    :name="icons[kind]"
                    :class="['mt-0.5 size-4', tones[kind]]"
                />
                <span class="min-w-0 break-words">{{ item }}</span>
            </li>
        </ul>
    </div>
</template>

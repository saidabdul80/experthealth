<script setup lang="ts">
import AppIcon from '@/components/base/AppIcon.vue';
import { safeExternalUrl } from '@/lib/format';
import type { AssessmentSource } from '@/types';

defineProps<{ sources: AssessmentSource[]; cited: string[] }>();
</script>

<template>
    <ul class="flex flex-col gap-1">
        <li
            v-for="source in sources.filter((item) =>
                cited.includes(item.source_id),
            )"
            :id="`source-${source.source_id}`"
            :key="source.source_id"
        >
            <details class="group">
                <summary
                    class="flex cursor-pointer list-none items-start gap-2 py-1 text-[13px] hover:text-brand-700 [&::-webkit-details-marker]:hidden"
                >
                    <AppIcon name="file" class="mt-0.5 size-3.5 text-faint" />
                    <span class="min-w-0">
                        <span class="font-medium">{{ source.title }}</span>
                        <span v-if="source.section" class="text-soft">
                            · {{ source.section }}</span
                        >
                    </span>
                </summary>
                <div
                    class="ml-5.5 flex flex-col gap-2 rounded-lg bg-canvas p-3 text-[13px] leading-relaxed"
                >
                    <p class="whitespace-pre-line text-soft">
                        {{ source.excerpt }}
                    </p>
                    <p class="text-xs text-faint">
                        <template v-if="source.source_version"
                            >{{ source.source_version }}
                        </template>
                        <a
                            v-if="safeExternalUrl(source.source_url)"
                            :href="safeExternalUrl(source.source_url)"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="text-brand-700 underline"
                            >Open original</a
                        >
                    </p>
                </div>
            </details>
        </li>
    </ul>
</template>

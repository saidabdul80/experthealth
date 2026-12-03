<script setup lang="ts">
import AppBadge from '@/components/base/AppBadge.vue';
import AppIcon from '@/components/base/AppIcon.vue';
import UrgencyBadge from '@/components/base/UrgencyBadge.vue';
import EvidenceList from '@/components/clinical/EvidenceList.vue';
import type { RuleFinding } from '@/types';

defineProps<{ rule: RuleFinding }>();
</script>

<template>
    <details class="group rounded-xl open:bg-canvas">
        <summary
            class="flex cursor-pointer list-none items-center gap-2 rounded-xl px-2 py-2 hover:bg-canvas [&::-webkit-details-marker]:hidden"
        >
            <AppIcon
                name="chevron-right"
                class="size-4 text-faint transition-transform group-open:rotate-90"
            />
            <span class="min-w-0 flex-1 text-sm font-medium">
                {{ rule.name }}
            </span>
            <AppBadge :tone="rule.outcome === 'matched' ? 'brand' : 'neutral'">
                {{ rule.outcome === 'matched' ? 'Matched' : 'Possible' }}
            </AppBadge>
        </summary>
        <div class="flex flex-col gap-3 px-3 pt-1 pb-3 pl-8">
            <div class="flex flex-wrap gap-1.5">
                <UrgencyBadge :urgency="rule.urgency" />
                <AppBadge v-if="rule.is_demo" tone="violet"
                    >Demo rule, unreviewed</AppBadge
                >
            </div>
            <p v-if="rule.summary" class="text-sm leading-relaxed text-pretty">
                {{ rule.summary }}
            </p>
            <EvidenceList
                title="Supporting"
                kind="for"
                :items="rule.supporting"
            />
            <EvidenceList
                title="Contradicting"
                kind="against"
                :items="rule.contradicting"
            />
            <EvidenceList
                title="Missing"
                kind="missing"
                :items="rule.missing"
            />
            <div
                v-if="rule.suggested_investigations.length"
                class="flex flex-col gap-1"
            >
                <p class="eyebrow">Suggested investigations</p>
                <p class="text-sm">
                    {{ rule.suggested_investigations.join(', ') }}
                </p>
            </div>
            <ul
                v-if="rule.considerations.length"
                class="flex list-disc flex-col gap-1 pl-4 text-sm leading-snug"
            >
                <li v-for="item in rule.considerations" :key="item">
                    {{ item }}
                </li>
            </ul>
            <p class="text-xs text-faint">
                <template v-if="rule.disease">{{ rule.disease }}, </template
                >version {{ rule.version }}
                <template v-if="rule.source_reference">
                    · {{ rule.source_reference }}</template
                >
            </p>
        </div>
    </details>
</template>

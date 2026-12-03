<script setup lang="ts">
import { computed } from 'vue';
import PanelSection from '@/components/clinical/PanelSection.vue';
import RuleItem from '@/components/clinical/RuleItem.vue';
import { plural } from '@/lib/format';
import type { RuleFinding } from '@/types';

const props = defineProps<{ rules: RuleFinding[] }>();

const matched = computed(() =>
    props.rules.filter((rule) => rule.outcome === 'matched'),
);
const possible = computed(() =>
    props.rules.filter((rule) => rule.outcome === 'possible'),
);
</script>

<template>
    <PanelSection
        title="Rules"
        :count="matched.length"
        help="Matched means every condition was met. Possible means nothing contradicts the rule yet but some findings are missing. Open a rule to see its evidence."
    >
        <p v-if="matched.length === 0" class="text-sm text-soft">
            No rule matches the recorded findings.
        </p>
        <ul v-else class="-mx-1 flex flex-col gap-1">
            <li v-for="rule in matched" :key="rule.id">
                <RuleItem :rule="rule" />
            </li>
        </ul>
        <details v-if="possible.length" class="mt-2">
            <summary
                class="cursor-pointer text-[13px] text-soft hover:text-ink"
            >
                {{ plural(possible.length, 'possible rule') }}, findings missing
            </summary>
            <ul class="-mx-1 mt-1 flex flex-col gap-1">
                <li v-for="rule in possible" :key="rule.id">
                    <RuleItem :rule="rule" />
                </li>
            </ul>
        </details>
    </PanelSection>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import AppBadge from '@/components/base/AppBadge.vue';
import AppIcon from '@/components/base/AppIcon.vue';
import HelpTip from '@/components/base/HelpTip.vue';
import UrgencyBadge from '@/components/base/UrgencyBadge.vue';
import EvidenceList from '@/components/clinical/EvidenceList.vue';
import PanelSection from '@/components/clinical/PanelSection.vue';
import SourceList from '@/components/clinical/SourceList.vue';
import { useAssistant } from '@/composables/useAssistant';
import { useOptions } from '@/composables/useOptions';
import { formatDateTime } from '@/lib/format';
import type { Assessment } from '@/types';

const assistant = useAssistant();

const props = defineProps<{
    assessment: Assessment | null;
    /** A newer assessment is being prepared. */
    updating?: boolean;
}>();

const statuses = useOptions('assessment_statuses');

const output = computed(() => props.assessment?.output ?? null);
const statusLabel = computed(
    () =>
        statuses.value.find(
            (option) => option.value === output.value?.assessment_status,
        )?.label,
);

/** Everything the assistant cited that the server verified it had been given. */
const cited = computed(() => {
    if (!output.value) {
        return [];
    }

    return [
        ...new Set([
            ...output.value.source_ids,
            ...output.value.differential_diagnoses.flatMap(
                (item) => item.source_ids,
            ),
            ...output.value.management_considerations.flatMap(
                (item) => item.source_ids,
            ),
        ]),
    ];
});
</script>

<template>
    <PanelSection
        :title="`${assistant.short_name} suggestions`"
        provisional
        help="Computer-generated text for a clinician to check. Dashed outlines mark it. It is not a diagnosis. It can be wrong or incomplete, and it carries no confidence score because a reliable one is not possible."
    >
        <template #icon>
            <AppIcon name="sparkle" class="size-[18px] text-brand-600" />
        </template>
        <template v-if="updating" #actions>
            <span
                class="mr-2 size-4 animate-spin rounded-full border-2 border-brand-600 border-r-transparent"
                role="img"
                aria-label="Updating"
            />
        </template>
        <p v-if="!assessment" class="text-sm text-soft">
            Ask the {{ assistant.short_name }} a question or run an assessment
            to see suggestions here.
        </p>

        <div
            v-else-if="assessment.status === 'failed'"
            class="flex gap-3 rounded-xl bg-canvas p-3 text-sm"
        >
            <AppIcon name="info" class="mt-px size-[18px] text-soft" />
            <p class="text-pretty">
                {{ assessment.failure_message }} The safety alerts and rules
                above are complete and still apply.
            </p>
        </div>

        <p
            v-else-if="!output"
            class="flex items-center gap-2 text-sm text-soft"
        >
            This assessment is still running.
        </p>

        <div
            v-else
            :class="[
                'flex flex-col gap-4 transition-opacity',
                updating && 'opacity-60',
            ]"
        >
            <div class="flex flex-wrap items-center gap-1.5">
                <UrgencyBadge :urgency="assessment.urgency" />
                <AppBadge
                    :tone="
                        output.assessment_status === 'urgent_review'
                            ? 'red'
                            : 'neutral'
                    "
                    >{{ statusLabel }}</AppBadge
                >
                <span
                    v-if="assessment.is_demo_fixture"
                    class="inline-flex items-center gap-1"
                >
                    <AppBadge tone="violet">Demo fixture</AppBadge>
                    <HelpTip
                        label="Demo fixture"
                        :text="`This text was written by hand for demonstration. The ${assistant.short_name} did not produce it.`"
                    />
                </span>
            </div>

            <p class="text-sm leading-relaxed text-pretty">
                {{ output.summary }}
            </p>

            <EvidenceList
                title="Red flags"
                kind="against"
                :items="output.red_flags"
            />

            <div
                v-if="output.follow_up_questions.length"
                class="flex flex-col gap-1.5"
            >
                <p class="eyebrow">Questions to ask</p>
                <ul
                    class="flex list-disc flex-col gap-1 pl-4 text-sm leading-snug"
                >
                    <li
                        v-for="question in output.follow_up_questions"
                        :key="question"
                    >
                        {{ question }}
                    </li>
                </ul>
            </div>

            <div
                v-if="output.differential_diagnoses.length"
                class="flex flex-col gap-2"
            >
                <p class="eyebrow">Conditions to consider</p>
                <details
                    v-for="item in output.differential_diagnoses"
                    :key="item.condition"
                    class="group rounded-xl bg-canvas"
                >
                    <summary
                        class="flex cursor-pointer list-none items-center gap-2 px-3 py-2.5 text-sm font-medium [&::-webkit-details-marker]:hidden"
                    >
                        <span class="min-w-0 flex-1">{{ item.condition }}</span>
                        <AppIcon
                            name="chevron-down"
                            class="size-4 text-faint transition-transform group-open:rotate-180"
                        />
                    </summary>
                    <div class="flex flex-col gap-3 px-3 pb-3">
                        <p class="text-sm leading-relaxed text-pretty">
                            {{ item.reasoning }}
                        </p>
                        <EvidenceList
                            title="Supporting"
                            kind="for"
                            :items="item.supporting_findings"
                        />
                        <EvidenceList
                            title="Contradicting"
                            kind="against"
                            :items="item.contradictory_findings"
                        />
                        <EvidenceList
                            title="Missing"
                            kind="missing"
                            :items="item.missing_evidence"
                        />
                        <p
                            v-if="item.source_ids.length === 0"
                            class="text-xs text-faint"
                        >
                            No approved source was cited for this suggestion.
                        </p>
                    </div>
                </details>
            </div>

            <div
                v-if="output.recommended_investigations.length"
                class="flex flex-col gap-1.5"
            >
                <p class="eyebrow">Suggested investigations</p>
                <ul class="flex flex-col gap-1.5">
                    <li
                        v-for="item in output.recommended_investigations"
                        :key="item.name"
                        class="text-sm leading-snug"
                    >
                        <span class="font-medium">{{ item.name }}</span>
                        <span class="text-soft">: {{ item.rationale }}</span>
                    </li>
                </ul>
            </div>

            <div
                v-if="output.management_considerations.length"
                class="flex flex-col gap-1.5"
            >
                <p class="eyebrow">Management to consider</p>
                <ul
                    class="flex list-disc flex-col gap-1 pl-4 text-sm leading-snug"
                >
                    <li
                        v-for="item in output.management_considerations"
                        :key="item.text"
                    >
                        {{ item.text }}
                    </li>
                </ul>
            </div>

            <div v-if="output.referral_advice" class="flex flex-col gap-1">
                <p class="eyebrow">Referral</p>
                <p class="text-sm leading-relaxed">
                    {{ output.referral_advice }}
                </p>
            </div>

            <div v-if="cited.length" class="flex flex-col gap-1">
                <p class="flex items-center gap-1 eyebrow">
                    Sources
                    <HelpTip
                        label="Sources"
                        text="Only passages from published documents in this system's knowledge base. Citations the server could not verify are removed."
                    />
                </p>
                <SourceList :sources="assessment.sources" :cited="cited" />
            </div>

            <EvidenceList
                title="Limitations"
                kind="missing"
                :items="output.limitations"
            />

            <p class="border-t border-line pt-3 text-xs text-faint">
                Provisional, for clinician review.
                {{ formatDateTime(assessment.created_at) }}
            </p>
        </div>
    </PanelSection>
</template>

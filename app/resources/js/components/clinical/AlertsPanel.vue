<script setup lang="ts">
import AppBadge from '@/components/base/AppBadge.vue';
import AppIcon from '@/components/base/AppIcon.vue';
import PanelSection from '@/components/clinical/PanelSection.vue';
import { useAssistant } from '@/composables/useAssistant';
import type { SafetyAlert } from '@/types';

const assistant = useAssistant();

defineProps<{ alerts: SafetyAlert[] }>();

function isEmergency(alert: SafetyAlert): boolean {
    return alert.urgency === 'emergency_review';
}
</script>

<template>
    <PanelSection
        id="safety-alerts"
        title="Safety alerts"
        :count="alerts.length"
        :help="`Fixed checks and safety rules that run on every save. They do not depend on the ${assistant.short_name}, and its output cannot lower them. No alert does not mean no risk.`"
    >
        <p v-if="alerts.length === 0" class="text-sm text-soft">
            No configured check was triggered by the recorded findings.
        </p>
        <ul v-else class="flex flex-col gap-2.5">
            <li
                v-for="alert in alerts"
                :key="`${alert.source}-${alert.code}`"
                :class="[
                    'relative flex gap-3 overflow-hidden rounded-xl py-3.5 pr-3.5 pl-4.5 before:absolute before:inset-y-0 before:left-0 before:w-1',
                    isEmergency(alert)
                        ? 'bg-red-50 text-red-950 before:bg-red-600'
                        : 'bg-amber-50 text-amber-950 before:bg-amber-500',
                ]"
            >
                <AppIcon
                    name="alert"
                    :class="[
                        'mt-px size-[18px]',
                        isEmergency(alert) ? 'text-red-700' : 'text-amber-700',
                    ]"
                />
                <div class="flex min-w-0 flex-col gap-1">
                    <p class="font-semibold">
                        {{ alert.title }}
                        <span class="sr-only">{{
                            isEmergency(alert)
                                ? '(emergency review)'
                                : '(prompt review)'
                        }}</span>
                    </p>
                    <p class="text-sm leading-relaxed text-pretty">
                        {{ alert.message }}
                    </p>
                    <p
                        v-if="alert.evidence.length"
                        class="text-[13px] opacity-80"
                    >
                        Because: {{ alert.evidence.join('; ') }}
                    </p>
                    <div v-if="alert.source === 'demo_rule'">
                        <AppBadge tone="violet">Demo rule, unreviewed</AppBadge>
                    </div>
                </div>
            </li>
        </ul>
    </PanelSection>
</template>

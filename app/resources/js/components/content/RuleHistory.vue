<script setup lang="ts">
import AppButton from '@/components/base/AppButton.vue';
import PanelSection from '@/components/clinical/PanelSection.vue';
import { formatDateTime } from '@/lib/format';
import type { Rule } from '@/types';

defineProps<{ rule: Rule; canDelete: boolean }>();

const emit = defineEmits<{ remove: [] }>();
</script>

<template>
    <PanelSection title="History">
        <dl class="flex flex-col gap-3 text-sm">
            <div>
                <dt class="eyebrow">Author</dt>
                <dd>{{ rule.created_by ?? 'Seeded demo data' }}</dd>
            </div>
            <div v-if="rule.reviewed_by">
                <dt class="eyebrow">Last review</dt>
                <dd>
                    {{ rule.reviewed_by }},
                    {{ formatDateTime(rule.reviewed_at) }}
                </dd>
            </div>
            <div v-if="rule.review_notes">
                <dt class="eyebrow">Review notes</dt>
                <dd class="whitespace-pre-line">{{ rule.review_notes }}</dd>
            </div>
            <div>
                <dt class="eyebrow">Updated</dt>
                <dd>{{ formatDateTime(rule.updated_at) }}</dd>
            </div>
        </dl>
        <AppButton
            v-if="canDelete"
            class="mt-4"
            variant="ghost"
            size="sm"
            icon="trash"
            @click="emit('remove')"
            >Delete draft</AppButton
        >
    </PanelSection>
</template>

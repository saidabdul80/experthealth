<script setup lang="ts">
import { computed, ref } from 'vue';
import HelpTip from '@/components/base/HelpTip.vue';
import SearchInput from '@/components/base/SearchInput.vue';
import SegmentedControl from '@/components/base/SegmentedControl.vue';
import { useOptions } from '@/composables/useOptions';
import type { SymptomInput } from '@/lib/clinical';
import type { CatalogueItem, Presence, Severity } from '@/types';

const props = defineProps<{ symptoms: CatalogueItem[] }>();
const model = defineModel<SymptomInput[]>({ required: true });

const search = ref('');

const byId = computed(
    () => new Map(model.value.map((item) => [item.symptom_id, item])),
);

const visible = computed(() => {
    const term = search.value.trim().toLowerCase();

    return props.symptoms.filter((symptom) =>
        symptom.name.toLowerCase().includes(term),
    );
});

const severities = useOptions('severities');

const presenceOptions: { value: Presence; label: string }[] = [
    { value: 'present', label: 'Present' },
    { value: 'absent', label: 'Absent' },
    { value: 'unknown', label: 'Not asked' },
];

function setPresence(symptomId: number, presence: Presence | null): void {
    const others = model.value.filter((item) => item.symptom_id !== symptomId);

    if (presence === null || presence === 'unknown') {
        model.value = others;

        return;
    }

    const current = byId.value.get(symptomId);
    model.value = [
        ...others,
        {
            symptom_id: symptomId,
            presence,
            duration_days:
                presence === 'present'
                    ? (current?.duration_days ?? null)
                    : null,
            severity:
                presence === 'present' ? (current?.severity ?? null) : null,
            notes: current?.notes ?? null,
        },
    ];
}

function patch(symptomId: number, changes: Partial<SymptomInput>): void {
    model.value = model.value.map((item) =>
        item.symptom_id === symptomId ? { ...item, ...changes } : item,
    );
}

function duration(event: Event): number | null {
    const value = (event.target as HTMLInputElement).valueAsNumber;

    return Number.isNaN(value) ? null : value;
}
</script>

<template>
    <div class="flex flex-col gap-3">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <SearchInput v-model="search" placeholder="Find a symptom" />
            <p class="flex items-center gap-1.5 text-[13px] text-soft">
                {{ model.length }} recorded
                <HelpTip
                    label="Recording symptoms"
                    text="Mark a symptom absent only if you asked about it. Anything left as not asked is treated as missing information, never as absent."
                />
            </p>
        </div>

        <ul
            class="max-h-96 divide-y divide-line overflow-y-auto rounded-xl border border-line"
        >
            <li
                v-for="symptom in visible"
                :key="symptom.id"
                class="flex flex-col gap-3 px-4 py-2.5"
            >
                <div
                    class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2"
                >
                    <span
                        :class="[
                            'text-sm',
                            byId.get(symptom.id)?.presence === 'present' &&
                                'font-medium',
                        ]"
                        >{{ symptom.name }}</span
                    >
                    <SegmentedControl
                        size="sm"
                        :label="symptom.name"
                        :options="presenceOptions"
                        :model-value="
                            byId.get(symptom.id)?.presence ?? 'unknown'
                        "
                        @update:model-value="setPresence(symptom.id, $event)"
                    />
                </div>
                <div
                    v-if="byId.get(symptom.id)?.presence === 'present'"
                    class="grid grid-cols-2 gap-3 sm:grid-cols-[8rem_9rem_1fr]"
                >
                    <label class="flex flex-col gap-1">
                        <span class="eyebrow">Days</span>
                        <input
                            type="number"
                            min="0"
                            max="3650"
                            class="field-input"
                            :value="byId.get(symptom.id)?.duration_days"
                            @input="
                                patch(symptom.id, {
                                    duration_days: duration($event),
                                })
                            "
                        />
                    </label>
                    <label class="flex flex-col gap-1">
                        <span class="eyebrow">Severity</span>
                        <select
                            class="field-input"
                            :value="byId.get(symptom.id)?.severity ?? ''"
                            @change="
                                patch(symptom.id, {
                                    severity: ((
                                        $event.target as HTMLSelectElement
                                    ).value || null) as Severity | null,
                                })
                            "
                        >
                            <option value="">Not recorded</option>
                            <option
                                v-for="option in severities"
                                :key="option.value"
                                :value="option.value"
                            >
                                {{ option.label }}
                            </option>
                        </select>
                    </label>
                    <label class="col-span-2 flex flex-col gap-1 sm:col-span-1">
                        <span class="eyebrow">Note</span>
                        <input
                            type="text"
                            maxlength="500"
                            class="field-input"
                            :value="byId.get(symptom.id)?.notes ?? ''"
                            @input="
                                patch(symptom.id, {
                                    notes: ($event.target as HTMLInputElement)
                                        .value,
                                })
                            "
                        />
                    </label>
                </div>
            </li>
            <li
                v-if="visible.length === 0"
                class="px-4 py-6 text-center text-sm text-soft"
            >
                No symptom matches “{{ search }}”.
            </li>
        </ul>
    </div>
</template>

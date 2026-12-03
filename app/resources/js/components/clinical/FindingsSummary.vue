<script setup lang="ts">
import { computed } from 'vue';
import { vitalReadings } from '@/lib/clinical';
import { formatFullDateTime, formatDuration } from '@/lib/format';
import type { Consultation } from '@/types';

const props = defineProps<{ consultation: Consultation }>();

const present = computed(() =>
    props.consultation.symptoms
        .filter((item) => item.presence === 'present')
        .map((item) => {
            const detail = [item.severity, formatDuration(item.duration_days)]
                .filter(Boolean)
                .join(', ');

            return detail === '' ? item.name : `${item.name} (${detail})`;
        }),
);
const absent = computed(() =>
    props.consultation.symptoms
        .filter((item) => item.presence === 'absent')
        .map((item) => item.name),
);
const background = computed(() =>
    (props.consultation.patient.medical_histories ?? []).map(
        (item) => `${item.description} (${item.type})`,
    ),
);

const rows = computed(() =>
    [
        { label: 'Complaint', lines: [props.consultation.chief_complaint] },
        { label: 'History', lines: [props.consultation.history] },
        { label: 'Examination', lines: [props.consultation.examination_notes] },
        { label: 'Present', lines: [present.value.join(', ')] },
        { label: 'Absent', lines: [absent.value.join(', ')] },
        {
            label: 'Vital signs',
            lines: props.consultation.vitals.map(
                (item) =>
                    `${formatFullDateTime(item.recorded_at)}: ${vitalReadings(
                        item,
                    )
                        .map(
                            (reading) =>
                                `${reading.label} ${reading.value} ${reading.unit}`,
                        )
                        .join(', ')}`,
            ),
        },
        {
            label: 'Investigations',
            lines: props.consultation.investigations.map((item) =>
                [`${item.name}:`, item.result ?? item.status, item.unit]
                    .filter(Boolean)
                    .join(' '),
            ),
        },
        { label: 'Background', lines: background.value },
    ].map((row) => ({ ...row, lines: row.lines.filter(Boolean) })),
);
</script>

<template>
    <dl class="flex flex-col gap-3 text-sm leading-relaxed">
        <template v-for="row in rows" :key="row.label">
            <div v-if="row.lines.length">
                <dt class="eyebrow">{{ row.label }}</dt>
                <dd
                    v-for="line in row.lines"
                    :key="String(line)"
                    class="break-words whitespace-pre-line"
                >
                    {{ line }}
                </dd>
            </div>
        </template>
    </dl>
</template>

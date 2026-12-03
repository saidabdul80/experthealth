import type { Presence, Severity, VitalMeasure, Vitals } from '@/types';

export type VitalField = {
    key: VitalMeasure;
    label: string;
    short: string;
    unit: string;
    step: number;
    min: number;
    max: number;
};

export const VITAL_FIELDS: VitalField[] = [
    {
        key: 'temperature_c',
        label: 'Temperature',
        short: 'Temp',
        unit: '°C',
        step: 0.1,
        min: 25,
        max: 45,
    },
    {
        key: 'systolic_bp',
        label: 'Systolic BP',
        short: 'Sys',
        unit: 'mmHg',
        step: 1,
        min: 40,
        max: 300,
    },
    {
        key: 'diastolic_bp',
        label: 'Diastolic BP',
        short: 'Dia',
        unit: 'mmHg',
        step: 1,
        min: 20,
        max: 200,
    },
    {
        key: 'pulse',
        label: 'Pulse',
        short: 'Pulse',
        unit: '/min',
        step: 1,
        min: 20,
        max: 250,
    },
    {
        key: 'respiratory_rate',
        label: 'Respiratory rate',
        short: 'Resp',
        unit: '/min',
        step: 1,
        min: 4,
        max: 120,
    },
    {
        key: 'spo2',
        label: 'Oxygen saturation',
        short: 'SpO₂',
        unit: '%',
        step: 1,
        min: 40,
        max: 100,
    },
    {
        key: 'weight_kg',
        label: 'Weight',
        short: 'Weight',
        unit: 'kg',
        step: 0.1,
        min: 0.3,
        max: 400,
    },
    {
        key: 'height_cm',
        label: 'Height',
        short: 'Height',
        unit: 'cm',
        step: 0.1,
        min: 20,
        max: 250,
    },
];

export type VitalsInput = Record<VitalMeasure, number | '' | null>;

export function emptyVitals(): VitalsInput {
    return Object.fromEntries(
        VITAL_FIELDS.map((field) => [field.key, null]),
    ) as VitalsInput;
}

/** Number inputs report a cleared field as an empty string. */
export function cleanVitals(
    vitals: VitalsInput,
): Record<VitalMeasure, number | null> {
    return Object.fromEntries(
        VITAL_FIELDS.map((field) => [
            field.key,
            vitals[field.key] === '' ? null : vitals[field.key],
        ]),
    ) as Record<VitalMeasure, number | null>;
}

export function hasVitals(vitals: VitalsInput): boolean {
    return Object.values(cleanVitals(vitals)).some((value) => value !== null);
}

/** Readings in display order, with blood pressure joined into one value. */
export function vitalReadings(
    vitals: Vitals,
): { label: string; value: string; unit: string }[] {
    const readings: { label: string; value: string; unit: string }[] = [];

    for (const field of VITAL_FIELDS) {
        const value = vitals[field.key];

        if (value === null || field.key === 'diastolic_bp') {
            continue;
        }

        readings.push(
            field.key === 'systolic_bp'
                ? {
                      label: 'BP',
                      value: `${value}/${vitals.diastolic_bp ?? '?'}`,
                      unit: field.unit,
                  }
                : {
                      label: field.short,
                      value: String(value),
                      unit: field.unit,
                  },
        );
    }

    return readings;
}

export type LatestReading = {
    key: VitalMeasure;
    label: string;
    value: string;
    unit: string;
    recordedAt: string;
    previous: string | null;
};

/**
 * The most recent value of each measure, as the rules read it, with the value
 * before it. Expects the newest record first.
 */
export function latestReadings(records: Vitals[]): LatestReading[] {
    return VITAL_FIELDS.filter((field) => field.key !== 'diastolic_bp').flatMap(
        (field) => {
            const [latest, before] = records.filter(
                (record) => record[field.key] !== null,
            );

            if (!latest) {
                return [];
            }

            const isPressure = field.key === 'systolic_bp';
            const text = (record: Vitals): string =>
                isPressure
                    ? `${record.systolic_bp}/${record.diastolic_bp ?? '?'}`
                    : String(record[field.key]);

            return [
                {
                    key: field.key,
                    label: isPressure ? 'Blood pressure' : field.label,
                    value: text(latest),
                    unit: field.unit,
                    recordedAt: latest.recorded_at,
                    previous: before ? text(before) : null,
                },
            ];
        },
    );
}

export type SymptomInput = {
    symptom_id: number;
    presence: Presence;
    duration_days: number | '' | null;
    severity: Severity | null;
    notes: string | null;
};

export function cleanSymptoms(symptoms: SymptomInput[]): SymptomInput[] {
    return symptoms.map((symptom) => ({
        ...symptom,
        duration_days:
            symptom.duration_days === '' ? null : symptom.duration_days,
        notes: symptom.notes?.trim() ? symptom.notes.trim() : null,
    }));
}

export const URGENCY_OPTIONS = [
    { value: 'routine_review', label: 'Routine review' },
    { value: 'prompt_review', label: 'Prompt review' },
    { value: 'emergency_review', label: 'Emergency review' },
    { value: 'undetermined', label: 'Undetermined' },
] as const;

export const HISTORY_TYPES = [
    { value: 'condition', label: 'Condition' },
    { value: 'allergy', label: 'Allergy' },
    { value: 'medication', label: 'Medication' },
    { value: 'other', label: 'Other' },
] as const;

<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppIcon from '@/components/base/AppIcon.vue';
import AvatarMark from '@/components/base/AvatarMark.vue';
import HelpTip from '@/components/base/HelpTip.vue';
import type { Patient } from '@/types';

/**
 * Keeps the patient's identity and allergies in view on every clinical screen,
 * so a record is never written against the wrong person.
 */
const props = defineProps<{
    patient: Patient;
    back: { href: string; label: string };
    page?: string;
    help?: string;
    sticky?: boolean;
}>();

const allergies = computed(
    () =>
        props.patient.medical_histories
            ?.filter((item) => item.type === 'allergy')
            .map((item) => item.description) ?? [],
);
</script>

<template>
    <header
        :class="[
            'band flex flex-col gap-3 py-4',
            sticky && 'xl:sticky xl:top-(--banner) xl:z-10',
        ]"
    >
        <Head :title="page ? `${page}: ${patient.name}` : patient.name" />
        <div class="flex flex-wrap items-center gap-x-6 gap-y-3">
            <div class="flex min-w-0 items-center gap-4">
                <AvatarMark
                    :name="patient.name"
                    size="lg"
                    class="hidden sm:flex"
                />
                <div class="flex min-w-0 flex-col">
                    <p
                        class="no-print flex items-center gap-1 text-[13px] text-soft"
                    >
                        <Link
                            :href="back.href"
                            class="-ml-1 inline-flex items-center gap-1 font-medium hover:text-brand-700"
                        >
                            <AppIcon name="chevron-left" class="size-4" />
                            {{ back.label }}
                        </Link>
                        <template v-if="page">
                            <span class="text-faint" aria-hidden="true">/</span>
                            {{ page }}
                            <HelpTip v-if="help" :label="page" :text="help" />
                        </template>
                    </p>
                    <h1 class="text-xl leading-tight font-semibold">
                        {{ patient.name }}
                    </h1>
                    <p
                        class="flex flex-wrap items-baseline gap-x-3 text-sm text-soft"
                    >
                        <span class="mono-id">{{
                            patient.patient_number
                        }}</span>
                        <span>{{ patient.age }}</span>
                        <span class="capitalize">{{ patient.sex }}</span>
                    </p>
                </div>
            </div>

            <div
                :class="[
                    'flex max-w-md min-w-0 items-start gap-2.5 border-l-2 pl-3.5 text-sm',
                    allergies.length ? 'border-red-600' : 'border-line-strong',
                ]"
            >
                <div class="min-w-0">
                    <p
                        :class="[
                            'text-[13px] font-medium',
                            allergies.length ? 'text-red-800' : 'text-faint',
                        ]"
                    >
                        Allergies
                    </p>
                    <p
                        :class="[
                            'break-words',
                            allergies.length ? 'font-medium' : 'text-soft',
                        ]"
                    >
                        {{
                            allergies.length
                                ? allergies.join('; ')
                                : 'None recorded'
                        }}
                    </p>
                </div>
            </div>

            <div
                v-if="$slots.default"
                class="no-print flex flex-wrap items-center gap-2 lg:ml-auto"
            >
                <slot />
            </div>
        </div>
        <slot name="alerts" />
    </header>
</template>

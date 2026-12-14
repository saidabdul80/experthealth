<script setup lang="ts">
import AppBadge from '@/components/base/AppBadge.vue';
import PermissionList from '@/components/admin/PermissionList.vue';
import type { Option } from '@/composables/useOptions';

defineProps<{ roles: Option[]; disabled?: boolean; name: string }>();
const model = defineModel<string>({ required: true });
</script>

<template>
    <div class="flex flex-col gap-2" role="radiogroup">
        <label
            v-for="role in roles"
            :key="role.value"
            :class="[
                'flex cursor-pointer gap-3 rounded-xl border p-3.5 transition-colors has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-brand-300',
                model === role.value
                    ? 'border-brand-500 bg-brand-50/60'
                    : 'border-line hover:border-line-strong',
                disabled && 'cursor-not-allowed opacity-60',
            ]"
        >
            <input
                v-model="model"
                type="radio"
                :name="name"
                :value="role.value"
                :disabled="disabled"
                class="mt-1 size-4 shrink-0 accent-brand-600"
            />
            <span class="flex min-w-0 flex-col gap-2">
                <span class="flex flex-wrap items-center gap-2">
                    <span class="font-medium">{{ role.label }}</span>
                    <AppBadge v-if="role.facility_name" tone="brand"
                        >Only at {{ role.facility_name }}</AppBadge
                    >
                    <AppBadge v-else-if="!role.is_system" tone="neutral"
                        >Custom</AppBadge
                    >
                </span>
                <span
                    v-if="role.description"
                    class="text-sm leading-relaxed text-soft"
                    >{{ role.description }}</span
                >
                <PermissionList
                    v-if="role.value !== 'administrator'"
                    :permissions="role.permissions ?? []"
                />
            </span>
        </label>
    </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import AppIcon from '@/components/base/AppIcon.vue';
import { useOptions } from '@/composables/useOptions';

const props = defineProps<{ permissions: string[] }>();

const all = useOptions('permissions');
const granted = computed(() =>
    all.value.filter((permission) =>
        props.permissions.includes(permission.value),
    ),
);
</script>

<template>
    <ul v-if="granted.length" class="flex flex-wrap gap-1.5">
        <li
            v-for="permission in granted"
            :key="permission.value"
            class="inline-flex items-center gap-1 rounded-md bg-well px-2 py-1 text-xs text-soft"
        >
            <AppIcon name="check" class="size-3 text-brand-600" />{{
                permission.label
            }}
        </li>
    </ul>
    <p v-else class="text-xs text-faint">No permissions yet.</p>
</template>

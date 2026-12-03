<script setup lang="ts">
import AppButton from '@/components/base/AppButton.vue';
import type { Paginated } from '@/lib/api';

defineProps<{ meta: Paginated<unknown>['meta'] | null }>();
const page = defineModel<number>({ required: true });
</script>

<template>
    <nav
        v-if="meta && meta.last_page > 1"
        class="flex items-center justify-between gap-3 border-t border-line px-5 py-3"
        aria-label="Pagination"
    >
        <p class="text-[13px] text-soft tabular-nums">
            {{ meta.from }}–{{ meta.to }} of {{ meta.total }}
        </p>
        <div class="flex gap-2">
            <AppButton
                variant="secondary"
                size="sm"
                :disabled="meta.current_page <= 1"
                @click="page = meta.current_page - 1"
            >
                Previous
            </AppButton>
            <AppButton
                variant="secondary"
                size="sm"
                :disabled="meta.current_page >= meta.last_page"
                @click="page = meta.current_page + 1"
            >
                Next
            </AppButton>
        </div>
    </nav>
</template>

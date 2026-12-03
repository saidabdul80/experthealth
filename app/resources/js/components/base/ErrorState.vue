<script setup lang="ts">
import AppButton from '@/components/base/AppButton.vue';
import EmptyState from '@/components/base/EmptyState.vue';
import type { ApiError } from '@/lib/api';

defineProps<{ error: ApiError }>();
defineEmits<{ retry: [] }>();
</script>

<template>
    <EmptyState
        icon="alert"
        :title="
            error.status === 404
                ? 'Nothing to show here'
                : 'Could not load this'
        "
        :text="error.message"
    >
        <AppButton
            v-if="error.status !== 404 && error.status !== 403"
            variant="secondary"
            size="sm"
            icon="refresh"
            @click="$emit('retry')"
        >
            Try again
        </AppButton>
    </EmptyState>
</template>

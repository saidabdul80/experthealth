<script setup lang="ts">
import AppButton from '@/components/base/AppButton.vue';
import type { ApiRoute } from '@/lib/api';
import { activate, deactivate, submit } from '@/routes/api/admin/rules';
import { store as storeVersion } from '@/routes/api/admin/rules/versions';
import type { Rule } from '@/types';

defineProps<{ rule: Rule; dirty: boolean; working: boolean }>();

const emit = defineEmits<{ act: [route: ApiRoute, message: string] }>();
</script>

<template>
    <div class="contents">
        <AppButton
            v-if="rule.status === 'draft' || rule.status === 'demo'"
            variant="secondary"
            :disabled="dirty"
            :loading="working"
            :title="dirty ? 'Save your changes first' : undefined"
            @click="emit('act', submit(rule.id), 'Sent for review.')"
            >Send for review</AppButton
        >
        <AppButton
            v-if="rule.status === 'approved' || rule.status === 'inactive'"
            :loading="working"
            @click="emit('act', activate(rule.id), 'Rule activated.')"
            >Activate</AppButton
        >
        <AppButton
            v-if="rule.status === 'active' || rule.status === 'demo'"
            variant="secondary"
            :loading="working"
            @click="emit('act', deactivate(rule.id), 'Rule deactivated.')"
            >Deactivate</AppButton
        >
        <AppButton
            v-if="!rule.editable"
            variant="secondary"
            icon="copy"
            :loading="working"
            @click="emit('act', storeVersion(rule.id), 'New version created.')"
            >New version</AppButton
        >
    </div>
</template>

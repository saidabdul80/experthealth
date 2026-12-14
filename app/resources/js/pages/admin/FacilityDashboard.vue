<script setup lang="ts">
import AppButton from '@/components/base/AppButton.vue';
import PageHeader from '@/components/base/PageHeader.vue';
import { useCurrentUser } from '@/composables/useCurrentUser';
import { facilities, users } from '@/routes/admin';

const { user, canPermission } = useCurrentUser();
</script>

<template>
    <div class="flex flex-col gap-6">
        <PageHeader
            :title="user?.facility?.name ?? 'Facility administration'"
            help="Manage this facility and its staff accounts. Your access is limited to this facility."
        />
        <section class="flex flex-wrap gap-3 panel p-5">
            <AppButton
                v-if="canPermission('users.manage').value"
                icon="users"
                :href="users.url()"
                >Manage users</AppButton
            >
            <AppButton
                v-if="canPermission('facilities.manage').value"
                variant="secondary"
                icon="building"
                :href="facilities.url()"
                >Facility details</AppButton
            >
        </section>
    </div>
</template>

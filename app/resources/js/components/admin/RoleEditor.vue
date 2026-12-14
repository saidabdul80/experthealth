<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue';
import AppBadge from '@/components/base/AppBadge.vue';
import AppButton from '@/components/base/AppButton.vue';
import AppModal from '@/components/base/AppModal.vue';
import FormField from '@/components/base/FormField.vue';
import { resolvePermissions } from '@/components/admin/roles';
import type {
    ManagedRole,
    RolePermission,
    RoleTemplate,
} from '@/components/admin/roles';
import { useCurrentUser } from '@/composables/useCurrentUser';
import { toast } from '@/composables/useToast';
import { api, ApiError } from '@/lib/api';
import {
    store as createRole,
    update as updateRole,
} from '@/routes/api/admin/roles';
import type { Facility } from '@/types';

const props = defineProps<{
    open: boolean;
    /** The role to change, or the one to copy when `copy` is set. */
    role: ManagedRole | null;
    copy?: boolean;
    permissions: RolePermission[];
    templates: RoleTemplate[];
    facilities: Facility[];
}>();
const emit = defineEmits<{ close: []; saved: [] }>();

const { user, isAdmin } = useCurrentUser();
const fields = reactive({
    name: '',
    description: '',
    facility_id: null as number | null,
});
const selected = ref<string[]>([]);
const errors = ref<Record<string, string>>({});
const saving = ref(false);

const editing = computed(() => (props.copy ? null : props.role));
const readOnly = computed(
    () => editing.value !== null && !editing.value.editable,
);
const title = computed(() => {
    if (readOnly.value) {
        return props.role?.label ?? '';
    }

    return editing.value ? `Edit ${editing.value.label}` : 'Create a role';
});
const groups = computed(() =>
    [...new Set(props.permissions.map((permission) => permission.group))].map(
        (label) => ({
            label,
            permissions: props.permissions.filter(
                (permission) => permission.group === label,
            ),
        }),
    ),
);
const labelOf = (value: string) =>
    props.permissions.find((permission) => permission.value === value)?.label ??
    value;
const needsClinician = computed(() =>
    props.permissions.some(
        (permission) =>
            permission.needs_verified_clinician &&
            selected.value.includes(permission.value),
    ),
);

watch(
    () => props.open,
    (open) => {
        if (!open) {
            return;
        }

        const role = props.role;
        errors.value = {};
        fields.name = role
            ? props.copy
                ? `Copy of ${role.label}`
                : role.label
            : '';
        fields.description = role?.description ?? '';
        fields.facility_id = isAdmin.value
            ? (role?.facility_id ?? null)
            : (user.value?.facility_id ?? null);
        selected.value = [...(role?.permissions ?? [])];
    },
);

function useTemplate(template: RoleTemplate): void {
    fields.name = template.name;
    fields.description = template.description;
    selected.value = props.permissions
        .map((permission) => permission.value)
        .filter((value) => template.permissions.includes(value));
}

function toggle(permission: string, enabled: boolean): void {
    selected.value = resolvePermissions(
        props.permissions,
        selected.value,
        permission,
        enabled,
    );
}

async function save(): Promise<void> {
    saving.value = true;
    errors.value = {};
    const payload = {
        name: fields.name,
        description: fields.description || null,
        facility_id: fields.facility_id,
        permissions: selected.value,
    };

    try {
        await api(
            editing.value ? updateRole(editing.value.value) : createRole(),
            payload,
        );
        toast.success(
            editing.value ? 'Role saved.' : `${fields.name} created.`,
        );
        emit('saved');
        emit('close');
    } catch (failure) {
        const error = failure as ApiError;
        errors.value = error.fields;

        if (error.status !== 422) {
            toast.error(error.message);
        }
    } finally {
        saving.value = false;
    }
}
</script>

<template>
    <AppModal :open="open" :title="title" size="lg" @close="emit('close')">
        <form id="role-form" class="flex flex-col gap-6" @submit.prevent="save">
            <section
                v-if="!editing && !copy && templates.length"
                class="flex flex-col gap-2"
            >
                <p class="text-sm font-medium">Start from a common role</p>
                <div class="flex flex-wrap gap-2">
                    <button
                        v-for="template in templates"
                        :key="template.name"
                        type="button"
                        :class="[
                            'rounded-lg border px-3 py-1.5 text-sm transition-colors',
                            fields.name === template.name
                                ? 'border-brand-500 bg-brand-50 text-brand-900'
                                : 'border-line hover:border-brand-300 hover:bg-brand-50',
                        ]"
                        @click="useTemplate(template)"
                    >
                        {{ template.name }}
                    </button>
                </div>
                <p class="text-xs text-faint">
                    A starting point only. Rename it and change anything below.
                </p>
            </section>

            <div class="grid gap-4 sm:grid-cols-2">
                <FormField
                    label="Role name"
                    for="role-name"
                    :error="errors.name"
                >
                    <input
                        id="role-name"
                        v-model="fields.name"
                        v-focus
                        required
                        minlength="2"
                        maxlength="80"
                        :disabled="readOnly"
                        placeholder="For example, Nurse"
                        class="field-input"
                    />
                </FormField>
                <FormField
                    v-if="isAdmin && !editing"
                    label="Where can it be used?"
                    for="role-facility"
                    :error="errors.facility_id"
                >
                    <select
                        id="role-facility"
                        v-model="fields.facility_id"
                        class="field-input"
                    >
                        <option :value="null">Every facility</option>
                        <option
                            v-for="facility in facilities"
                            :key="facility.id"
                            :value="facility.id"
                        >
                            Only {{ facility.name }}
                        </option>
                    </select>
                </FormField>
                <p
                    v-else-if="role?.facility_name || !isAdmin"
                    class="self-end pb-2.5 text-sm text-soft"
                >
                    Used only at
                    {{
                        role?.facility_name ??
                        user?.facility?.name ??
                        'your facility'
                    }}.
                </p>
            </div>
            <FormField
                label="Who is it for?"
                for="role-description"
                help="One or two sentences that help whoever gives out the role."
                :error="errors.description"
            >
                <textarea
                    id="role-description"
                    v-model="fields.description"
                    rows="2"
                    maxlength="255"
                    :disabled="readOnly"
                    class="field-input resize-y"
                />
            </FormField>

            <fieldset class="flex flex-col gap-5">
                <legend class="mb-1 font-semibold">
                    What can people in this role do?
                </legend>
                <p v-if="errors.permissions" class="text-sm text-red-700">
                    {{ errors.permissions }}
                </p>
                <section
                    v-for="group in groups"
                    :key="group.label"
                    class="flex flex-col gap-2"
                >
                    <h3 class="eyebrow">{{ group.label }}</h3>
                    <label
                        v-for="permission in group.permissions"
                        :key="permission.value"
                        :class="[
                            'flex gap-3 rounded-xl border p-3 transition-colors',
                            selected.includes(permission.value)
                                ? 'border-brand-400 bg-brand-50/60'
                                : 'border-line',
                            readOnly
                                ? 'cursor-default'
                                : 'cursor-pointer hover:border-brand-300',
                        ]"
                    >
                        <input
                            type="checkbox"
                            :checked="selected.includes(permission.value)"
                            :disabled="readOnly"
                            class="mt-1 size-4 shrink-0 accent-brand-600"
                            @change="
                                toggle(
                                    permission.value,
                                    ($event.target as HTMLInputElement).checked,
                                )
                            "
                        />
                        <span class="flex min-w-0 flex-col gap-1">
                            <span
                                class="flex flex-wrap items-center gap-2 text-sm font-medium"
                            >
                                {{ permission.label }}
                                <AppBadge
                                    v-if="permission.needs_verified_clinician"
                                    tone="amber"
                                    >Verified clinicians only</AppBadge
                                >
                            </span>
                            <span class="text-sm leading-relaxed text-soft">{{
                                permission.description
                            }}</span>
                            <span
                                v-if="permission.requires.length"
                                class="text-xs text-faint"
                                >Also turns on:
                                {{
                                    permission.requires.map(labelOf).join(', ')
                                }}</span
                            >
                        </span>
                    </label>
                </section>
            </fieldset>

            <p
                v-if="needsClinician"
                class="rounded-xl bg-amber-50 p-3.5 text-sm leading-relaxed text-amber-900"
            >
                Marked permissions work only for people whose account says they
                are a verified clinician. Set that on the Users page.
            </p>
        </form>
        <template #footer>
            <AppButton
                v-if="readOnly"
                variant="secondary"
                @click="emit('close')"
                >Close</AppButton
            >
            <template v-else>
                <span class="mr-auto self-center text-sm text-soft"
                    >{{ selected.length }} of {{ permissions.length }} turned
                    on</span
                >
                <AppButton variant="secondary" @click="emit('close')"
                    >Cancel</AppButton
                >
                <AppButton type="submit" form="role-form" :loading="saving">{{
                    editing ? 'Save role' : 'Create role'
                }}</AppButton>
            </template>
        </template>
    </AppModal>
</template>

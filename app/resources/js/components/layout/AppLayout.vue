<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted, ref } from 'vue';
import AppIcon from '@/components/base/AppIcon.vue';
import type { IconName } from '@/components/base/AppIcon.vue';
import AvatarMark from '@/components/base/AvatarMark.vue';
import BrandMark from '@/components/base/BrandMark.vue';
import HelpTip from '@/components/base/HelpTip.vue';
import ToastHost from '@/components/base/ToastHost.vue';
import { useAssistant } from '@/composables/useAssistant';
import { useCurrentUser } from '@/composables/useCurrentUser';
import { api } from '@/lib/api';
import { account, dashboard } from '@/routes';
import {
    auditLogs,
    catalogue,
    facilities,
    roles as rolesPage,
    reports,
    users,
} from '@/routes/admin';
import { logout } from '@/routes/api';
import { index as consultationsIndex } from '@/routes/consultations';
import { index as knowledgeIndex } from '@/routes/content/knowledge';
import { index as rulesIndex } from '@/routes/content/rules';
import { index as docsIndex } from '@/routes/docs';
import { index as patientsIndex } from '@/routes/patients';

const assistant = useAssistant();

type NavItem = { label: string; href: string; icon: IconName };

const page = usePage();
const { user, isPatient, canPermission } = useCurrentUser();
const menuOpen = ref(false);
const collapsed = ref(false);

const COLLAPSED_KEY = 'sidebar-collapsed';

function toggleCollapsed(): void {
    collapsed.value = !collapsed.value;
    localStorage.setItem(COLLAPSED_KEY, collapsed.value ? '1' : '0');
}

const sections = computed<{ title: string | null; items: NavItem[] }[]>(() => {
    const overview = {
        title: null,
        items: [
            {
                label:
                    isPatient.value &&
                    canPermission('patient_portal.view').value
                        ? 'My health'
                        : 'Dashboard',
                href: dashboard.url(),
                icon: 'home' as const,
            },
        ],
    };

    const content = {
        title: 'Clinical content',
        items: [
            { label: 'Rules', href: rulesIndex.url(), icon: 'branch' as const },
            {
                label: 'Knowledge base',
                href: knowledgeIndex.url(),
                icon: 'book' as const,
            },
        ],
    };

    const clinicalContentEnabled =
        canPermission('clinical_content.view').value ||
        canPermission('clinical_content.manage').value ||
        canPermission('clinical_content.review').value;
    const clinicalItems = [
        ...(canPermission('patients.manage').value
            ? [
                  {
                      label: 'Patients',
                      href: patientsIndex.url(),
                      icon: 'users' as const,
                  },
              ]
            : []),
        ...(canPermission('consultations.manage').value
            ? [
                  {
                      label: 'Consultations',
                      href: consultationsIndex.url(),
                      icon: 'clipboard' as const,
                  },
              ]
            : []),
    ];
    const administrationItems: NavItem[] = [
        ...(canPermission('users.manage').value
            ? [{ label: 'Users', href: users.url(), icon: 'users' as const }]
            : []),
        ...(canPermission('facilities.manage').value
            ? [
                  {
                      label: 'Facilities',
                      href: facilities.url(),
                      icon: 'building' as const,
                  },
              ]
            : []),
        ...(canPermission('catalogue.manage').value
            ? [
                  {
                      label: 'Catalogue',
                      href: catalogue.url(),
                      icon: 'list' as const,
                  },
              ]
            : []),
        ...(canPermission('reports.view').value
            ? [
                  {
                      label: 'Reports',
                      href: reports.url(),
                      icon: 'chart' as const,
                  },
              ]
            : []),
        ...(canPermission('audit_logs.view').value
            ? [
                  {
                      label: 'Audit log',
                      href: auditLogs.url(),
                      icon: 'shield' as const,
                  },
              ]
            : []),
        ...(canPermission('roles.manage').value
            ? [
                  {
                      label: 'Roles & permissions',
                      href: rolesPage.url(),
                      icon: 'shield' as const,
                  },
              ]
            : []),
    ];

    return [
        { title: null, items: [...overview.items, ...clinicalItems] },
        ...(clinicalContentEnabled ? [content] : []),
        ...(administrationItems.length > 0
            ? [{ title: 'Administration', items: administrationItems }]
            : []),
    ];
});

function isCurrent(href: string): boolean {
    const path = page.url.split('?')[0] ?? '';

    return path === href || path.startsWith(`${href}/`);
}

async function signOut(): Promise<void> {
    await api(logout());
    window.location.assign('/login');
}

let stopListening: (() => void) | undefined;
onMounted(() => {
    collapsed.value = localStorage.getItem(COLLAPSED_KEY) === '1';
    stopListening = router.on('navigate', () => {
        menuOpen.value = false;
    });
});
onUnmounted(() => stopListening?.());
</script>

<template>
    <div
        :class="[
            'min-h-page lg:grid print:block',
            collapsed
                ? 'lg:grid-cols-[4.75rem_minmax(0,1fr)]'
                : 'lg:grid-cols-[15.5rem_minmax(0,1fr)]',
        ]"
    >
        <a
            href="#main"
            class="sr-only z-50 rounded-lg bg-ink px-4 py-2 text-sm text-white focus:not-sr-only focus:fixed focus:top-3 focus:left-3"
            >Skip to content</a
        >

        <div
            v-if="menuOpen"
            class="fixed inset-0 z-30 bg-ink/50 lg:hidden"
            @click="menuOpen = false"
        />

        <aside
            :class="[
                'no-print fixed top-(--banner) bottom-0 left-0 z-40 flex w-64 flex-col bg-brand-950 text-brand-100/80 transition-transform lg:sticky lg:h-page lg:w-auto lg:translate-x-0',
                menuOpen
                    ? 'translate-x-0'
                    : 'invisible -translate-x-full lg:visible',
            ]"
        >
            <div
                :class="[
                    'flex h-18 items-center gap-3 px-5',
                    collapsed && 'lg:justify-center lg:px-0',
                ]"
            >
                <BrandMark inverse />
                <span
                    :class="[
                        'text-lg font-semibold text-white',
                        collapsed && 'lg:sr-only',
                    ]"
                    >{{ page.props.name }}</span
                >
            </div>

            <nav
                class="flex flex-1 flex-col gap-6 overflow-y-auto px-3 py-2"
                aria-label="Main"
            >
                <div
                    v-for="(section, index) in sections"
                    :key="index"
                    class="flex flex-col gap-1"
                >
                    <p
                        v-if="section.title"
                        :class="[
                            'px-3 pb-1 text-xs font-medium text-brand-100/60',
                            collapsed && 'lg:sr-only',
                        ]"
                    >
                        {{ section.title }}
                    </p>
                    <span
                        v-if="section.title && collapsed"
                        class="mx-3 mb-2 hidden border-t border-white/15 lg:block"
                        aria-hidden="true"
                    />
                    <Link
                        v-for="item in section.items"
                        :key="item.href"
                        :href="item.href"
                        :title="collapsed ? item.label : undefined"
                        :aria-current="
                            isCurrent(item.href) ? 'page' : undefined
                        "
                        :class="[
                            'flex h-10 items-center gap-3 rounded-xl px-3 text-[15px] transition-colors focus-visible:outline-brand-300',
                            collapsed && 'lg:justify-center lg:px-0',
                            isCurrent(item.href)
                                ? 'bg-white font-semibold text-brand-900'
                                : 'hover:bg-white/8 hover:text-white',
                        ]"
                    >
                        <AppIcon :name="item.icon" />
                        <span :class="collapsed && 'lg:sr-only'">{{
                            item.label
                        }}</span>
                    </Link>
                </div>
            </nav>

            <div class="flex flex-col gap-1 p-3">
                <Link
                    :href="docsIndex.url()"
                    :title="collapsed ? 'User guide and help' : undefined"
                    :class="[
                        'flex h-10 items-center gap-3 rounded-xl px-3 text-[15px] transition-colors hover:bg-white/8 hover:text-white focus-visible:outline-brand-300',
                        collapsed && 'lg:justify-center lg:px-0',
                    ]"
                >
                    <AppIcon name="book" />
                    <span :class="collapsed && 'lg:sr-only'"
                        >User guide and help</span
                    >
                </Link>
                <div
                    :class="[
                        'flex h-10 items-center gap-3 px-3 text-sm text-amber-200',
                        collapsed && 'lg:justify-center lg:px-0',
                    ]"
                >
                    <span
                        :class="[
                            'mx-1.5 size-2 rounded-full bg-amber-300',
                            collapsed && 'lg:hidden',
                        ]"
                        aria-hidden="true"
                    />
                    <span :class="collapsed && 'lg:sr-only'"
                        >Academic prototype</span
                    >
                    <HelpTip label="Academic prototype" inverse>
                        This is a master's project, not a validated medical
                        device. It uses synthetic data. Clinical content and
                        {{ assistant.short_name }} output are illustrative until
                        reviewed by qualified professionals.
                    </HelpTip>
                </div>
                <button
                    type="button"
                    :aria-expanded="!collapsed"
                    :title="collapsed ? 'Expand menu' : undefined"
                    :class="[
                        'hidden h-10 items-center gap-3 rounded-xl px-3 text-[15px] transition-colors hover:bg-white/8 hover:text-white focus-visible:outline-brand-300 lg:flex',
                        collapsed && 'lg:justify-center lg:px-0',
                    ]"
                    @click="toggleCollapsed"
                >
                    <AppIcon name="sidebar" />
                    <span :class="collapsed && 'lg:sr-only'">{{
                        collapsed ? 'Expand menu' : 'Collapse menu'
                    }}</span>
                </button>
                <div
                    v-if="user"
                    :class="[
                        'mt-2 flex items-center gap-1 border-t border-white/15 pt-3',
                        collapsed && 'lg:flex-col',
                    ]"
                >
                    <Link
                        :href="account.url()"
                        :title="collapsed ? `Account: ${user.name}` : undefined"
                        class="flex min-w-0 flex-1 items-center gap-3 rounded-xl p-1.5 transition-colors hover:bg-white/8 focus-visible:outline-brand-300"
                    >
                        <AvatarMark :name="user.name" />
                        <span :class="['min-w-0', collapsed && 'lg:sr-only']">
                            <span
                                class="block truncate text-sm font-medium text-white"
                                >{{ user.name }}</span
                            >
                            <span class="block truncate text-xs">{{
                                user.facility?.name ?? user.role_label
                            }}</span>
                        </span>
                    </Link>
                    <button
                        type="button"
                        class="rounded-xl p-2.5 transition-colors hover:bg-white/8 hover:text-white focus-visible:outline-brand-300"
                        aria-label="Sign out"
                        title="Sign out"
                        @click="signOut"
                    >
                        <AppIcon name="logout" class="size-[18px]" />
                    </button>
                </div>
            </div>
        </aside>

        <div class="flex min-w-0 flex-col overflow-x-clip">
            <div
                class="no-print sticky top-(--banner) z-20 flex h-14 items-center gap-3 bg-brand-950 px-4 text-white lg:hidden"
            >
                <button
                    type="button"
                    class="-ml-1.5 rounded-lg p-1.5 focus-visible:outline-brand-300"
                    aria-label="Open menu"
                    :aria-expanded="menuOpen"
                    @click="menuOpen = true"
                >
                    <AppIcon name="menu" />
                </button>
                <span class="font-semibold">{{ page.props.name }}</span>
            </div>
            <main
                id="main"
                class="mx-auto w-full max-w-[1440px] flex-1 px-4 pb-10 sm:px-6 lg:px-8 print:p-0"
            >
                <slot />
            </main>
        </div>

        <ToastHost />
    </div>
</template>

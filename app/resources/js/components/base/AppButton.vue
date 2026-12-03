<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppIcon from '@/components/base/AppIcon.vue';
import type { IconName } from '@/components/base/AppIcon.vue';
import { cn } from '@/lib/utils';

const props = withDefaults(
    defineProps<{
        variant?: 'primary' | 'secondary' | 'ghost' | 'danger';
        size?: 'sm' | 'md' | 'lg';
        icon?: IconName;
        href?: string;
        type?: 'button' | 'submit';
        loading?: boolean;
        disabled?: boolean;
        block?: boolean;
    }>(),
    { variant: 'primary', size: 'md', type: 'button' },
);

const variants = {
    primary:
        'bg-brand-600 text-white shadow-xs hover:bg-brand-700 active:bg-brand-800',
    secondary:
        'border border-line bg-surface text-ink shadow-xs hover:border-line-strong hover:bg-canvas',
    ghost: 'text-soft hover:bg-brand-50 hover:text-brand-800',
    danger: 'bg-red-700 text-white shadow-xs hover:bg-red-800',
};

const sizes = {
    sm: 'h-8 rounded-lg px-3 text-sm',
    md: 'h-10 rounded-xl px-4 text-[15px]',
    lg: 'h-12 rounded-xl px-5 text-base',
};

const classes = computed(() =>
    cn(
        'inline-flex items-center justify-center gap-2 font-medium whitespace-nowrap transition-colors disabled:pointer-events-none disabled:opacity-55',
        sizes[props.size],
        variants[props.variant],
        props.block && 'w-full',
    ),
);
</script>

<template>
    <Link v-if="href" :href="href" :class="classes">
        <AppIcon v-if="icon" :name="icon" class="size-4" />
        <slot />
    </Link>
    <button
        v-else
        :type="type"
        :disabled="disabled || loading"
        :aria-busy="loading || undefined"
        :class="classes"
    >
        <span
            v-if="loading"
            class="size-4 animate-spin rounded-full border-2 border-current border-r-transparent"
            aria-hidden="true"
        />
        <AppIcon v-else-if="icon" :name="icon" class="size-4" />
        <slot />
    </button>
</template>

<script setup lang="ts">
import { useAttrs } from 'vue';
import type { HTMLAttributes } from 'vue';
import { cn } from '@/lib/utils';

defineOptions({ inheritAttrs: false });

/** Small stroke icon set drawn on a 24px grid. */
const paths = {
    home: 'M3 10.5 12 3l9 7.5M5 9v11h5v-6h4v6h5V9',
    users: 'M16 20v-1.5a3.5 3.5 0 0 0-3.5-3.5h-6A3.5 3.5 0 0 0 3 18.5V20M9.5 11.5a3.75 3.75 0 1 0 0-7.5 3.75 3.75 0 0 0 0 7.5ZM21 20v-1.5a3.5 3.5 0 0 0-2.6-3.4M15.5 4.2a3.75 3.75 0 0 1 0 7.1',
    user: 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM5 20.5a7 7 0 0 1 14 0',
    clipboard:
        'M9 4H7a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2h-2M9 3h6v3H9V3ZM9 11h6M9 15h4',
    building:
        'M4 21V5a2 2 0 0 1 2-2h7a2 2 0 0 1 2 2v16M15 9h3a2 2 0 0 1 2 2v10M2.5 21h19M8 7h3M8 11h3M8 15h3',
    book: 'M4 5.5A2.5 2.5 0 0 1 6.5 3H20v15H6.5A2.5 2.5 0 0 0 4 20.5v-15ZM4 20.5A1.5 1.5 0 0 0 5.5 21H20v-3M8 7h8M8 11h5',
    branch: 'M6 4v7a4 4 0 0 0 4 4h8M18 15l-3-3m3 3-3 3M6 4 3.5 6.5M6 4l2.500 2.500M18 5h-6',
    list: 'M9 6h11M9 12h11M9 18h11M4.500 6h.01M4.500 12h.01M4.500 18h.01',
    chart: 'M4 20V4M4 20h16M8 16v-4M12.500 16V8M17 16v-6',
    shield: 'M12 3 5 6v5.500c0 4.300 2.900 7.700 7 9.500 4.100-1.800 7-5.200 7-9.500V6l-7-3ZM9 12l2 2 4-4',
    history:
        'M3.500 12a8.500 8.500 0 1 0 2.700-6.200L3.500 8M3.500 4v4h4M12 8v4.500l3 1.800',
    plus: 'M12 5v14M5 12h14',
    pause: 'M9 5.500v13M15 5.500v13',
    expand: 'M14 4h6v6M10 20H4v-6M20 4l-7 7M4 20l7-7',
    download: 'M12 4v11m0 0-4.500-4.500M12 15l4.500-4.500M5 19.500h14',
    shrink: 'M20 10h-6V4M4 14h6v6M14 10l6-6M10 14l-6 6',
    play: 'M8 5.500v13l10-6.500-10-6.500Z',
    search: 'M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14ZM20 20l-4-4',
    x: 'M6 6l12 12M18 6 6 18',
    check: 'M5 12.500 10 17 19 7.500',
    alert: 'M12 4 2.800 19.500h18.400L12 4ZM12 10v4.200M12 17.200h.01',
    info: 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18ZM12 11v5M12 8h.01',
    help: 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18ZM9.600 9.400a2.500 2.500 0 1 1 3.700 2.200c-.8.4-1.300 1-1.300 1.900M12 16.700h.01',
    'chevron-right': 'M9 5l7 7-7 7',
    'chevron-left': 'M15 5l-7 7 7 7',
    'chevron-down': 'M5 9l7 7 7-7',
    'arrow-right': 'M4 12h16M14 6l6 6-6 6',
    menu: 'M4 7h16M4 12h16M4 17h16',
    logout: 'M14 4H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h7M10 12h11M17.500 8.500 21 12l-3.500 3.500',
    lock: 'M6 11h12v9H6v-9ZM8.500 11V8a3.500 3.500 0 0 1 7 0v3',
    send: 'M21 3 3 10.500l7 3 3 7L21 3ZM10 13.500 21 3',
    sparkle:
        'M12 3.500 13.900 9 19.500 11l-5.600 2L12 18.500 10.100 13 4.500 11l5.600-2L12 3.500ZM19 16.500l.7 1.800 1.800.7-1.800.7-.7 1.800-.7-1.800-1.800-.7 1.800-.7.7-1.800Z',
    refresh:
        'M20 11a8 8 0 0 0-14.300-4L4 9M4 4.500V9h4.500M4 13a8 8 0 0 0 14.300 4L20 15M20 19.500V15h-4.500',
    print: 'M7 9V3.500h10V9M7 17H4.500v-6a2 2 0 0 1 2-2h11a2 2 0 0 1 2 2v6H17M7 14h10v6.500H7V14Z',
    heart: 'M12 20s-7.500-4.600-7.500-10A4.300 4.300 0 0 1 12 7.200 4.300 4.300 0 0 1 19.500 10c0 5.400-7.500 10-7.500 10Z',
    pulse: 'M3 12h4l2.500-6.500 5 13L17 12h4',
    flask: 'M9.500 3h5M10.500 3v6L5 18.500A1.700 1.700 0 0 0 6.500 21h11a1.700 1.700 0 0 0 1.500-2.500L13.500 9V3M8 15h8',
    edit: 'M4 20h4L19 9l-4-4L4 16v4ZM13.500 6.500l4 4',
    trash: 'M4.500 7h15M9.500 7V4h5v3M6.500 7l1 13.500h9l1-13.500M10 11v6M14 11v6',
    copy: 'M9 9h11v11H9V9ZM5 15H4V4h11v1',
    link: 'M10 14a4 4 0 0 0 5.700 0l3-3A4 4 0 0 0 13 5.300l-1 1M14 10a4 4 0 0 0-5.700 0l-3 3A4 4 0 0 0 11 18.700l1-1',
    file: 'M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5ZM14 3v5h5M9 13h6M9 17h4',
    sidebar:
        'M5 4h14a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2ZM9.5 4v16',
    stethoscope:
        'M5 3.500v5a4.500 4.500 0 0 0 9 0v-5M5 3.500h1.500M14 3.500h-1.500M9.500 13v2.500a5 5 0 0 0 10 0v-2M19.500 13.500a2 2 0 1 0 0-4 2 2 0 0 0 0 4Z',
    phone: 'M6 3h3l1.500 5-2 1.500a11 11 0 0 0 6 6L16 13.500l5 1.500v3a3 3 0 0 1-3 3A15 15 0 0 1 3 6a3 3 0 0 1 3-3Z',
} as const;

export type IconName = keyof typeof paths;

defineProps<{ name: IconName }>();

const attrs = useAttrs();
</script>

<template>
    <svg
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        stroke-width="1.75"
        stroke-linecap="round"
        stroke-linejoin="round"
        aria-hidden="true"
        :class="cn('size-5 shrink-0', attrs.class as HTMLAttributes['class'])"
    >
        <path :d="paths[name]" />
    </svg>
</template>

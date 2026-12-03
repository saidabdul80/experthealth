<script setup lang="ts">
/** Column names above a list. Rows repeat the same grid template. */
defineProps<{ columns: string[] }>();
</script>

<template>
    <div
        class="hidden gap-x-5 border-b border-line bg-canvas px-5 py-2.5 text-[13px] font-medium text-faint @3xl:grid"
        aria-hidden="true"
    >
        <span v-for="(column, index) in columns" :key="index">{{
            column
        }}</span>
    </div>
</template>

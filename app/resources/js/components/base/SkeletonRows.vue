<script setup lang="ts">
withDefaults(defineProps<{ rows?: number }>(), { rows: 5 });
</script>

<template>
    <div class="flex flex-col gap-4 p-5" role="status" aria-label="Loading">
        <div v-for="row in rows" :key="row" class="flex items-center gap-4">
            <div class="size-9 animate-pulse rounded-full bg-well" />
            <div class="flex flex-1 flex-col gap-2">
                <div
                    class="h-3 animate-pulse rounded bg-well"
                    :style="{ width: `${35 + ((row * 17) % 30)}%` }"
                />
                <div
                    class="h-2.5 animate-pulse rounded bg-canvas"
                    :style="{ width: `${50 + ((row * 23) % 35)}%` }"
                />
            </div>
        </div>
    </div>
</template>

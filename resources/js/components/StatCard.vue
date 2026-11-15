<script setup lang="ts">
import type { LucideIcon } from '@lucide/vue';

defineProps<{
    label: string;
    value: number | string;
    icon?: LucideIcon;
    hint?: string;
}>();
</script>

<template>
    <div
        class="rounded-xl border border-sidebar-border/70 bg-card p-5 dark:border-sidebar-border"
    >
        <div class="flex items-center justify-between gap-2">
            <p class="text-sm font-medium text-muted-foreground">{{ label }}</p>
            <component
                :is="icon"
                v-if="icon"
                class="size-4 text-muted-foreground"
                aria-hidden="true"
            />
        </div>
        <p class="mt-2 text-3xl font-semibold tracking-tight tabular-nums">
            {{ value }}
        </p>
        <p v-if="hint" class="mt-1 text-xs text-muted-foreground">{{ hint }}</p>
    </div>
</template>

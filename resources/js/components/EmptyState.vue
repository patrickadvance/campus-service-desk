<script setup lang="ts">
import { Inbox } from '@lucide/vue';

defineProps<{
    title: string;
    description?: string;
}>();
</script>

<template>
    <div
        class="flex flex-col items-center justify-center gap-2 rounded-xl border border-dashed border-sidebar-border/70 px-6 py-12 text-center dark:border-sidebar-border"
    >
        <Inbox class="size-8 text-muted-foreground" aria-hidden="true" />
        <p class="font-medium">{{ title }}</p>
        <p v-if="description" class="max-w-sm text-sm text-muted-foreground">
            {{ description }}
        </p>
        <slot />
    </div>
</template>

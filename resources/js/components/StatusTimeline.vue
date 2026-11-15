<script setup lang="ts">
import StatusBadge from '@/components/StatusBadge.vue';
import { formatDateTime } from '@/lib/serviceDesk';
import type { StatusUpdate } from '@/types/service-desk';

defineProps<{
    updates: StatusUpdate[];
}>();
</script>

<template>
    <p v-if="updates.length === 0" class="text-sm text-muted-foreground">
        No status updates yet.
    </p>
    <ol v-else class="relative space-y-6 border-l border-border pl-6">
        <li
            v-for="update in updates"
            :key="update.id"
            class="relative"
            data-test="timeline-entry"
        >
            <span
                class="absolute top-1 -left-[1.95rem] size-3 rounded-full border-2 border-background bg-primary"
                aria-hidden="true"
            />
            <div class="flex flex-wrap items-center gap-2">
                <StatusBadge :status="update.to_status" />
                <span class="text-xs text-muted-foreground">
                    {{ formatDateTime(update.created_at) }}
                </span>
            </div>
            <p v-if="update.comment" class="mt-1.5 text-sm">
                {{ update.comment }}
            </p>
            <p class="mt-1 text-xs text-muted-foreground">
                by {{ update.user?.name ?? 'System' }}
            </p>
        </li>
    </ol>
</template>

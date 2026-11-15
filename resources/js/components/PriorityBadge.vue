<script setup lang="ts">
import { cn } from '@/lib/utils';
import { priorityClasses } from '@/lib/serviceDesk';
import type { Option, RequestPriorityValue } from '@/types/service-desk';

defineProps<{
    priority: Option<RequestPriorityValue>;
}>();
</script>

<template>
    <span
        :class="
            cn(
                'inline-flex items-center rounded-md border px-2 py-0.5 text-xs font-medium whitespace-nowrap',
                priorityClasses[priority.value],
            )
        "
        :data-priority="priority.value"
    >
        {{ priority.label }}
    </span>
</template>

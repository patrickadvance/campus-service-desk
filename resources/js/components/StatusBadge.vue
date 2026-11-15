<script setup lang="ts">
import { cn } from '@/lib/utils';
import { statusClasses } from '@/lib/serviceDesk';
import type { Option, RequestStatusValue } from '@/types/service-desk';

defineProps<{
    status: Option<RequestStatusValue>;
}>();
</script>

<template>
    <span
        :class="
            cn(
                'inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-medium whitespace-nowrap',
                statusClasses[status.value],
            )
        "
        :data-status="status.value"
    >
        <span class="size-1.5 rounded-full bg-current" aria-hidden="true" />
        {{ status.label }}
    </span>
</template>

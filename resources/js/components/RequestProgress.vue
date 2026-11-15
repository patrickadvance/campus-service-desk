<script setup lang="ts">
import { Check } from '@lucide/vue';
import { computed } from 'vue';
import { cn } from '@/lib/utils';
import { workflowStepIndex, workflowSteps } from '@/lib/serviceDesk';
import type { RequestStatusValue } from '@/types/service-desk';

const props = defineProps<{
    status: RequestStatusValue;
}>();

const stepLabels: Record<RequestStatusValue, string> = {
    pending: 'Submitted',
    assigned: 'Assigned',
    in_progress: 'In progress',
    on_hold: 'On hold',
    completed: 'Completed',
    cancelled: 'Cancelled',
};

const currentIndex = computed(() => workflowStepIndex(props.status));
</script>

<template>
    <div
        v-if="status === 'cancelled'"
        class="rounded-lg border border-dashed px-4 py-3 text-sm text-muted-foreground"
        data-test="request-cancelled"
    >
        This request was cancelled and will not be worked on.
    </div>
    <ol v-else class="grid grid-cols-4 gap-2" aria-label="Request progress">
        <li
            v-for="(step, index) in workflowSteps"
            :key="step"
            class="flex flex-col gap-2"
            :aria-current="index === currentIndex ? 'step' : undefined"
            :data-state="
                index < currentIndex
                    ? 'done'
                    : index === currentIndex
                      ? 'current'
                      : 'upcoming'
            "
        >
            <div
                :class="
                    cn(
                        'h-1.5 rounded-full bg-muted',
                        index <= currentIndex && 'bg-primary',
                        index === currentIndex &&
                            status === 'on_hold' &&
                            'bg-orange-400',
                    )
                "
            />
            <div class="flex items-center gap-1.5 text-xs">
                <Check
                    v-if="index < currentIndex || status === 'completed'"
                    class="size-3.5 text-primary"
                    aria-hidden="true"
                />
                <span
                    :class="
                        index <= currentIndex
                            ? 'font-medium text-foreground'
                            : 'text-muted-foreground'
                    "
                >
                    {{
                        index === currentIndex && status === 'on_hold'
                            ? stepLabels.on_hold
                            : stepLabels[step]
                    }}
                </span>
            </div>
        </li>
    </ol>
</template>

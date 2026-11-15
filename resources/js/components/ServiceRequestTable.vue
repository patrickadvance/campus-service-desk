<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Paperclip } from '@lucide/vue';
import PriorityBadge from '@/components/PriorityBadge.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { formatDate } from '@/lib/serviceDesk';
import { show } from '@/routes/service-requests';
import type { ServiceRequest } from '@/types/service-desk';

withDefaults(
    defineProps<{
        requests: ServiceRequest[];
        showRequester?: boolean;
        showOfficer?: boolean;
    }>(),
    {
        showRequester: false,
        showOfficer: true,
    },
);
</script>

<template>
    <div
        class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border"
    >
        <table class="w-full min-w-[720px] text-left text-sm">
            <thead class="bg-muted/50 text-xs text-muted-foreground uppercase">
                <tr>
                    <th scope="col" class="px-4 py-3 font-medium">Request</th>
                    <th scope="col" class="px-4 py-3 font-medium">Category</th>
                    <th
                        v-if="showRequester"
                        scope="col"
                        class="px-4 py-3 font-medium"
                    >
                        Requester
                    </th>
                    <th
                        v-if="showOfficer"
                        scope="col"
                        class="px-4 py-3 font-medium"
                    >
                        Officer
                    </th>
                    <th scope="col" class="px-4 py-3 font-medium">Priority</th>
                    <th scope="col" class="px-4 py-3 font-medium">Status</th>
                    <th scope="col" class="px-4 py-3 font-medium">Submitted</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border">
                <tr
                    v-for="request in requests"
                    :key="request.id"
                    class="transition-colors hover:bg-muted/40"
                    data-test="request-row"
                >
                    <td class="px-4 py-3">
                        <Link
                            :href="show(request.id)"
                            class="font-medium hover:underline"
                        >
                            {{ request.title }}
                        </Link>
                        <div
                            class="mt-0.5 flex items-center gap-1.5 text-xs text-muted-foreground"
                        >
                            <span class="font-mono">{{
                                request.reference
                            }}</span>
                            <span aria-hidden="true">·</span>
                            <span class="truncate">{{ request.location }}</span>
                            <Paperclip
                                v-if="request.attachment"
                                class="size-3"
                                aria-label="Has evidence attached"
                            />
                        </div>
                    </td>
                    <td class="px-4 py-3 text-muted-foreground">
                        {{ request.category?.name }}
                    </td>
                    <td v-if="showRequester" class="px-4 py-3">
                        {{ request.requester?.name }}
                    </td>
                    <td v-if="showOfficer" class="px-4 py-3">
                        <span
                            v-if="request.assigned_officer"
                            class="whitespace-nowrap"
                        >
                            {{ request.assigned_officer.name }}
                        </span>
                        <span v-else class="text-muted-foreground italic">
                            Unassigned
                        </span>
                    </td>
                    <td class="px-4 py-3">
                        <PriorityBadge :priority="request.priority" />
                    </td>
                    <td class="px-4 py-3">
                        <StatusBadge :status="request.status" />
                    </td>
                    <td
                        class="px-4 py-3 whitespace-nowrap text-muted-foreground"
                    >
                        {{ formatDate(request.created_at) }}
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>

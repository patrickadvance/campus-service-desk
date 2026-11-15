<script setup lang="ts">
import { Head, Link, usePoll } from '@inertiajs/vue3';
import {
    AlertCircle,
    CheckCircle2,
    ClipboardList,
    Users,
    Wrench,
} from '@lucide/vue';
import { computed } from 'vue';
import EmptyState from '@/components/EmptyState.vue';
import PriorityBadge from '@/components/PriorityBadge.vue';
import StatCard from '@/components/StatCard.vue';
import { Button } from '@/components/ui/button';
import { timeAgo, totalRequestCount } from '@/lib/serviceDesk';
import { dashboard } from '@/routes';
import { index as activityIndex } from '@/routes/admin/activity';
import { index as reportsIndex } from '@/routes/reports';
import { index, show } from '@/routes/service-requests';
import type { ServiceRequest, StatusCounts } from '@/types/service-desk';

const props = defineProps<{
    statusCounts: StatusCounts;
    totalUsers: number;
    categoryBreakdown: {
        id: number;
        name: string;
        total: number;
        open: number;
        completed: number;
    }[];
    officerWorkload: {
        id: number;
        name: string;
        is_active: boolean;
        open_jobs: number;
        completed_jobs: number;
        average_resolution_hours: number | null;
    }[];
    unassignedRequests: ServiceRequest[];
    recentActivity: {
        id: number;
        description: string;
        user: string;
        created_at: string;
    }[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Dashboard', href: dashboard() }],
    },
});

usePoll(20000);

const total = computed(() => totalRequestCount(props.statusCounts));
const maxCategoryTotal = computed(() =>
    Math.max(1, ...props.categoryBreakdown.map((category) => category.total)),
);
const statusBars = computed(() =>
    (
        [
            ['pending', 'Pending', 'bg-amber-400'],
            ['assigned', 'Assigned', 'bg-sky-500'],
            ['in_progress', 'In progress', 'bg-indigo-500'],
            ['on_hold', 'On hold', 'bg-orange-500'],
            ['completed', 'Completed', 'bg-emerald-500'],
            ['cancelled', 'Cancelled', 'bg-zinc-400'],
        ] as const
    ).map(([key, label, colour]) => ({
        key,
        label,
        colour,
        count: props.statusCounts[key],
        percent:
            total.value === 0
                ? 0
                : (props.statusCounts[key] / total.value) * 100,
    })),
);
</script>

<template>
    <Head title="Admin Dashboard" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <div
            class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end"
        >
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">
                    Service desk overview
                </h1>
                <p class="text-sm text-muted-foreground">
                    Monitor every request on campus and keep work moving.
                </p>
            </div>
            <div class="flex gap-2">
                <Button variant="outline" as-child>
                    <Link :href="reportsIndex()">View reports</Link>
                </Button>
                <Button as-child>
                    <Link :href="index({ query: { status: 'pending' } })">
                        Assign pending requests
                    </Link>
                </Button>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <StatCard
                label="All requests"
                :value="total"
                :icon="ClipboardList"
            />
            <StatCard
                label="Awaiting assignment"
                :value="statusCounts.pending"
                :icon="AlertCircle"
            />
            <StatCard
                label="Being worked on"
                :value="
                    statusCounts.assigned +
                    statusCounts.in_progress +
                    statusCounts.on_hold
                "
                :icon="Wrench"
            />
            <StatCard
                label="Completed"
                :value="statusCounts.completed"
                :icon="CheckCircle2"
                :hint="`${totalUsers} registered users`"
            />
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            <section
                class="rounded-xl border border-sidebar-border/70 p-5 lg:col-span-2 dark:border-sidebar-border"
            >
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="font-semibold">Awaiting assignment</h2>
                    <Link
                        :href="index({ query: { status: 'pending' } })"
                        class="text-sm font-medium text-primary hover:underline"
                    >
                        View all
                    </Link>
                </div>
                <ul
                    v-if="unassignedRequests.length > 0"
                    class="divide-y divide-border"
                >
                    <li
                        v-for="request in unassignedRequests"
                        :key="request.id"
                        class="flex items-center justify-between gap-3 py-3"
                    >
                        <div class="min-w-0">
                            <Link
                                :href="show(request.id)"
                                class="font-medium hover:underline"
                            >
                                {{ request.title }}
                            </Link>
                            <p class="truncate text-xs text-muted-foreground">
                                {{ request.reference }} ·
                                {{ request.location }} ·
                                {{ request.requester?.name }} ·
                                {{ timeAgo(request.created_at) }}
                            </p>
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            <PriorityBadge :priority="request.priority" />
                            <Button size="sm" variant="outline" as-child>
                                <Link :href="show(request.id)">Assign</Link>
                            </Button>
                        </div>
                    </li>
                </ul>
                <EmptyState
                    v-else
                    title="Nothing waiting"
                    description="Every request has been assigned to an officer."
                />
            </section>

            <section
                class="rounded-xl border border-sidebar-border/70 p-5 dark:border-sidebar-border"
            >
                <h2 class="mb-4 font-semibold">Requests by status</h2>
                <div
                    class="mb-4 flex h-3 overflow-hidden rounded-full bg-muted"
                    role="img"
                    aria-label="Share of requests by status"
                >
                    <div
                        v-for="bar in statusBars"
                        :key="bar.key"
                        :class="bar.colour"
                        :style="{ width: `${bar.percent}%` }"
                    />
                </div>
                <ul class="space-y-2 text-sm">
                    <li
                        v-for="bar in statusBars"
                        :key="bar.key"
                        class="flex items-center justify-between"
                    >
                        <span class="flex items-center gap-2">
                            <span
                                :class="['size-2.5 rounded-full', bar.colour]"
                                aria-hidden="true"
                            />
                            {{ bar.label }}
                        </span>
                        <span class="font-medium tabular-nums">{{
                            bar.count
                        }}</span>
                    </li>
                </ul>
            </section>
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            <section
                class="rounded-xl border border-sidebar-border/70 p-5 dark:border-sidebar-border"
            >
                <h2 class="mb-4 font-semibold">Requests by category</h2>
                <ul class="space-y-3">
                    <li
                        v-for="category in categoryBreakdown"
                        :key="category.id"
                    >
                        <div class="mb-1 flex justify-between text-sm">
                            <span>{{ category.name }}</span>
                            <span class="text-muted-foreground tabular-nums">
                                {{ category.total }}
                                <span v-if="category.open > 0"
                                    >({{ category.open }} open)</span
                                >
                            </span>
                        </div>
                        <div class="h-2 overflow-hidden rounded-full bg-muted">
                            <div
                                class="h-full rounded-full bg-primary"
                                :style="{
                                    width: `${(category.total / maxCategoryTotal) * 100}%`,
                                }"
                            />
                        </div>
                    </li>
                </ul>
            </section>

            <section
                class="rounded-xl border border-sidebar-border/70 p-5 dark:border-sidebar-border"
            >
                <h2 class="mb-4 flex items-center gap-2 font-semibold">
                    <Users class="size-4" aria-hidden="true" />
                    Officer workload
                </h2>
                <table class="w-full text-sm">
                    <thead class="text-xs text-muted-foreground">
                        <tr>
                            <th class="pb-2 text-left font-medium">Officer</th>
                            <th class="pb-2 text-right font-medium">Open</th>
                            <th class="pb-2 text-right font-medium">Done</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        <tr
                            v-for="officer in officerWorkload"
                            :key="officer.id"
                        >
                            <td class="py-2">
                                {{ officer.name }}
                                <span
                                    v-if="!officer.is_active"
                                    class="text-xs text-muted-foreground"
                                    >(inactive)</span
                                >
                            </td>
                            <td class="py-2 text-right tabular-nums">
                                {{ officer.open_jobs }}
                            </td>
                            <td class="py-2 text-right tabular-nums">
                                {{ officer.completed_jobs }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </section>

            <section
                class="rounded-xl border border-sidebar-border/70 p-5 dark:border-sidebar-border"
            >
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="font-semibold">Recent activity</h2>
                    <Link
                        :href="activityIndex()"
                        class="text-sm font-medium text-primary hover:underline"
                    >
                        Audit trail
                    </Link>
                </div>
                <ul class="space-y-3 text-sm">
                    <li v-for="entry in recentActivity" :key="entry.id">
                        <p>{{ entry.description }}</p>
                        <p class="text-xs text-muted-foreground">
                            {{ entry.user }} · {{ timeAgo(entry.created_at) }}
                        </p>
                    </li>
                </ul>
            </section>
        </div>
    </div>
</template>

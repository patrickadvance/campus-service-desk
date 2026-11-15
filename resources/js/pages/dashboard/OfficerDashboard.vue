<script setup lang="ts">
import { Head, Link, usePage, usePoll } from '@inertiajs/vue3';
import { CheckCircle2, ClipboardCheck, PauseCircle, Wrench } from '@lucide/vue';
import { computed } from 'vue';
import EmptyState from '@/components/EmptyState.vue';
import PriorityBadge from '@/components/PriorityBadge.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import StatCard from '@/components/StatCard.vue';
import { timeAgo } from '@/lib/serviceDesk';
import { dashboard } from '@/routes';
import { index, show } from '@/routes/service-requests';
import type { ServiceRequest, StatusCounts } from '@/types/service-desk';

defineProps<{
    statusCounts: StatusCounts;
    completedThisMonth: number;
    activeJobs: ServiceRequest[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Dashboard', href: dashboard() }],
    },
});

usePoll(15000, {
    only: [
        'statusCounts',
        'completedThisMonth',
        'activeJobs',
        'unreadNotificationsCount',
    ],
});

const page = usePage();
const firstName = computed(() => page.props.auth.user.name.split(' ')[0]);
</script>

<template>
    <Head title="Dashboard" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">
                Good day, {{ firstName }}
            </h1>
            <p class="text-sm text-muted-foreground">
                Your assigned maintenance jobs, most urgent first.
            </p>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <StatCard
                label="Newly assigned"
                :value="statusCounts.assigned"
                :icon="ClipboardCheck"
                hint="Not started yet"
            />
            <StatCard
                label="In progress"
                :value="statusCounts.in_progress"
                :icon="Wrench"
            />
            <StatCard
                label="On hold"
                :value="statusCounts.on_hold"
                :icon="PauseCircle"
            />
            <StatCard
                label="Completed this month"
                :value="completedThisMonth"
                :icon="CheckCircle2"
            />
        </div>

        <section class="space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-semibold">Active jobs</h2>
                <Link
                    :href="index()"
                    class="text-sm font-medium text-primary hover:underline"
                >
                    All my jobs
                </Link>
            </div>

            <div v-if="activeJobs.length > 0" class="grid gap-3 md:grid-cols-2">
                <Link
                    v-for="job in activeJobs"
                    :key="job.id"
                    :href="show(job.id)"
                    class="group rounded-xl border border-sidebar-border/70 bg-card p-4 transition-colors hover:border-primary/40 dark:border-sidebar-border"
                    data-test="active-job"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-mono text-xs text-muted-foreground">
                                {{ job.reference }}
                            </p>
                            <p
                                class="truncate font-medium group-hover:underline"
                            >
                                {{ job.title }}
                            </p>
                        </div>
                        <PriorityBadge :priority="job.priority" />
                    </div>
                    <p class="mt-2 text-sm text-muted-foreground">
                        {{ job.location }} · {{ job.category?.name }}
                    </p>
                    <div class="mt-3 flex items-center justify-between">
                        <StatusBadge :status="job.status" />
                        <span class="text-xs text-muted-foreground">
                            Reported {{ timeAgo(job.created_at) }} by
                            {{ job.requester?.name }}
                        </span>
                    </div>
                </Link>
            </div>
            <EmptyState
                v-else
                title="No active jobs"
                description="You have no open jobs right now. New assignments will appear here and in your notifications."
            />
        </section>
    </div>
</template>

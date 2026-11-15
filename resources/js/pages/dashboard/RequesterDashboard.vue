<script setup lang="ts">
import { Head, Link, usePage, usePoll } from '@inertiajs/vue3';
import {
    CheckCircle2,
    ClipboardList,
    Clock,
    PlusCircle,
    Wrench,
} from '@lucide/vue';
import { computed } from 'vue';
import EmptyState from '@/components/EmptyState.vue';
import ServiceRequestTable from '@/components/ServiceRequestTable.vue';
import StatCard from '@/components/StatCard.vue';
import { Button } from '@/components/ui/button';
import { openRequestCount, totalRequestCount } from '@/lib/serviceDesk';
import { dashboard } from '@/routes';
import { create, index } from '@/routes/service-requests';
import type { ServiceRequest, StatusCounts } from '@/types/service-desk';

const props = defineProps<{
    statusCounts: StatusCounts;
    recentRequests: ServiceRequest[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Dashboard', href: dashboard() }],
    },
});

usePoll(15000, {
    only: ['statusCounts', 'recentRequests', 'unreadNotificationsCount'],
});

const page = usePage();
const firstName = computed(() => page.props.auth.user.name.split(' ')[0]);
const total = computed(() => totalRequestCount(props.statusCounts));
const open = computed(() => openRequestCount(props.statusCounts));
</script>

<template>
    <Head title="Dashboard" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <div
            class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end"
        >
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">
                    Welcome, {{ firstName }}
                </h1>
                <p class="text-sm text-muted-foreground">
                    Report faults and follow the progress of your maintenance
                    requests.
                </p>
            </div>
            <Button as-child>
                <Link :href="create()" data-test="new-request-button">
                    <PlusCircle class="size-4" />
                    Report a problem
                </Link>
            </Button>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <StatCard
                label="Total requests"
                :value="total"
                :icon="ClipboardList"
            />
            <StatCard
                label="Open"
                :value="open"
                :icon="Clock"
                hint="Pending, assigned, in progress or on hold"
            />
            <StatCard
                label="In progress"
                :value="statusCounts.in_progress"
                :icon="Wrench"
            />
            <StatCard
                label="Completed"
                :value="statusCounts.completed"
                :icon="CheckCircle2"
            />
        </div>

        <section class="space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-semibold">Recent requests</h2>
                <Link
                    :href="index()"
                    class="text-sm font-medium text-primary hover:underline"
                >
                    View all
                </Link>
            </div>
            <ServiceRequestTable
                v-if="recentRequests.length > 0"
                :requests="recentRequests"
            />
            <EmptyState
                v-else
                title="No requests yet"
                description="When something on campus needs fixing, report it here and track it until it is resolved."
            >
                <Button as-child size="sm" class="mt-2">
                    <Link :href="create()">Report a problem</Link>
                </Button>
            </EmptyState>
        </section>
    </div>
</template>

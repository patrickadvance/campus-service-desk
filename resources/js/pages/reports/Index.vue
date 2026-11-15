<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Download, Printer } from '@lucide/vue';
import { computed, reactive } from 'vue';
import StatCard from '@/components/StatCard.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatDate, formatDateTime } from '@/lib/serviceDesk';
import { exportMethod, index } from '@/routes/reports';
import type { RequestStatusValue, StatusCounts } from '@/types/service-desk';

type Report = {
    totals: {
        total: number;
        completion_rate: number;
        average_resolution_hours: number | null;
    };
    statusCounts: StatusCounts;
    categoryBreakdown: {
        id: number;
        name: string;
        total: number;
        open: number;
        completed: number;
    }[];
    priorityBreakdown: { value: string; label: string; total: number }[];
    officerWorkload: {
        id: number;
        name: string;
        is_active: boolean;
        open_jobs: number;
        completed_jobs: number;
        average_resolution_hours: number | null;
    }[];
    monthlyTrend: { month: string; submitted: number; completed: number }[];
};

const props = defineProps<{
    filters: { from: string; to: string };
    report: Report;
    generatedAt: string;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Reports', href: index() }],
    },
});

const period = reactive({ ...props.filters });

function applyPeriod(): void {
    router.get(index.url(), period, { preserveScroll: true });
}

const exportUrl = computed(() => exportMethod({ query: props.filters }).url);

const statusLabels: Record<RequestStatusValue, string> = {
    pending: 'Pending',
    assigned: 'Assigned',
    in_progress: 'In progress',
    on_hold: 'On hold',
    completed: 'Completed',
    cancelled: 'Cancelled',
};

const maxMonthly = computed(() =>
    Math.max(
        1,
        ...props.report.monthlyTrend.flatMap((month) => [
            month.submitted,
            month.completed,
        ]),
    ),
);

function printReport(): void {
    window.print();
}
</script>

<template>
    <Head title="Reports" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6 print:p-0">
        <div
            class="flex flex-col justify-between gap-4 lg:flex-row lg:items-end"
        >
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">
                    Service desk report
                </h1>
                <p class="text-sm text-muted-foreground">
                    {{ formatDate(filters.from) }} –
                    {{ formatDate(filters.to) }} · generated
                    {{ formatDateTime(generatedAt) }}
                </p>
            </div>
            <form
                class="flex flex-wrap items-end gap-2 print:hidden"
                @submit.prevent="applyPeriod"
            >
                <div class="grid gap-1.5">
                    <Label for="from">From</Label>
                    <Input id="from" v-model="period.from" type="date" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="to">To</Label>
                    <Input id="to" v-model="period.to" type="date" />
                </div>
                <Button type="submit" variant="secondary">Apply</Button>
                <Button variant="outline" as-child>
                    <a :href="exportUrl" data-test="export-report">
                        <Download class="size-4" />
                        CSV
                    </a>
                </Button>
                <Button variant="outline" type="button" @click="printReport">
                    <Printer class="size-4" />
                    Print / PDF
                </Button>
            </form>
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            <StatCard label="Requests in period" :value="report.totals.total" />
            <StatCard
                label="Completion rate"
                :value="`${report.totals.completion_rate}%`"
            />
            <StatCard
                label="Average resolution time"
                :value="
                    report.totals.average_resolution_hours === null
                        ? '—'
                        : `${report.totals.average_resolution_hours} h`
                "
                hint="From submission to completion"
            />
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <section
                class="break-inside-avoid rounded-xl border border-sidebar-border/70 p-5 dark:border-sidebar-border"
            >
                <h2 class="mb-4 font-semibold">By status</h2>
                <table class="w-full text-sm">
                    <tbody class="divide-y divide-border">
                        <tr
                            v-for="(count, status) in report.statusCounts"
                            :key="status"
                        >
                            <td class="py-2">{{ statusLabels[status] }}</td>
                            <td
                                class="py-2 text-right font-medium tabular-nums"
                            >
                                {{ count }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </section>

            <section
                class="break-inside-avoid rounded-xl border border-sidebar-border/70 p-5 dark:border-sidebar-border"
            >
                <h2 class="mb-4 font-semibold">
                    Monthly trend (last 6 months)
                </h2>
                <div class="flex h-48 items-end gap-3">
                    <div
                        v-for="month in report.monthlyTrend"
                        :key="month.month"
                        class="flex flex-1 flex-col items-center gap-1"
                    >
                        <div
                            class="flex h-40 w-full items-end justify-center gap-1"
                        >
                            <div
                                class="w-1/2 rounded-t bg-sky-500"
                                :style="{
                                    height: `${(month.submitted / maxMonthly) * 100}%`,
                                }"
                                :title="`${month.submitted} submitted`"
                            />
                            <div
                                class="w-1/2 rounded-t bg-emerald-500"
                                :style="{
                                    height: `${(month.completed / maxMonthly) * 100}%`,
                                }"
                                :title="`${month.completed} completed`"
                            />
                        </div>
                        <span class="text-[10px] text-muted-foreground">{{
                            month.month
                        }}</span>
                    </div>
                </div>
                <div class="mt-3 flex gap-4 text-xs text-muted-foreground">
                    <span class="flex items-center gap-1.5"
                        ><span class="size-2.5 rounded-sm bg-sky-500" />
                        Submitted</span
                    >
                    <span class="flex items-center gap-1.5"
                        ><span class="size-2.5 rounded-sm bg-emerald-500" />
                        Completed</span
                    >
                </div>
            </section>

            <section
                class="break-inside-avoid rounded-xl border border-sidebar-border/70 p-5 dark:border-sidebar-border"
            >
                <h2 class="mb-4 font-semibold">By category</h2>
                <table class="w-full text-sm">
                    <thead class="text-xs text-muted-foreground">
                        <tr>
                            <th class="pb-2 text-left font-medium">Category</th>
                            <th class="pb-2 text-right font-medium">Total</th>
                            <th class="pb-2 text-right font-medium">Open</th>
                            <th class="pb-2 text-right font-medium">
                                Completed
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        <tr
                            v-for="category in report.categoryBreakdown"
                            :key="category.id"
                        >
                            <td class="py-2">{{ category.name }}</td>
                            <td class="py-2 text-right tabular-nums">
                                {{ category.total }}
                            </td>
                            <td class="py-2 text-right tabular-nums">
                                {{ category.open }}
                            </td>
                            <td class="py-2 text-right tabular-nums">
                                {{ category.completed }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </section>

            <section
                class="break-inside-avoid rounded-xl border border-sidebar-border/70 p-5 dark:border-sidebar-border"
            >
                <h2 class="mb-4 font-semibold">Officer performance</h2>
                <table class="w-full text-sm">
                    <thead class="text-xs text-muted-foreground">
                        <tr>
                            <th class="pb-2 text-left font-medium">Officer</th>
                            <th class="pb-2 text-right font-medium">Open</th>
                            <th class="pb-2 text-right font-medium">
                                Completed
                            </th>
                            <th class="pb-2 text-right font-medium">
                                Avg. hours
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        <tr
                            v-for="officer in report.officerWorkload"
                            :key="officer.id"
                        >
                            <td class="py-2">{{ officer.name }}</td>
                            <td class="py-2 text-right tabular-nums">
                                {{ officer.open_jobs }}
                            </td>
                            <td class="py-2 text-right tabular-nums">
                                {{ officer.completed_jobs }}
                            </td>
                            <td class="py-2 text-right tabular-nums">
                                {{ officer.average_resolution_hours ?? '—' }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </section>

            <section
                class="break-inside-avoid rounded-xl border border-sidebar-border/70 p-5 dark:border-sidebar-border"
            >
                <h2 class="mb-4 font-semibold">By priority</h2>
                <table class="w-full text-sm">
                    <tbody class="divide-y divide-border">
                        <tr
                            v-for="priority in report.priorityBreakdown"
                            :key="priority.value"
                        >
                            <td class="py-2">{{ priority.label }}</td>
                            <td
                                class="py-2 text-right font-medium tabular-nums"
                            >
                                {{ priority.total }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </section>
        </div>
    </div>
</template>

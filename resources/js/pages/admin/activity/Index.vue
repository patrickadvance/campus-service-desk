<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Search } from '@lucide/vue';
import { useDebounceFn } from '@vueuse/core';
import { computed, reactive, watch } from 'vue';
import EmptyState from '@/components/EmptyState.vue';
import NativeSelect from '@/components/NativeSelect.vue';
import PaginationLinks from '@/components/PaginationLinks.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatDateTime } from '@/lib/serviceDesk';
import { index } from '@/routes/admin/activity';
import type { Paginator } from '@/types/service-desk';

type LogEntry = {
    id: number;
    action: string;
    description: string;
    user: string;
    ip_address: string | null;
    created_at: string;
};

const props = defineProps<{
    logs: Paginator<LogEntry>;
    filters: { search?: string; action?: string };
    actions: string[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Audit Trail', href: index() }],
    },
});

const form = reactive({
    search: props.filters.search ?? '',
    action: props.filters.action ?? '',
});

const activeFilters = computed(() =>
    Object.fromEntries(
        Object.entries(form).filter(([, value]) => value !== ''),
    ),
);

function applyFilters(): void {
    router.get(index.url(), activeFilters.value, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

watch(() => form.search, useDebounceFn(applyFilters, 350));
watch(() => form.action, applyFilters);
</script>

<template>
    <Head title="Audit Trail" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Audit trail</h1>
            <p class="text-sm text-muted-foreground">
                Every sign-in, request change, assignment and administrative
                action, with who did it and from where.
            </p>
        </div>

        <section
            class="grid gap-3 rounded-xl border border-sidebar-border/70 p-4 sm:grid-cols-3 dark:border-sidebar-border"
        >
            <div class="grid gap-1.5 sm:col-span-2">
                <Label for="search">Search</Label>
                <div class="relative">
                    <Search
                        class="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground"
                        aria-hidden="true"
                    />
                    <Input
                        id="search"
                        v-model="form.search"
                        type="search"
                        placeholder="Description or user name"
                        class="pl-8"
                    />
                </div>
            </div>
            <div class="grid gap-1.5">
                <Label for="action">Action</Label>
                <NativeSelect
                    id="action"
                    v-model="form.action"
                    :options="
                        actions.map((action) => ({
                            value: action,
                            label: action,
                        }))
                    "
                    placeholder="All actions"
                />
            </div>
        </section>

        <div
            v-if="logs.data.length > 0"
            class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border"
        >
            <table class="w-full min-w-[720px] text-left text-sm">
                <thead
                    class="bg-muted/50 text-xs text-muted-foreground uppercase"
                >
                    <tr>
                        <th scope="col" class="px-4 py-3 font-medium">When</th>
                        <th scope="col" class="px-4 py-3 font-medium">User</th>
                        <th scope="col" class="px-4 py-3 font-medium">
                            Action
                        </th>
                        <th scope="col" class="px-4 py-3 font-medium">
                            Description
                        </th>
                        <th scope="col" class="px-4 py-3 font-medium">IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    <tr v-for="log in logs.data" :key="log.id">
                        <td
                            class="px-4 py-3 whitespace-nowrap text-muted-foreground"
                        >
                            {{ formatDateTime(log.created_at) }}
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            {{ log.user }}
                        </td>
                        <td class="px-4 py-3">
                            <code
                                class="rounded bg-muted px-1.5 py-0.5 text-xs"
                                >{{ log.action }}</code
                            >
                        </td>
                        <td class="px-4 py-3">{{ log.description }}</td>
                        <td
                            class="px-4 py-3 font-mono text-xs text-muted-foreground"
                        >
                            {{ log.ip_address ?? '—' }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <EmptyState v-else title="No activity found" />

        <PaginationLinks
            :links="logs.links"
            :from="logs.from"
            :to="logs.to"
            :total="logs.total"
        />
    </div>
</template>

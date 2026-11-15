<script setup lang="ts">
import { Head, Link, router, usePage, usePoll } from '@inertiajs/vue3';
import { Download, PlusCircle, Search, X } from '@lucide/vue';
import { useDebounceFn } from '@vueuse/core';
import { computed, reactive, watch } from 'vue';
import EmptyState from '@/components/EmptyState.vue';
import NativeSelect from '@/components/NativeSelect.vue';
import PaginationLinks from '@/components/PaginationLinks.vue';
import ServiceRequestTable from '@/components/ServiceRequestTable.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { create, exportMethod, index } from '@/routes/service-requests';
import type {
    Category,
    OfficerOption,
    Option,
    ResourcePaginator,
    ServiceRequest,
} from '@/types/service-desk';

type Filters = {
    search?: string;
    status?: string;
    priority?: string;
    category?: string;
    officer?: string;
    from?: string;
    to?: string;
};

const props = defineProps<{
    serviceRequests: ResourcePaginator<ServiceRequest>;
    filters: Filters;
    categories: Category[];
    statuses: Option[];
    priorities: Option[];
    officers: OfficerOption[];
    can: { create: boolean };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Service Requests', href: index() }],
    },
});

const page = usePage();
const roleSlug = computed(() => page.props.auth.role?.slug);

const heading = computed(() => {
    switch (roleSlug.value) {
        case 'administrator':
            return {
                title: 'All service requests',
                description:
                    'Search, filter and manage every maintenance request on campus.',
            };
        case 'maintenance_officer':
            return {
                title: 'My jobs',
                description:
                    'Requests assigned to you. Open a job to record progress.',
            };
        default:
            return {
                title: 'My requests',
                description:
                    'Track the progress of the problems you have reported.',
            };
    }
});

const form = reactive<Required<Filters>>({
    search: props.filters.search ?? '',
    status: props.filters.status ?? '',
    priority: props.filters.priority ?? '',
    category: props.filters.category ?? '',
    officer: props.filters.officer ?? '',
    from: props.filters.from ?? '',
    to: props.filters.to ?? '',
});

const activeFilters = computed(() =>
    Object.fromEntries(
        Object.entries(form).filter(([, value]) => value !== ''),
    ),
);

const hasFilters = computed(() => Object.keys(activeFilters.value).length > 0);

function applyFilters(): void {
    router.get(index.url(), activeFilters.value, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        only: ['serviceRequests', 'filters'],
    });
}

const applySearch = useDebounceFn(applyFilters, 350);

watch(() => form.search, applySearch);
watch(
    () => [
        form.status,
        form.priority,
        form.category,
        form.officer,
        form.from,
        form.to,
    ],
    applyFilters,
);

function resetFilters(): void {
    Object.assign(form, {
        search: '',
        status: '',
        priority: '',
        category: '',
        officer: '',
        from: '',
        to: '',
    });
}

const exportUrl = computed(
    () => exportMethod({ query: activeFilters.value }).url,
);

usePoll(15000, { only: ['serviceRequests', 'unreadNotificationsCount'] });
</script>

<template>
    <Head :title="heading.title" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <div
            class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end"
        >
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">
                    {{ heading.title }}
                </h1>
                <p class="text-sm text-muted-foreground">
                    {{ heading.description }}
                </p>
            </div>
            <div class="flex gap-2">
                <Button variant="outline" as-child>
                    <a :href="exportUrl" data-test="export-csv">
                        <Download class="size-4" />
                        Export CSV
                    </a>
                </Button>
                <Button v-if="can.create" as-child>
                    <Link :href="create()">
                        <PlusCircle class="size-4" />
                        New request
                    </Link>
                </Button>
            </div>
        </div>

        <section
            class="grid gap-3 rounded-xl border border-sidebar-border/70 p-4 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-7 dark:border-sidebar-border"
            aria-label="Search and filter requests"
        >
            <div class="grid gap-1.5 sm:col-span-2 lg:col-span-4 xl:col-span-2">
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
                        placeholder="Reference, title or location"
                        class="pl-8"
                    />
                </div>
            </div>
            <div class="grid gap-1.5">
                <Label for="status">Status</Label>
                <NativeSelect
                    id="status"
                    v-model="form.status"
                    :options="statuses"
                    placeholder="All statuses"
                />
            </div>
            <div class="grid gap-1.5">
                <Label for="priority">Priority</Label>
                <NativeSelect
                    id="priority"
                    v-model="form.priority"
                    :options="priorities"
                    placeholder="All priorities"
                />
            </div>
            <div class="grid gap-1.5">
                <Label for="category">Category</Label>
                <NativeSelect
                    id="category"
                    v-model="form.category"
                    :options="
                        categories.map((category) => ({
                            value: String(category.id),
                            label: category.name,
                        }))
                    "
                    placeholder="All categories"
                />
            </div>
            <div v-if="officers.length > 0" class="grid gap-1.5">
                <Label for="officer">Officer</Label>
                <NativeSelect
                    id="officer"
                    v-model="form.officer"
                    :options="
                        officers.map((officer) => ({
                            value: String(officer.id),
                            label: officer.name,
                        }))
                    "
                    placeholder="All officers"
                />
            </div>
            <div class="grid gap-1.5">
                <Label for="from">Submitted from</Label>
                <Input id="from" v-model="form.from" type="date" />
            </div>
            <div class="grid gap-1.5">
                <Label for="to">Submitted to</Label>
                <Input id="to" v-model="form.to" type="date" />
            </div>
            <div v-if="hasFilters" class="flex items-end">
                <Button
                    variant="ghost"
                    class="w-full"
                    data-test="reset-filters"
                    @click="resetFilters"
                >
                    <X class="size-4" />
                    Clear filters
                </Button>
            </div>
        </section>

        <template v-if="serviceRequests.data.length > 0">
            <ServiceRequestTable
                :requests="serviceRequests.data"
                :show-requester="roleSlug !== 'student' && roleSlug !== 'staff'"
            />
            <PaginationLinks
                :links="serviceRequests.meta.links"
                :from="serviceRequests.meta.from"
                :to="serviceRequests.meta.to"
                :total="serviceRequests.meta.total"
            />
        </template>
        <EmptyState
            v-else
            :title="hasFilters ? 'No matching requests' : 'No requests yet'"
            :description="
                hasFilters
                    ? 'Try a different search term or clear the filters.'
                    : 'Requests will appear here as soon as they are submitted.'
            "
        >
            <Button
                v-if="hasFilters"
                size="sm"
                variant="outline"
                class="mt-2"
                @click="resetFilters"
            >
                Clear filters
            </Button>
        </EmptyState>
    </div>
</template>

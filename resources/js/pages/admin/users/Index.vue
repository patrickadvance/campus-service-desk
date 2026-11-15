<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Search, UserPlus } from '@lucide/vue';
import { useDebounceFn } from '@vueuse/core';
import { computed, reactive, watch } from 'vue';
import EmptyState from '@/components/EmptyState.vue';
import NativeSelect from '@/components/NativeSelect.vue';
import PaginationLinks from '@/components/PaginationLinks.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatDate } from '@/lib/serviceDesk';
import { create, edit, index } from '@/routes/admin/users';
import type {
    ManagedUser,
    Option,
    ResourcePaginator,
} from '@/types/service-desk';

const props = defineProps<{
    users: ResourcePaginator<ManagedUser>;
    filters: { search?: string; role?: string; status?: string };
    roles: Option[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Users', href: index() }],
    },
});

const form = reactive({
    search: props.filters.search ?? '',
    role: props.filters.role ?? '',
    status: props.filters.status ?? '',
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
watch(() => [form.role, form.status], applyFilters);
</script>

<template>
    <Head title="Users" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <div
            class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end"
        >
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">Users</h1>
                <p class="text-sm text-muted-foreground">
                    Manage accounts, roles and access to the service desk.
                </p>
            </div>
            <Button as-child>
                <Link :href="create()">
                    <UserPlus class="size-4" />
                    Add user
                </Link>
            </Button>
        </div>

        <section
            class="grid gap-3 rounded-xl border border-sidebar-border/70 p-4 sm:grid-cols-4 dark:border-sidebar-border"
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
                        placeholder="Name, email or department"
                        class="pl-8"
                    />
                </div>
            </div>
            <div class="grid gap-1.5">
                <Label for="role">Role</Label>
                <NativeSelect
                    id="role"
                    v-model="form.role"
                    :options="roles"
                    placeholder="All roles"
                />
            </div>
            <div class="grid gap-1.5">
                <Label for="status">Account status</Label>
                <NativeSelect
                    id="status"
                    v-model="form.status"
                    :options="[
                        { value: 'active', label: 'Active' },
                        { value: 'inactive', label: 'Deactivated' },
                    ]"
                    placeholder="Any status"
                />
            </div>
        </section>

        <div
            v-if="users.data.length > 0"
            class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border"
        >
            <table class="w-full min-w-[720px] text-left text-sm">
                <thead
                    class="bg-muted/50 text-xs text-muted-foreground uppercase"
                >
                    <tr>
                        <th scope="col" class="px-4 py-3 font-medium">Name</th>
                        <th scope="col" class="px-4 py-3 font-medium">Role</th>
                        <th scope="col" class="px-4 py-3 font-medium">
                            Department
                        </th>
                        <th
                            scope="col"
                            class="px-4 py-3 text-right font-medium"
                        >
                            Requests / Jobs
                        </th>
                        <th scope="col" class="px-4 py-3 font-medium">
                            Status
                        </th>
                        <th scope="col" class="px-4 py-3 font-medium">
                            Joined
                        </th>
                        <th scope="col" class="px-4 py-3">
                            <span class="sr-only">Actions</span>
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    <tr v-for="user in users.data" :key="user.id">
                        <td class="px-4 py-3">
                            <p class="font-medium">{{ user.name }}</p>
                            <p class="text-xs text-muted-foreground">
                                {{ user.email }}
                            </p>
                        </td>
                        <td class="px-4 py-3">{{ user.role?.name ?? '—' }}</td>
                        <td class="px-4 py-3 text-muted-foreground">
                            {{ user.department ?? '—' }}
                        </td>
                        <td class="px-4 py-3 text-right tabular-nums">
                            {{
                                user.role?.slug === 'maintenance_officer'
                                    ? user.assignments_count
                                    : user.requests_count
                            }}
                        </td>
                        <td class="px-4 py-3">
                            <span
                                :class="
                                    user.is_active
                                        ? 'text-emerald-700 dark:text-emerald-400'
                                        : 'text-muted-foreground'
                                "
                                class="text-xs font-medium"
                            >
                                {{ user.is_active ? 'Active' : 'Deactivated' }}
                            </span>
                        </td>
                        <td
                            class="px-4 py-3 whitespace-nowrap text-muted-foreground"
                        >
                            {{ formatDate(user.created_at) }}
                        </td>
                        <td class="px-4 py-3 text-right">
                            <Button variant="ghost" size="sm" as-child>
                                <Link :href="edit(user.id)">Edit</Link>
                            </Button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <EmptyState
            v-else
            title="No users found"
            description="Try a different search or filter."
        />

        <PaginationLinks
            :links="users.meta.links"
            :from="users.meta.from"
            :to="users.meta.to"
            :total="users.meta.total"
        />
    </div>
</template>

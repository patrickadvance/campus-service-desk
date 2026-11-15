<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { BellRing, CheckCheck } from '@lucide/vue';
import EmptyState from '@/components/EmptyState.vue';
import PaginationLinks from '@/components/PaginationLinks.vue';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { formatDateTime, timeAgo } from '@/lib/serviceDesk';
import { index, read, readAll } from '@/routes/notifications';
import type { Paginator } from '@/types/service-desk';

type AppNotification = {
    id: string;
    title: string;
    message: string;
    service_request_id: number | null;
    read_at: string | null;
    created_at: string;
};

defineProps<{
    notifications: Paginator<AppNotification>;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Notifications', href: index() }],
    },
});
</script>

<template>
    <Head title="Notifications" />

    <div class="mx-auto flex w-full max-w-3xl flex-1 flex-col gap-6 p-4 md:p-6">
        <div class="flex items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">
                    Notifications
                </h1>
                <p class="text-sm text-muted-foreground">
                    Updates about your requests and jobs. Copies are also sent
                    to your email address.
                </p>
            </div>
            <Form v-bind="readAll.form()" v-slot="{ processing }">
                <Button
                    type="submit"
                    variant="outline"
                    size="sm"
                    :disabled="processing"
                >
                    <CheckCheck class="size-4" />
                    Mark all as read
                </Button>
            </Form>
        </div>

        <ul
            v-if="notifications.data.length > 0"
            class="divide-y divide-border overflow-hidden rounded-xl border border-sidebar-border/70 dark:border-sidebar-border"
        >
            <li
                v-for="notification in notifications.data"
                :key="notification.id"
            >
                <Link
                    :href="read(notification.id)"
                    method="post"
                    as="button"
                    :class="
                        cn(
                            'flex w-full items-start gap-3 px-4 py-4 text-left transition-colors hover:bg-muted/50',
                            !notification.read_at && 'bg-primary/5',
                        )
                    "
                    data-test="notification-item"
                >
                    <BellRing
                        :class="
                            cn(
                                'mt-0.5 size-4 shrink-0',
                                notification.read_at
                                    ? 'text-muted-foreground'
                                    : 'text-primary',
                            )
                        "
                        aria-hidden="true"
                    />
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between gap-2">
                            <p
                                :class="
                                    notification.read_at
                                        ? 'font-medium'
                                        : 'font-semibold'
                                "
                            >
                                {{ notification.title }}
                            </p>
                            <time
                                :datetime="notification.created_at"
                                :title="formatDateTime(notification.created_at)"
                                class="shrink-0 text-xs text-muted-foreground"
                            >
                                {{ timeAgo(notification.created_at) }}
                            </time>
                        </div>
                        <p class="text-sm text-muted-foreground">
                            {{ notification.message }}
                        </p>
                    </div>
                    <span
                        v-if="!notification.read_at"
                        class="mt-1.5 size-2 shrink-0 rounded-full bg-primary"
                        aria-label="Unread"
                    />
                </Link>
            </li>
        </ul>
        <EmptyState
            v-else
            title="You're all caught up"
            description="Notifications about your requests will appear here."
        />

        <PaginationLinks
            :links="notifications.links"
            :from="notifications.from"
            :to="notifications.to"
            :total="notifications.total"
        />
    </div>
</template>

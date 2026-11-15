<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Bell } from '@lucide/vue';
import { computed } from 'vue';
import { index as notificationsIndex } from '@/routes/notifications';

const page = usePage();

const unreadCount = computed(() => page.props.unreadNotificationsCount ?? 0);
</script>

<template>
    <Link
        :href="notificationsIndex()"
        class="relative inline-flex size-9 items-center justify-center rounded-md transition-colors hover:bg-accent"
        :aria-label="
            unreadCount > 0
                ? `Notifications (${unreadCount} unread)`
                : 'Notifications'
        "
        data-test="notification-bell"
    >
        <Bell class="size-5" aria-hidden="true" />
        <span
            v-if="unreadCount > 0"
            class="absolute -top-0.5 -right-0.5 inline-flex min-w-5 items-center justify-center rounded-full bg-red-600 px-1 text-[10px] font-semibold text-white"
        >
            {{ unreadCount > 9 ? '9+' : unreadCount }}
        </span>
    </Link>
</template>

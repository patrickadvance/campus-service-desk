<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { cn } from '@/lib/utils';
import type { PaginationLink } from '@/types/service-desk';

defineProps<{
    links: PaginationLink[];
    from: number | null;
    to: number | null;
    total: number;
}>();

/**
 * Laravel labels the previous/next links with HTML entities; show plain arrows instead.
 */
function linkLabel(label: string): string {
    if (label.includes('Previous')) {
        return '‹ Prev';
    }

    if (label.includes('Next')) {
        return 'Next ›';
    }

    return label;
}
</script>

<template>
    <nav
        v-if="total > 0"
        class="flex flex-col items-center justify-between gap-3 sm:flex-row"
        aria-label="Pagination"
    >
        <p class="text-sm text-muted-foreground">
            Showing
            <span class="font-medium text-foreground">{{ from }}</span> to
            <span class="font-medium text-foreground">{{ to }}</span> of
            <span class="font-medium text-foreground">{{ total }}</span>
            results
        </p>
        <div v-if="links.length > 3" class="flex flex-wrap items-center gap-1">
            <template v-for="(link, index) in links" :key="index">
                <Link
                    v-if="link.url"
                    :href="link.url"
                    preserve-scroll
                    :aria-current="link.active ? 'page' : undefined"
                    :class="
                        cn(
                            'inline-flex h-8 min-w-8 items-center justify-center rounded-md border px-2.5 text-sm transition-colors hover:bg-accent',
                            link.active &&
                                'border-primary bg-primary text-primary-foreground hover:bg-primary/90',
                        )
                    "
                >
                    {{ linkLabel(link.label) }}
                </Link>
                <span
                    v-else
                    class="inline-flex h-8 min-w-8 items-center justify-center px-2.5 text-sm text-muted-foreground"
                >
                    {{ linkLabel(link.label) }}
                </span>
            </template>
        </div>
    </nav>
</template>

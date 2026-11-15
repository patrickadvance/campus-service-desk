<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import ServiceRequestFields from '@/components/ServiceRequestFields.vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { create, index, store } from '@/routes/service-requests';
import type { Category, Option } from '@/types/service-desk';

defineProps<{
    categories: Category[];
    priorities: Option[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Service Requests', href: index() },
            { title: 'New request', href: create() },
        ],
    },
});
</script>

<template>
    <Head title="Report a problem" />

    <div class="mx-auto w-full max-w-3xl p-4 md:p-6">
        <div class="mb-6">
            <h1 class="text-2xl font-semibold tracking-tight">
                Report a problem
            </h1>
            <p class="text-sm text-muted-foreground">
                Tell us what needs fixing. You will be notified as soon as an
                officer is assigned and when the job is completed.
            </p>
        </div>

        <Form
            v-bind="store.form()"
            v-slot="{ errors, processing, progress }"
            class="space-y-6 rounded-xl border border-sidebar-border/70 p-6 dark:border-sidebar-border"
            data-test="service-request-form"
        >
            <ServiceRequestFields
                :errors="errors"
                :categories="categories"
                :priorities="priorities"
            />

            <div
                v-if="progress"
                class="h-1.5 w-full overflow-hidden rounded-full bg-muted"
                role="progressbar"
                aria-label="Uploading evidence"
                :aria-valuenow="progress.percentage"
                aria-valuemin="0"
                aria-valuemax="100"
            >
                <div
                    class="h-full rounded-full bg-primary transition-[width]"
                    :style="{ width: `${progress.percentage ?? 0}%` }"
                />
            </div>

            <div class="flex items-center justify-end gap-3">
                <Button variant="ghost" as-child>
                    <Link :href="index()">Cancel</Link>
                </Button>
                <Button
                    type="submit"
                    :disabled="processing"
                    data-test="submit-request-button"
                >
                    <Spinner v-if="processing" />
                    Submit request
                </Button>
            </div>
        </Form>
    </div>
</template>

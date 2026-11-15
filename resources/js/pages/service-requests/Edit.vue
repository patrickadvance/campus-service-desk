<script setup lang="ts">
import { Form, Head, Link, setLayoutProps } from '@inertiajs/vue3';
import ServiceRequestFields from '@/components/ServiceRequestFields.vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { edit, index, show, update } from '@/routes/service-requests';
import type { Category, Option, ServiceRequest } from '@/types/service-desk';

const props = defineProps<{
    serviceRequest: ServiceRequest;
    categories: Category[];
    priorities: Option[];
}>();

setLayoutProps({
    breadcrumbs: [
        { title: 'Service Requests', href: index() },
        {
            title: props.serviceRequest.reference,
            href: show(props.serviceRequest.id),
        },
        { title: 'Edit', href: edit(props.serviceRequest.id) },
    ],
});
</script>

<template>
    <Head :title="`Edit ${props.serviceRequest.reference}`" />

    <div class="mx-auto w-full max-w-3xl p-4 md:p-6">
        <div class="mb-6">
            <h1 class="text-2xl font-semibold tracking-tight">
                Edit {{ serviceRequest.reference }}
            </h1>
            <p class="text-sm text-muted-foreground">
                You can change the details until the request is assigned to an
                officer.
            </p>
        </div>

        <Form
            v-bind="update.form(serviceRequest.id)"
            v-slot="{ errors, processing }"
            class="space-y-6 rounded-xl border border-sidebar-border/70 p-6 dark:border-sidebar-border"
        >
            <ServiceRequestFields
                :errors="errors"
                :categories="categories"
                :priorities="priorities"
                :service-request="serviceRequest"
            />

            <div class="flex items-center justify-end gap-3">
                <Button variant="ghost" as-child>
                    <Link :href="show(serviceRequest.id)">Cancel</Link>
                </Button>
                <Button type="submit" :disabled="processing">
                    <Spinner v-if="processing" />
                    Save changes
                </Button>
            </div>
        </Form>
    </div>
</template>

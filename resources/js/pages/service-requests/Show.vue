<script setup lang="ts">
import {
    Form,
    Head,
    Link,
    router,
    setLayoutProps,
    usePoll,
} from '@inertiajs/vue3';
import {
    CalendarClock,
    FileText,
    MapPin,
    Pencil,
    Tag,
    Trash2,
    UserRound,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import NativeSelect from '@/components/NativeSelect.vue';
import PriorityBadge from '@/components/PriorityBadge.vue';
import RequestProgress from '@/components/RequestProgress.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import StatusTimeline from '@/components/StatusTimeline.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { formatDateTime } from '@/lib/serviceDesk';
import { destroy, edit, index, show } from '@/routes/service-requests';
import { store as storeAssignment } from '@/routes/service-requests/assignment';
import { store as storeStatus } from '@/routes/service-requests/status';
import type {
    OfficerOption,
    Option,
    ServiceRequest,
} from '@/types/service-desk';

const props = defineProps<{
    serviceRequest: ServiceRequest;
    availableStatuses: Option[];
    officers: OfficerOption[];
    can: {
        update: boolean;
        delete: boolean;
        assign: boolean;
        updateStatus: boolean;
    };
}>();

setLayoutProps({
    breadcrumbs: [
        { title: 'Service Requests', href: index() },
        {
            title: props.serviceRequest.reference,
            href: show(props.serviceRequest.id),
        },
    ],
});

usePoll(10000, {
    only: [
        'serviceRequest',
        'availableStatuses',
        'can',
        'unreadNotificationsCount',
    ],
});

const officerId = ref<string>(
    props.serviceRequest.assigned_officer
        ? String(props.serviceRequest.assigned_officer.id)
        : '',
);
const nextStatus = ref<string>('');

const isRequesterCancelOnly = computed(
    () =>
        props.availableStatuses.length === 1 &&
        props.availableStatuses[0].value === 'cancelled' &&
        !props.can.assign,
);

const officerOptions = computed(() =>
    props.officers.map((officer) => ({
        value: String(officer.id),
        label: `${officer.name} — ${officer.open_jobs} open job${officer.open_jobs === 1 ? '' : 's'}`,
    })),
);

function deleteRequest(): void {
    router.delete(destroy.url(props.serviceRequest.id), {
        onBefore: () =>
            window.confirm(
                `Delete ${props.serviceRequest.reference}? This cannot be undone.`,
            ),
    });
}
</script>

<template>
    <Head :title="`${serviceRequest.reference} · ${serviceRequest.title}`" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <div
            class="flex flex-col justify-between gap-4 lg:flex-row lg:items-start"
        >
            <div class="space-y-2">
                <p class="font-mono text-sm text-muted-foreground">
                    {{ serviceRequest.reference }}
                </p>
                <h1 class="text-2xl font-semibold tracking-tight">
                    {{ serviceRequest.title }}
                </h1>
                <div class="flex flex-wrap items-center gap-2">
                    <StatusBadge
                        :status="serviceRequest.status"
                        data-test="current-status"
                    />
                    <PriorityBadge :priority="serviceRequest.priority" />
                </div>
            </div>
            <div class="flex gap-2">
                <Button v-if="can.update" variant="outline" as-child>
                    <Link :href="edit(serviceRequest.id)">
                        <Pencil class="size-4" />
                        Edit
                    </Link>
                </Button>
                <Button
                    v-if="can.delete"
                    variant="destructive"
                    data-test="delete-request"
                    @click="deleteRequest"
                >
                    <Trash2 class="size-4" />
                    Delete
                </Button>
            </div>
        </div>

        <RequestProgress :status="serviceRequest.status.value" />

        <div class="grid gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <section
                    class="rounded-xl border border-sidebar-border/70 p-5 dark:border-sidebar-border"
                >
                    <h2 class="mb-4 font-semibold">Details</h2>
                    <dl class="grid gap-4 text-sm sm:grid-cols-2">
                        <div class="flex gap-2">
                            <Tag
                                class="mt-0.5 size-4 text-muted-foreground"
                                aria-hidden="true"
                            />
                            <div>
                                <dt class="text-muted-foreground">Category</dt>
                                <dd class="font-medium">
                                    {{ serviceRequest.category?.name }}
                                </dd>
                            </div>
                        </div>
                        <div class="flex gap-2">
                            <MapPin
                                class="mt-0.5 size-4 text-muted-foreground"
                                aria-hidden="true"
                            />
                            <div>
                                <dt class="text-muted-foreground">Location</dt>
                                <dd class="font-medium">
                                    {{ serviceRequest.location }}
                                </dd>
                            </div>
                        </div>
                        <div class="flex gap-2">
                            <UserRound
                                class="mt-0.5 size-4 text-muted-foreground"
                                aria-hidden="true"
                            />
                            <div>
                                <dt class="text-muted-foreground">
                                    Reported by
                                </dt>
                                <dd class="font-medium">
                                    {{ serviceRequest.requester?.name }}
                                    <span
                                        v-if="
                                            serviceRequest.requester?.department
                                        "
                                        class="font-normal text-muted-foreground"
                                        >·
                                        {{
                                            serviceRequest.requester.department
                                        }}</span
                                    >
                                </dd>
                            </div>
                        </div>
                        <div class="flex gap-2">
                            <CalendarClock
                                class="mt-0.5 size-4 text-muted-foreground"
                                aria-hidden="true"
                            />
                            <div>
                                <dt class="text-muted-foreground">Submitted</dt>
                                <dd class="font-medium">
                                    {{
                                        formatDateTime(
                                            serviceRequest.created_at,
                                        )
                                    }}
                                </dd>
                            </div>
                        </div>
                    </dl>

                    <div class="mt-5 border-t pt-4">
                        <h3 class="mb-1 text-sm text-muted-foreground">
                            Description
                        </h3>
                        <p class="text-sm whitespace-pre-line">
                            {{ serviceRequest.description }}
                        </p>
                    </div>

                    <div
                        v-if="serviceRequest.attachment"
                        class="mt-5 border-t pt-4"
                    >
                        <h3 class="mb-2 text-sm text-muted-foreground">
                            Evidence
                        </h3>
                        <a
                            v-if="serviceRequest.attachment.is_image"
                            :href="serviceRequest.attachment.url"
                            target="_blank"
                            rel="noopener"
                        >
                            <img
                                :src="serviceRequest.attachment.url"
                                :alt="`Evidence for ${serviceRequest.reference}`"
                                class="max-h-72 rounded-lg border object-contain"
                            />
                        </a>
                        <a
                            v-else
                            :href="serviceRequest.attachment.url"
                            target="_blank"
                            rel="noopener"
                            class="inline-flex items-center gap-2 text-sm font-medium text-primary hover:underline"
                        >
                            <FileText class="size-4" aria-hidden="true" />
                            {{ serviceRequest.attachment.name }}
                        </a>
                    </div>

                    <div
                        v-if="serviceRequest.resolution_notes"
                        class="mt-5 rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-sm dark:border-emerald-900 dark:bg-emerald-950"
                    >
                        <h3 class="mb-1 font-medium">
                            Resolution ({{
                                formatDateTime(serviceRequest.completed_at)
                            }})
                        </h3>
                        <p>{{ serviceRequest.resolution_notes }}</p>
                    </div>
                </section>

                <section
                    class="rounded-xl border border-sidebar-border/70 p-5 dark:border-sidebar-border"
                >
                    <h2 class="mb-4 font-semibold">Status history</h2>
                    <StatusTimeline
                        :updates="serviceRequest.status_updates ?? []"
                    />
                </section>
            </div>

            <aside class="space-y-6">
                <section
                    class="rounded-xl border border-sidebar-border/70 p-5 dark:border-sidebar-border"
                >
                    <h2 class="mb-3 font-semibold">Assigned officer</h2>
                    <p
                        v-if="serviceRequest.assigned_officer"
                        class="font-medium"
                        data-test="assigned-officer"
                    >
                        {{ serviceRequest.assigned_officer.name }}
                    </p>
                    <p v-else class="text-sm text-muted-foreground">
                        Not assigned yet. An administrator will assign an
                        officer shortly.
                    </p>

                    <Form
                        v-if="can.assign"
                        v-bind="storeAssignment.form(serviceRequest.id)"
                        v-slot="{ errors, processing }"
                        reset-on-success
                        class="mt-4 space-y-3 border-t pt-4"
                        data-test="assign-form"
                    >
                        <div class="grid gap-1.5">
                            <Label for="officer_id">
                                {{
                                    serviceRequest.assigned_officer
                                        ? 'Reassign to'
                                        : 'Assign to'
                                }}
                            </Label>
                            <NativeSelect
                                id="officer_id"
                                v-model="officerId"
                                name="officer_id"
                                :options="officerOptions"
                                placeholder="Choose an officer"
                            />
                            <InputError :message="errors.officer_id" />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="notes">Notes for the officer</Label>
                            <Textarea
                                id="notes"
                                name="notes"
                                rows="2"
                                placeholder="Optional instructions"
                            />
                            <InputError :message="errors.notes" />
                        </div>
                        <Button
                            type="submit"
                            class="w-full"
                            :disabled="processing"
                        >
                            <Spinner v-if="processing" />
                            {{
                                serviceRequest.assigned_officer
                                    ? 'Reassign'
                                    : 'Assign request'
                            }}
                        </Button>
                    </Form>
                </section>

                <section
                    v-if="can.updateStatus && !isRequesterCancelOnly"
                    class="rounded-xl border border-sidebar-border/70 p-5 dark:border-sidebar-border"
                >
                    <h2 class="mb-3 font-semibold">Update progress</h2>
                    <Form
                        v-bind="storeStatus.form(serviceRequest.id)"
                        v-slot="{ errors, processing }"
                        reset-on-success
                        class="space-y-3"
                        data-test="status-form"
                        @success="nextStatus = ''"
                    >
                        <div class="grid gap-1.5">
                            <Label for="status">New status</Label>
                            <NativeSelect
                                id="status"
                                v-model="nextStatus"
                                name="status"
                                :options="availableStatuses"
                                placeholder="Choose a status"
                            />
                            <InputError :message="errors.status" />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="comment">
                                {{
                                    nextStatus === 'completed'
                                        ? 'Work done (required)'
                                        : 'Comment'
                                }}
                            </Label>
                            <Textarea
                                id="comment"
                                name="comment"
                                rows="3"
                                :placeholder="
                                    nextStatus === 'completed'
                                        ? 'Describe the repair carried out'
                                        : 'Optional progress note'
                                "
                            />
                            <InputError :message="errors.comment" />
                        </div>
                        <Button
                            type="submit"
                            class="w-full"
                            :disabled="processing || nextStatus === ''"
                        >
                            <Spinner v-if="processing" />
                            Save update
                        </Button>
                    </Form>
                </section>

                <section
                    v-if="isRequesterCancelOnly"
                    class="rounded-xl border border-sidebar-border/70 p-5 dark:border-sidebar-border"
                >
                    <h2 class="mb-1 font-semibold">No longer needed?</h2>
                    <p class="mb-3 text-sm text-muted-foreground">
                        You can cancel this request until work starts.
                    </p>
                    <Form
                        v-bind="storeStatus.form(serviceRequest.id)"
                        v-slot="{ processing }"
                        :transform="
                            (data) => ({
                                ...data,
                                status: 'cancelled',
                            })
                        "
                        class="space-y-3"
                    >
                        <Textarea
                            name="comment"
                            rows="2"
                            placeholder="Reason (optional)"
                            aria-label="Reason for cancelling"
                        />
                        <Button
                            type="submit"
                            variant="outline"
                            class="w-full"
                            :disabled="processing"
                            data-test="cancel-request"
                        >
                            Cancel request
                        </Button>
                    </Form>
                </section>

                <section
                    v-if="(serviceRequest.assignments ?? []).length > 0"
                    class="rounded-xl border border-sidebar-border/70 p-5 dark:border-sidebar-border"
                >
                    <h2 class="mb-3 font-semibold">Assignment history</h2>
                    <ul class="space-y-3 text-sm">
                        <li
                            v-for="assignment in serviceRequest.assignments"
                            :key="assignment.id"
                        >
                            <p class="font-medium">
                                {{ assignment.officer.name }}
                            </p>
                            <p class="text-xs text-muted-foreground">
                                by
                                {{ assignment.assigned_by?.name ?? 'System' }}
                                · {{ formatDateTime(assignment.created_at) }}
                            </p>
                            <p v-if="assignment.notes" class="mt-1 text-xs">
                                “{{ assignment.notes }}”
                            </p>
                        </li>
                    </ul>
                </section>
            </aside>
        </div>
    </div>
</template>

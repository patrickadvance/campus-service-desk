<script setup lang="ts">
import { Form, Head, router } from '@inertiajs/vue3';
import { Plus, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { destroy, index, store, update } from '@/routes/admin/categories';
import type { Category } from '@/types/service-desk';

defineProps<{
    categories: Category[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Categories', href: index() }],
    },
});

const editingId = ref<number | null>(null);

function deleteCategory(category: Category): void {
    router.delete(destroy.url(category.id), {
        preserveScroll: true,
        onBefore: () => window.confirm(`Delete the ${category.name} category?`),
    });
}
</script>

<template>
    <Head title="Categories" />

    <div class="mx-auto flex w-full max-w-4xl flex-1 flex-col gap-6 p-4 md:p-6">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">
                Request categories
            </h1>
            <p class="text-sm text-muted-foreground">
                The types of problem users can report. Deactivate a category to
                stop new requests without losing history.
            </p>
        </div>

        <Form
            v-bind="store.form()"
            v-slot="{ errors, processing }"
            reset-on-success
            class="grid gap-3 rounded-xl border border-sidebar-border/70 p-4 sm:grid-cols-[1fr_2fr_auto] sm:items-end dark:border-sidebar-border"
        >
            <input type="hidden" name="is_active" value="1" />
            <div class="grid gap-1.5">
                <Label for="new-name">Name</Label>
                <Input id="new-name" name="name" placeholder="e.g. Security" />
                <InputError :message="errors.name" />
            </div>
            <div class="grid gap-1.5">
                <Label for="new-description">Description</Label>
                <Input
                    id="new-description"
                    name="description"
                    placeholder="What kind of problems belong here?"
                />
                <InputError :message="errors.description" />
            </div>
            <Button type="submit" :disabled="processing">
                <Plus class="size-4" />
                Add
            </Button>
        </Form>

        <ul
            class="divide-y divide-border rounded-xl border border-sidebar-border/70 dark:border-sidebar-border"
        >
            <li v-for="category in categories" :key="category.id" class="p-4">
                <Form
                    v-if="editingId === category.id"
                    v-bind="update.form(category.id)"
                    v-slot="{ errors, processing }"
                    class="grid gap-3 sm:grid-cols-[1fr_2fr_auto_auto] sm:items-end"
                    @success="editingId = null"
                >
                    <div class="grid gap-1.5">
                        <Label :for="`name-${category.id}`">Name</Label>
                        <Input
                            :id="`name-${category.id}`"
                            name="name"
                            :default-value="category.name"
                        />
                        <InputError :message="errors.name" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label :for="`description-${category.id}`"
                            >Description</Label
                        >
                        <Input
                            :id="`description-${category.id}`"
                            name="description"
                            :default-value="category.description ?? ''"
                        />
                    </div>
                    <label class="flex items-center gap-2 pb-2 text-sm">
                        <input type="hidden" name="is_active" value="0" />
                        <input
                            type="checkbox"
                            name="is_active"
                            value="1"
                            :checked="category.is_active"
                        />
                        Active
                    </label>
                    <div class="flex gap-2">
                        <Button type="submit" size="sm" :disabled="processing"
                            >Save</Button
                        >
                        <Button
                            type="button"
                            size="sm"
                            variant="ghost"
                            @click="editingId = null"
                            >Cancel</Button
                        >
                    </div>
                </Form>
                <div v-else class="flex items-center justify-between gap-4">
                    <div class="min-w-0">
                        <p class="font-medium">
                            {{ category.name }}
                            <span
                                v-if="!category.is_active"
                                class="ml-1 text-xs font-normal text-muted-foreground"
                                >(inactive)</span
                            >
                        </p>
                        <p class="text-sm text-muted-foreground">
                            {{ category.description }}
                        </p>
                    </div>
                    <div class="flex shrink-0 items-center gap-3">
                        <span class="text-sm text-muted-foreground tabular-nums"
                            >{{ category.requests_count }} requests</span
                        >
                        <Button
                            size="sm"
                            variant="outline"
                            @click="editingId = category.id"
                            >Edit</Button
                        >
                        <Button
                            size="sm"
                            variant="ghost"
                            :aria-label="`Delete ${category.name}`"
                            @click="deleteCategory(category)"
                        >
                            <Trash2 class="size-4" />
                        </Button>
                    </div>
                </div>
            </li>
        </ul>
    </div>
</template>

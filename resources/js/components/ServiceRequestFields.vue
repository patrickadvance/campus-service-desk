<script setup lang="ts">
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import NativeSelect from '@/components/NativeSelect.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import type { Category, Option, ServiceRequest } from '@/types/service-desk';

const props = defineProps<{
    errors: Record<string, string | undefined>;
    categories: Category[];
    priorities: Option[];
    serviceRequest?: ServiceRequest;
}>();

const categoryId = ref<string>(
    props.serviceRequest?.category
        ? String(props.serviceRequest.category.id)
        : '',
);
const priority = ref<string>(props.serviceRequest?.priority.value ?? 'medium');
const description = ref<string>(props.serviceRequest?.description ?? '');

const selectedCategory = () =>
    props.categories.find(
        (category) => String(category.id) === categoryId.value,
    );
</script>

<template>
    <div class="grid gap-6">
        <div class="grid gap-6 sm:grid-cols-2">
            <div class="grid gap-2">
                <Label for="request_category_id">Type of problem</Label>
                <NativeSelect
                    id="request_category_id"
                    v-model="categoryId"
                    name="request_category_id"
                    :options="
                        categories.map((category) => ({
                            value: String(category.id),
                            label: category.name,
                        }))
                    "
                    placeholder="Choose a category"
                    required
                    :aria-invalid="!!errors.request_category_id"
                />
                <p
                    v-if="selectedCategory()?.description"
                    class="text-xs text-muted-foreground"
                >
                    {{ selectedCategory()?.description }}
                </p>
                <InputError :message="errors.request_category_id" />
            </div>

            <div class="grid gap-2">
                <Label for="priority">Priority</Label>
                <NativeSelect
                    id="priority"
                    v-model="priority"
                    name="priority"
                    :options="priorities"
                    required
                    :aria-invalid="!!errors.priority"
                />
                <p class="text-xs text-muted-foreground">
                    Use "Urgent" only for safety hazards such as sparking
                    sockets or flooding.
                </p>
                <InputError :message="errors.priority" />
            </div>
        </div>

        <div class="grid gap-2">
            <Label for="title">Short title</Label>
            <Input
                id="title"
                name="title"
                :default-value="serviceRequest?.title"
                placeholder="e.g. Leaking pipe in bathroom"
                maxlength="120"
                required
                :aria-invalid="!!errors.title"
            />
            <InputError :message="errors.title" />
        </div>

        <div class="grid gap-2">
            <Label for="location">Location</Label>
            <Input
                id="location"
                name="location"
                :default-value="serviceRequest?.location"
                placeholder="e.g. Hostel B, Room 204"
                maxlength="150"
                required
                :aria-invalid="!!errors.location"
            />
            <InputError :message="errors.location" />
        </div>

        <div class="grid gap-2">
            <Label for="description">Describe the problem</Label>
            <Textarea
                id="description"
                v-model="description"
                name="description"
                rows="5"
                maxlength="2000"
                placeholder="What is wrong, when did it start, and is anything at risk?"
                required
                :aria-invalid="!!errors.description"
            />
            <p class="text-right text-xs text-muted-foreground">
                {{ description.length }} / 2000
            </p>
            <InputError :message="errors.description" />
        </div>

        <div class="grid gap-2">
            <Label for="attachment">
                Evidence (optional)
                <span class="font-normal text-muted-foreground"
                    >— photo or PDF, max 5 MB</span
                >
            </Label>
            <Input
                id="attachment"
                name="attachment"
                type="file"
                accept="image/jpeg,image/png,image/webp,application/pdf"
                :aria-invalid="!!errors.attachment"
            />
            <p
                v-if="serviceRequest?.attachment"
                class="text-xs text-muted-foreground"
            >
                Current file: {{ serviceRequest.attachment.name }}. Choosing a
                new file replaces it.
            </p>
            <InputError :message="errors.attachment" />
        </div>
    </div>
</template>

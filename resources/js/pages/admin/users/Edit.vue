<script setup lang="ts">
import { Form, Head, Link, setLayoutProps } from '@inertiajs/vue3';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import NativeSelect from '@/components/NativeSelect.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { edit, index, update } from '@/routes/admin/users';
import type { ManagedUser, Option } from '@/types/service-desk';

const props = defineProps<{
    user: ManagedUser;
    roles: Option[];
    isSelf: boolean;
}>();

setLayoutProps({
    breadcrumbs: [
        { title: 'Users', href: index() },
        { title: props.user.name, href: edit(props.user.id) },
    ],
});

const role = ref<string>(props.user.role?.slug ?? 'student');
const isActive = ref<string>(props.user.is_active ? '1' : '0');
</script>

<template>
    <Head :title="`Edit ${user.name}`" />

    <div class="mx-auto w-full max-w-2xl p-4 md:p-6">
        <div class="mb-6">
            <h1 class="text-2xl font-semibold tracking-tight">
                {{ user.name }}
            </h1>
            <p class="text-sm text-muted-foreground">
                Update this account's details, role or access.
            </p>
        </div>

        <Form
            v-bind="update.form(user.id)"
            v-slot="{ errors, processing }"
            class="grid gap-6 rounded-xl border border-sidebar-border/70 p-6 dark:border-sidebar-border"
        >
            <div class="grid gap-6 sm:grid-cols-2">
                <div class="grid gap-2">
                    <Label for="name">Full name</Label>
                    <Input
                        id="name"
                        name="name"
                        :default-value="user.name"
                        required
                    />
                    <InputError :message="errors.name" />
                </div>
                <div class="grid gap-2">
                    <Label for="email">Email address</Label>
                    <Input
                        id="email"
                        name="email"
                        type="email"
                        :default-value="user.email"
                        required
                    />
                    <InputError :message="errors.email" />
                </div>
                <div class="grid gap-2">
                    <Label for="role">Role</Label>
                    <NativeSelect
                        id="role"
                        v-model="role"
                        name="role"
                        :options="roles"
                    />
                    <InputError :message="errors.role" />
                </div>
                <div class="grid gap-2">
                    <Label for="is_active">Account status</Label>
                    <NativeSelect
                        id="is_active"
                        v-model="isActive"
                        name="is_active"
                        :options="[
                            { value: '1', label: 'Active' },
                            {
                                value: '0',
                                label: 'Deactivated (cannot sign in)',
                            },
                        ]"
                    />
                    <InputError :message="errors.is_active" />
                </div>
                <div class="grid gap-2">
                    <Label for="department">Department / Unit</Label>
                    <Input
                        id="department"
                        name="department"
                        :default-value="user.department ?? ''"
                    />
                    <InputError :message="errors.department" />
                </div>
                <div class="grid gap-2">
                    <Label for="phone">Phone</Label>
                    <Input
                        id="phone"
                        name="phone"
                        type="tel"
                        :default-value="user.phone ?? ''"
                    />
                    <InputError :message="errors.phone" />
                </div>
            </div>
            <p v-if="isSelf" class="text-sm text-muted-foreground">
                This is your own account, so you cannot remove your
                administrator role or deactivate it.
            </p>
            <div class="flex justify-end gap-3">
                <Button variant="ghost" as-child>
                    <Link :href="index()">Cancel</Link>
                </Button>
                <Button type="submit" :disabled="processing">
                    <Spinner v-if="processing" />
                    Save changes
                </Button>
            </div>
        </Form>
    </div>
</template>

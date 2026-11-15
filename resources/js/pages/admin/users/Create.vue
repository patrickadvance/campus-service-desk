<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import NativeSelect from '@/components/NativeSelect.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { create, index, store } from '@/routes/admin/users';
import type { Option } from '@/types/service-desk';

defineProps<{
    roles: Option[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Users', href: index() },
            { title: 'Add user', href: create() },
        ],
    },
});

const role = ref('maintenance_officer');
</script>

<template>
    <Head title="Add user" />

    <div class="mx-auto w-full max-w-2xl p-4 md:p-6">
        <div class="mb-6">
            <h1 class="text-2xl font-semibold tracking-tight">Add user</h1>
            <p class="text-sm text-muted-foreground">
                Create accounts for maintenance officers and administrators.
                Students and staff can also register themselves.
            </p>
        </div>

        <Form
            v-bind="store.form()"
            v-slot="{ errors, processing }"
            class="grid gap-6 rounded-xl border border-sidebar-border/70 p-6 dark:border-sidebar-border"
        >
            <div class="grid gap-6 sm:grid-cols-2">
                <div class="grid gap-2">
                    <Label for="name">Full name</Label>
                    <Input id="name" name="name" required autocomplete="off" />
                    <InputError :message="errors.name" />
                </div>
                <div class="grid gap-2">
                    <Label for="email">Email address</Label>
                    <Input
                        id="email"
                        name="email"
                        type="email"
                        required
                        autocomplete="off"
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
                    <Label for="department">Department / Unit</Label>
                    <Input id="department" name="department" />
                    <InputError :message="errors.department" />
                </div>
                <div class="grid gap-2">
                    <Label for="phone">Phone</Label>
                    <Input id="phone" name="phone" type="tel" />
                    <InputError :message="errors.phone" />
                </div>
            </div>
            <div class="grid gap-6 sm:grid-cols-2">
                <div class="grid gap-2">
                    <Label for="password">Temporary password</Label>
                    <PasswordInput
                        id="password"
                        name="password"
                        required
                        autocomplete="new-password"
                    />
                    <InputError :message="errors.password" />
                </div>
                <div class="grid gap-2">
                    <Label for="password_confirmation">Confirm password</Label>
                    <PasswordInput
                        id="password_confirmation"
                        name="password_confirmation"
                        required
                        autocomplete="new-password"
                    />
                </div>
            </div>
            <div class="flex justify-end gap-3">
                <Button variant="ghost" as-child>
                    <Link :href="index()">Cancel</Link>
                </Button>
                <Button type="submit" :disabled="processing">
                    <Spinner v-if="processing" />
                    Create account
                </Button>
            </div>
        </Form>
    </div>
</template>

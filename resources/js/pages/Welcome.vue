<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    BarChart3,
    BellRing,
    Camera,
    ClipboardCheck,
    Droplets,
    Lamp,
    Projector,
    ShieldCheck,
    Sofa,
    Wifi,
    Zap,
} from '@lucide/vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { dashboard, login, register } from '@/routes';

const problemTypes = [
    { label: 'Faulty electricity', icon: Zap },
    { label: 'Damaged furniture', icon: Sofa },
    { label: 'Leaking pipes', icon: Droplets },
    { label: 'Internet problems', icon: Wifi },
    { label: 'Classroom equipment', icon: Projector },
    { label: 'Hostel maintenance', icon: Lamp },
];

const steps = [
    {
        title: 'Report',
        description:
            'Describe the fault, add its location and attach a photo as evidence.',
        icon: Camera,
    },
    {
        title: 'Assign',
        description:
            'An administrator assigns the job to the right maintenance officer.',
        icon: ClipboardCheck,
    },
    {
        title: 'Track',
        description:
            'Follow progress live and get notified by email and in-app at every step.',
        icon: BellRing,
    },
    {
        title: 'Resolve',
        description:
            'The officer records the repair and the request is closed with a full history.',
        icon: ShieldCheck,
    },
];
</script>

<template>
    <Head title="Welcome" />

    <div class="min-h-screen bg-background text-foreground">
        <header
            class="mx-auto flex max-w-6xl items-center justify-between px-6 py-5"
        >
            <div class="flex items-center gap-2">
                <div
                    class="flex size-9 items-center justify-center rounded-lg bg-primary text-primary-foreground"
                >
                    <AppLogoIcon class="size-5" />
                </div>
                <span class="font-semibold">{{ $page.props.name }}</span>
            </div>
            <nav class="flex items-center gap-2 text-sm">
                <Link
                    v-if="$page.props.auth.user"
                    :href="dashboard()"
                    class="rounded-md bg-primary px-4 py-2 font-medium text-primary-foreground hover:bg-primary/90"
                >
                    Go to dashboard
                </Link>
                <template v-else>
                    <Link
                        :href="login()"
                        class="rounded-md px-4 py-2 font-medium hover:bg-accent"
                    >
                        Log in
                    </Link>
                    <Link
                        :href="register()"
                        class="rounded-md bg-primary px-4 py-2 font-medium text-primary-foreground hover:bg-primary/90"
                    >
                        Register
                    </Link>
                </template>
            </nav>
        </header>

        <main class="mx-auto max-w-6xl px-6">
            <section class="grid gap-10 py-14 lg:grid-cols-2 lg:items-center">
                <div>
                    <p
                        class="mb-3 inline-flex rounded-full border px-3 py-1 text-xs font-medium text-muted-foreground"
                    >
                        University Facilities &amp; Maintenance
                    </p>
                    <h1
                        class="text-4xl font-semibold tracking-tight text-balance sm:text-5xl"
                    >
                        Report campus faults once. Track them to the fix.
                    </h1>
                    <p class="mt-4 max-w-xl text-lg text-muted-foreground">
                        No more phone calls, paper forms or lost WhatsApp
                        messages. Students and staff submit service requests
                        online, maintenance officers update progress, and
                        administrators see everything in one place.
                    </p>
                    <div class="mt-8 flex flex-wrap gap-3">
                        <Link
                            :href="
                                $page.props.auth.user ? dashboard() : register()
                            "
                            class="rounded-md bg-primary px-5 py-2.5 text-sm font-medium text-primary-foreground hover:bg-primary/90"
                        >
                            {{
                                $page.props.auth.user
                                    ? 'Open my dashboard'
                                    : 'Report a problem'
                            }}
                        </Link>
                        <Link
                            v-if="!$page.props.auth.user"
                            :href="login()"
                            class="rounded-md border px-5 py-2.5 text-sm font-medium hover:bg-accent"
                        >
                            I already have an account
                        </Link>
                    </div>
                </div>
                <div
                    class="grid grid-cols-2 gap-3 rounded-2xl border bg-muted/30 p-6 sm:grid-cols-3"
                >
                    <div
                        v-for="problem in problemTypes"
                        :key="problem.label"
                        class="flex flex-col items-center gap-2 rounded-xl border bg-background p-4 text-center text-sm"
                    >
                        <component
                            :is="problem.icon"
                            class="size-6 text-primary"
                            aria-hidden="true"
                        />
                        {{ problem.label }}
                    </div>
                </div>
            </section>

            <section class="border-t py-14">
                <h2 class="mb-8 text-2xl font-semibold tracking-tight">
                    How it works
                </h2>
                <ol class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                    <li
                        v-for="(step, index) in steps"
                        :key="step.title"
                        class="rounded-xl border p-5"
                    >
                        <div class="mb-3 flex items-center gap-3">
                            <span
                                class="flex size-8 items-center justify-center rounded-full bg-primary text-sm font-semibold text-primary-foreground"
                                >{{ index + 1 }}</span
                            >
                            <component
                                :is="step.icon"
                                class="size-5 text-muted-foreground"
                                aria-hidden="true"
                            />
                        </div>
                        <h3 class="font-semibold">{{ step.title }}</h3>
                        <p class="mt-1 text-sm text-muted-foreground">
                            {{ step.description }}
                        </p>
                    </li>
                </ol>
            </section>

            <section
                class="mb-14 flex flex-col items-start justify-between gap-4 rounded-2xl border bg-muted/30 p-8 sm:flex-row sm:items-center"
            >
                <div class="flex items-center gap-3">
                    <BarChart3 class="size-8 text-primary" aria-hidden="true" />
                    <div>
                        <p class="font-semibold">Accountability built in</p>
                        <p class="text-sm text-muted-foreground">
                            Every action is logged, and administrators can
                            export reports at any time.
                        </p>
                    </div>
                </div>
            </section>
        </main>

        <footer class="border-t py-6 text-center text-xs text-muted-foreground">
            &copy; {{ new Date().getFullYear() }} {{ $page.props.name }} · MIT
            8333 Advanced Web Application Development
        </footer>
    </div>
</template>

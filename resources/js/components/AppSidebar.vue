<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    BarChart3,
    BookOpen,
    ClipboardList,
    FolderCog,
    History,
    LayoutGrid,
    PlusCircle,
    Users,
    Wrench,
} from '@lucide/vue';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavFooter from '@/components/NavFooter.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import { index as adminActivityIndex } from '@/routes/admin/activity';
import { index as adminCategoriesIndex } from '@/routes/admin/categories';
import { index as adminUsersIndex } from '@/routes/admin/users';
import { docs as apiDocs } from '@/routes/api';
import { index as reportsIndex } from '@/routes/reports';
import {
    create as createRequest,
    index as requestsIndex,
} from '@/routes/service-requests';
import type { NavItem } from '@/types';

const page = usePage();

const roleSlug = computed(() => page.props.auth.role?.slug);

const mainNavItems = computed<NavItem[]>(() => {
    const items: NavItem[] = [
        { title: 'Dashboard', href: dashboard(), icon: LayoutGrid },
    ];

    if (roleSlug.value === 'student' || roleSlug.value === 'staff') {
        items.push(
            { title: 'New Request', href: createRequest(), icon: PlusCircle },
            {
                title: 'My Requests',
                href: requestsIndex(),
                icon: ClipboardList,
            },
        );
    }

    if (roleSlug.value === 'maintenance_officer') {
        items.push({ title: 'My Jobs', href: requestsIndex(), icon: Wrench });
    }

    if (roleSlug.value === 'administrator') {
        items.push(
            {
                title: 'All Requests',
                href: requestsIndex(),
                icon: ClipboardList,
            },
            { title: 'Reports', href: reportsIndex(), icon: BarChart3 },
        );
    }

    return items;
});

const adminNavItems: NavItem[] = [
    { title: 'Users', href: adminUsersIndex(), icon: Users },
    { title: 'Categories', href: adminCategoriesIndex(), icon: FolderCog },
    { title: 'Audit Trail', href: adminActivityIndex(), icon: History },
];

const footerNavItems: NavItem[] = [
    { title: 'API Documentation', href: apiDocs(), icon: BookOpen },
];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
            <NavMain
                v-if="roleSlug === 'administrator'"
                :items="adminNavItems"
                label="Administration"
            />
        </SidebarContent>

        <SidebarFooter>
            <NavFooter :items="footerNavItems" />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>

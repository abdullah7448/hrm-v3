<template>
    <div class="flex h-screen overflow-hidden bg-gray-50">
        <!-- Mobile backdrop -->
        <div v-if="sidebarOpen" class="fixed inset-0 z-40 bg-gray-900/30 lg:hidden" @click="sidebarOpen = false" />

        <!-- Sidebar -->
        <aside
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
            class="fixed inset-y-0 left-0 z-50 flex w-60 flex-col border-r border-gray-200 bg-white transition-transform duration-200 lg:static lg:translate-x-0"
        >
            <div class="flex h-14 items-center gap-2.5 px-4 border-b border-gray-200">
                <Link :href="route('dashboard')" class="flex min-w-0 items-center gap-2.5">
                    <img
                        v-if="settings.app_logo_url"
                        :src="settings.app_logo_url"
                        :alt="appName"
                        class="h-7 w-7 rounded object-contain"
                    />
                    <span v-else class="flex h-7 w-7 items-center justify-center rounded-md bg-brand-700 text-[13px] font-semibold text-white">
                        {{ appName.charAt(0) }}
                    </span>
                    <span class="truncate text-[15px] font-semibold text-gray-900">{{ appName }}</span>
                </Link>
                <button class="ml-auto text-gray-400 hover:text-gray-600 lg:hidden" @click="sidebarOpen = false" aria-label="Close menu">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                </button>
            </div>

            <!-- Company being managed (Super Admin) -->
            <div v-if="activeCompany && isSuperAdmin" class="mx-3 mt-3 rounded-md border border-amber-200 bg-amber-50 px-3 py-2">
                <div class="text-[11px] text-amber-700">Managing company</div>
                <div class="flex items-center justify-between gap-2">
                    <span class="truncate text-sm font-medium text-amber-950">{{ activeCompany.name }}</span>
                    <Link :href="route('companies.exit')" method="post" as="button" class="shrink-0 text-xs font-medium text-amber-800 underline-offset-2 hover:underline">
                        Exit
                    </Link>
                </div>
            </div>

            <nav class="flex-1 overflow-y-auto px-3 py-3">
                <template v-for="section in navSections" :key="section.label">
                    <div v-if="section.items.length" class="mb-4">
                        <div v-if="section.label" class="px-2 pb-1 text-[11px] font-medium text-gray-400">{{ section.label }}</div>
                        <ul class="space-y-px">
                            <li v-for="item in section.items" :key="item.label">
                                <Link
                                    :href="item.href"
                                    :class="item.active ? 'bg-gray-100 text-gray-900' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900'"
                                    class="group flex h-8 items-center gap-2.5 rounded-md px-2 text-[13.5px] font-medium"
                                >
                                    <svg
                                        :class="item.active ? 'text-brand-700' : 'text-gray-400 group-hover:text-gray-500'"
                                        class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"
                                    >
                                        <path stroke-linecap="round" stroke-linejoin="round" :d="icons[item.icon]" />
                                    </svg>
                                    <span class="truncate">{{ item.label }}</span>
                                    <span v-if="item.count" class="ml-auto text-xs text-gray-400">{{ item.count }}</span>
                                </Link>
                                <ul v-if="item.children && item.active" class="mt-px mb-1 ml-[1.15rem] space-y-px border-l border-gray-200 pl-3">
                                    <li v-for="child in item.children" :key="child.label">
                                        <Link
                                            :href="child.href"
                                            :class="child.active ? 'text-gray-900 font-medium' : 'text-gray-500 hover:text-gray-900'"
                                            class="flex h-7 items-center text-[13px]"
                                        >
                                            {{ child.label }}
                                        </Link>
                                    </li>
                                </ul>
                            </li>
                        </ul>
                    </div>
                </template>
            </nav>

            <!-- Account -->
            <div class="relative border-t border-gray-200 p-2" ref="accountMenuRef">
                <button
                    type="button"
                    class="flex w-full items-center gap-2.5 rounded-md p-2 text-left hover:bg-gray-50"
                    @click="accountMenuOpen = !accountMenuOpen"
                >
                    <span class="avatar">
                        <img v-if="user?.photo" :src="user.photo" :alt="user?.name" class="h-full w-full object-cover" />
                        <template v-else>{{ initials(user?.name) }}</template>
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm font-medium text-gray-900">{{ user?.name || 'User' }}</span>
                        <span class="block truncate text-xs text-gray-500">{{ roleName }}</span>
                    </span>
                    <svg class="h-4 w-4 text-gray-400" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 15 12 18.75 15.75 15m-7.5-6L12 5.25 15.75 9" /></svg>
                </button>
                <div
                    v-if="accountMenuOpen"
                    class="absolute bottom-full left-2 right-2 mb-1 rounded-md border border-gray-200 bg-white py-1 shadow-lg"
                >
                    <Link :href="route('profile.edit')" class="block px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-50">Profile settings</Link>
                    <Link :href="route('logout')" method="post" as="button" class="block w-full px-3 py-1.5 text-left text-sm text-gray-700 hover:bg-gray-50">
                        Sign out
                    </Link>
                </div>
            </div>
        </aside>

        <!-- Main -->
        <main class="flex h-screen min-w-0 flex-1 flex-col overflow-y-auto">
            <header class="sticky top-0 z-30 flex h-14 shrink-0 items-center gap-3 border-b border-gray-200 bg-white/90 px-4 backdrop-blur lg:px-8">
                <button class="-ml-1 rounded-md p-1 text-gray-500 hover:bg-gray-100 lg:hidden" @click="sidebarOpen = true" aria-label="Open menu">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" /></svg>
                </button>
                <div class="min-w-0 flex-1 text-[15px] font-semibold text-gray-900 [&_h1]:text-[15px] [&_h2]:text-[15px] [&_h1]:font-semibold [&_h2]:font-semibold">
                    <slot name="header">Dashboard</slot>
                </div>
                <div class="hidden items-center gap-2 text-sm text-gray-500 sm:flex">
                    <template v-if="companyName">
                        <span class="truncate max-w-[14rem]">{{ companyName }}</span>
                        <span class="text-gray-300">·</span>
                    </template>
                    <span>{{ today }}</span>
                </div>
            </header>

            <div class="mx-auto w-full max-w-[1400px] px-4 py-6 lg:px-8">
                <slot />
            </div>
        </main>
    </div>
</template>

<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { ref, computed, watch, onMounted, onBeforeUnmount } from 'vue';
import { swalSuccess, swalError } from '@/utils/swal';
import { useTipsoiAutoSync } from '@/composables/useTipsoiAutoSync';

// Keeps Tipsoi attendance fresh while anyone is logged in (throttled server-side).
useTipsoiAutoSync();

const page = usePage();
const sidebarOpen = ref(false);
const accountMenuOpen = ref(false);
const accountMenuRef = ref(null);

const user = computed(() => page.props.auth?.user);
const settings = computed(() => page.props.system_settings || {});
const appName = computed(() => settings.value.app_name || 'BluHRM');
const activeCompany = computed(() => page.props.active_company);
const companyName = computed(() => activeCompany.value?.name || user.value?.company?.name || null);

const roles = computed(() => {
    const raw = user.value?.roles || [];
    return (Array.isArray(raw) ? raw : Object.values(raw)).map((r) => String(r).toLowerCase());
});
const hasRole = (name) => roles.value.includes(name.toLowerCase());
const isSuperAdmin = computed(() => hasRole('Super Admin') || hasRole('super_admin'));
const roleName = computed(() => {
    const raw = user.value?.roles || [];
    return (Array.isArray(raw) ? raw : Object.values(raw))[0] || 'User';
});

const today = new Intl.DateTimeFormat('en-GB', { weekday: 'short', day: 'numeric', month: 'short' }).format(new Date());

const initials = (name = '') =>
    name.split(' ').filter(Boolean).slice(0, 2).map((p) => p[0]).join('').toUpperCase() || 'U';

const is = (pattern) => route().current(pattern);
const item = (label, routeName, icon, activePattern = routeName, extra = {}) => ({
    label,
    href: route(routeName),
    icon,
    active: is(activePattern),
    ...extra,
});

const navSections = computed(() => {
    const showCompanyAdmin = hasRole('Company Admin') || (isSuperAdmin.value && activeCompany.value);
    const sections = [{ label: '', items: [item('Dashboard', 'dashboard', 'home')] }];

    if (isSuperAdmin.value) {
        sections.push({
            label: 'Platform',
            items: [
                item('Companies', 'companies.index', 'building', 'companies.*'),
                ...(!activeCompany.value ? [item('Biometric devices', 'biometric.index', 'fingerprint', 'biometric.*')] : []),
                item('Settings', 'system-settings.index', 'cog', 'system-settings.*'),
            ],
        });
    }

    if (showCompanyAdmin) {
        sections.push(
            {
                label: 'People',
                items: [
                    item('Employees', 'employees.index', 'users', 'employees.*', {
                        children: [
                            { label: 'Active', href: route('employees.index'), active: is('employees.index') },
                            { label: 'Fired', href: route('employees.fired'), active: is('employees.fired') },
                            { label: 'Resigned', href: route('employees.resigned'), active: is('employees.resigned') },
                        ],
                    }),
                    item('Departments', 'departments.index', 'squares', 'departments.*'),
                    item('Positions', 'positions.index', 'briefcase', 'positions.*'),
                    item('Job applications', 'applications.index', 'inbox', 'applications.*'),
                ],
            },
            {
                label: 'Time & attendance',
                items: [
                    item('Attendance', 'company.attendance.today', 'calendar', 'company.attendance.*'),
                    item('Leave requests', 'leaves.index', 'sun', 'leaves.*'),
                    item('Shifts', 'shifts.index', 'clock', 'shifts.*'),
                    item('Biometric devices', 'biometric.index', 'fingerprint', 'biometric.*'),
                ],
            },
            {
                label: 'Performance',
                items: [
                    item('Tasks', 'tasks.index', 'check', 'tasks.*'),
                    item('Performance', 'performance.index', 'chart', 'performance.*'),
                    item('KPI report', 'kpi.index', 'target', 'kpi.*'),
                ],
            },
            {
                label: 'Settings',
                items: [item('Email template', 'email-templates.index', 'mail', 'email-templates.*')],
            },
        );
    }

    if (hasRole('Employee')) {
        sections.push({
            label: 'My workspace',
            items: [
                item('My attendance', 'my-attendance', 'calendar'),
                item('My tasks', 'my-tasks', 'check', 'my-tasks*'),
                item('My KPI', 'my-kpi', 'target', 'my-kpi*'),
                item('Leave', 'leaves.index', 'sun', 'leaves.*'),
            ],
        });
    }

    return sections;
});

// Heroicons (outline, 24px) path data
const icons = {
    home: 'm2.25 12 8.954-8.955a1.126 1.126 0 0 1 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25',
    building: 'M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21',
    fingerprint: 'M7.864 4.243A7.5 7.5 0 0 1 19.5 10.5c0 2.92-.556 5.709-1.568 8.268M5.742 6.364A7.465 7.465 0 0 0 4.5 10.5a7.464 7.464 0 0 1-1.15 3.993m1.989 3.559A11.209 11.209 0 0 0 8.25 10.5a3.75 3.75 0 1 1 7.5 0c0 .527-.021 1.049-.064 1.565M12 10.5a14.94 14.94 0 0 1-3.6 9.75m6.633-4.596a18.666 18.666 0 0 1-2.485 5.33',
    cog: 'M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.325.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.241-.438.613-.43.992a7.723 7.723 0 0 1 0 .255c-.008.378.137.75.43.991l1.004.827c.424.35.534.955.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.47 6.47 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.281c-.09.543-.56.94-1.11.94h-2.594c-.55 0-1.019-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.991a6.932 6.932 0 0 1 0-.255c.007-.38-.138-.751-.43-.992l-1.004-.827a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.086.22-.128.332-.183.582-.495.644-.869l.214-1.28Z M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z',
    users: 'M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z',
    squares: 'M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z',
    briefcase: 'M20.25 14.15v4.25c0 1.094-.787 2.036-1.872 2.18-2.087.277-4.216.42-6.378.42s-4.291-.143-6.378-.42c-1.085-.144-1.872-1.086-1.872-2.18v-4.25m16.5 0a2.18 2.18 0 0 0 .75-1.661V8.706c0-1.081-.768-2.015-1.837-2.175a48.114 48.114 0 0 0-3.413-.387m4.5 8.006c-.194.165-.42.295-.673.38A23.978 23.978 0 0 1 12 15.75c-2.648 0-5.195-.429-7.577-1.22a2.016 2.016 0 0 1-.673-.38m0 0A2.18 2.18 0 0 1 3 12.489V8.706c0-1.081.768-2.015 1.837-2.175a48.111 48.111 0 0 1 3.413-.387m7.5 0V5.25A2.25 2.25 0 0 0 13.5 3h-3a2.25 2.25 0 0 0-2.25 2.25v.894m7.5 0a48.667 48.667 0 0 0-7.5 0',
    inbox: 'M2.25 13.5h3.86a2.25 2.25 0 0 1 2.012 1.244l.256.512a2.25 2.25 0 0 0 2.013 1.244h3.218a2.25 2.25 0 0 0 2.013-1.244l.256-.512a2.25 2.25 0 0 1 2.013-1.244h3.859m-19.5.338V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18v-4.162c0-.224-.034-.447-.1-.661L19.24 5.338a2.25 2.25 0 0 0-2.15-1.588H6.911a2.25 2.25 0 0 0-2.15 1.588L2.35 13.177a2.25 2.25 0 0 0-.1.661Z',
    calendar: 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5',
    sun: 'M12 3v2.25m6.364.386-1.591 1.591M21 12h-2.25m-.386 6.364-1.591-1.591M12 18.75V21m-4.773-4.227-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z',
    clock: 'M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
    check: 'M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
    chart: 'M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z',
    target: 'M3.75 3v11.25A2.25 2.25 0 0 0 6 16.5h2.25M3.75 3h-1.5m1.5 0h16.5m0 0h1.5m-1.5 0v11.25A2.25 2.25 0 0 1 18 16.5h-2.25m-7.5 0h7.5m-7.5 0-1 3m8.5-3 1 3m0 0 .5 1.5m-.5-1.5h-9.5m0 0-.5 1.5M9 11.25v1.5M12 9v3.75m3-6v6',
    mail: 'M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75',
};

// Close the mobile drawer and account menu after navigating
watch(() => page.url, () => {
    sidebarOpen.value = false;
    accountMenuOpen.value = false;
});

const closeOnOutsideClick = (event) => {
    if (accountMenuRef.value && !accountMenuRef.value.contains(event.target)) accountMenuOpen.value = false;
};
onMounted(() => document.addEventListener('click', closeOnOutsideClick));
onBeforeUnmount(() => document.removeEventListener('click', closeOnOutsideClick));

watch(
    () => page.props.flash,
    (flash) => {
        if (flash?.success) swalSuccess(flash.success);
        else if (flash?.error) swalError(flash.error);
    },
    { immediate: true },
);
</script>

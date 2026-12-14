<template>
    <Head :title="`Welcome to ${$page.props.system_settings?.app_name || 'BluHRM'}`" />

    <div class="flex min-h-screen flex-col bg-white text-gray-900">
        <!-- Top bar -->
        <nav class="border-b border-gray-200">
            <div class="mx-auto flex h-14 max-w-6xl items-center justify-between px-4 sm:px-6">
                <Link href="/" class="flex items-center gap-2.5">
                    <img
                        v-if="$page.props.system_settings?.app_logo_url"
                        :src="$page.props.system_settings.app_logo_url"
                        :alt="$page.props.system_settings?.app_name || 'Logo'"
                        class="h-7 w-7 rounded object-contain"
                    />
                    <span
                        v-else
                        class="flex h-7 w-7 items-center justify-center rounded-md bg-brand-700 text-[13px] font-semibold text-white"
                    >
                        {{ ($page.props.system_settings?.app_name || 'BluHRM').charAt(0) }}
                    </span>
                    <span class="text-[15px] font-semibold text-gray-900">
                        {{ $page.props.system_settings?.app_name || 'BluHRM' }}
                    </span>
                </Link>

                <div class="flex items-center gap-2">
                    <Link v-if="$page.props.auth.user" :href="route('dashboard')" class="btn btn-primary">
                        Dashboard
                    </Link>
                    <Link v-else-if="canLogin" :href="route('login')" class="btn btn-primary">
                        Log in
                    </Link>
                </div>
            </div>
        </nav>

        <!-- Intro -->
        <main class="flex-1">
            <div class="mx-auto max-w-6xl px-4 pb-16 pt-20 sm:px-6">
                <div class="max-w-2xl">
                    <h1 class="text-3xl font-semibold tracking-tight text-gray-900 sm:text-4xl">
                        HR management for modern companies
                    </h1>
                    <p class="mt-4 text-base leading-relaxed text-gray-600">
                        Run your recruitment funnel, keep employee records secure, and manage your workforce across companies from one place.
                    </p>
                    <div class="mt-8 flex gap-2">
                        <Link v-if="$page.props.auth.user" :href="route('dashboard')" class="btn btn-primary h-10 px-4">
                            Go to workspace
                        </Link>
                        <Link v-else-if="canLogin" :href="route('login')" class="btn btn-primary h-10 px-4">
                            Sign in
                        </Link>
                    </div>
                </div>
            </div>

            <!-- Features -->
            <div class="border-t border-gray-200 bg-gray-50">
                <div class="mx-auto grid max-w-6xl grid-cols-1 gap-8 px-4 py-14 sm:px-6 md:grid-cols-3">
                    <div>
                        <h3 class="section-title">Multi-tenant architecture</h3>
                        <p class="mt-1.5 text-sm leading-relaxed text-gray-600">
                            Manage multiple companies from a single system. Data is isolated per company and access is role-based.
                        </p>
                    </div>
                    <div>
                        <h3 class="section-title">Recruitment</h3>
                        <p class="mt-1.5 text-sm leading-relaxed text-gray-600">
                            Multi-stage funnel with IQ and departmental assessments. Convert successful candidates into employees in one step.
                        </p>
                    </div>
                    <div>
                        <h3 class="section-title">Employee management</h3>
                        <p class="mt-1.5 text-sm leading-relaxed text-gray-600">
                            Track active employees, manage roles, process terminations and keep complete digital personnel files.
                        </p>
                    </div>
                </div>
            </div>
        </main>

        <footer class="border-t border-gray-200">
            <div class="mx-auto max-w-6xl px-4 py-6 text-xs text-gray-500 sm:px-6">
                &copy; {{ currentYear }} {{ $page.props.system_settings?.app_name || 'BluHRM' }}. All rights reserved.
            </div>
        </footer>
    </div>
</template>

<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';

defineProps({
    canLogin: Boolean,
});

const currentYear = computed(() => new Date().getFullYear());
</script>

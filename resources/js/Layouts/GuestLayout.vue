<script setup>
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <div class="flex min-h-screen flex-col items-center bg-gray-50 px-4 pt-12 sm:justify-center sm:pt-0">
        <Link href="/" class="flex items-center gap-2.5">
            <img
                v-if="$page.props.system_settings?.app_logo_url"
                :src="$page.props.system_settings.app_logo_url"
                :alt="$page.props.system_settings?.app_name || 'Logo'"
                class="h-8 w-8 rounded object-contain"
            />
            <span
                v-else
                class="flex h-8 w-8 items-center justify-center rounded-md bg-brand-700 text-sm font-semibold text-white"
            >
                {{ ($page.props.system_settings?.app_name || 'BluHRM').charAt(0) }}
            </span>
            <span class="text-base font-semibold text-gray-900">
                {{ $page.props.system_settings?.app_name || 'BluHRM' }}
            </span>
        </Link>

        <div class="card mt-6 w-full p-6 sm:max-w-md">
            <slot />
        </div>
    </div>
</template>

<script setup>
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <div
        class="flex min-h-screen flex-col items-center bg-gray-100 pt-6 sm:justify-center sm:pt-0"
    >
        <div>
            <Link href="/">
                <img
                    v-if="$page.props.system_settings?.app_logo_url"
                    :src="$page.props.system_settings.app_logo_url"
                    :alt="$page.props.system_settings?.app_name || 'Logo'"
                    class="h-14 max-w-[220px] object-contain"
                />
                <ApplicationLogo v-else class="h-20 w-20 fill-current text-gray-500" />
            </Link>
        </div>

        <div
            class="mt-6 w-full overflow-hidden bg-white px-6 py-4 shadow-md sm:max-w-md sm:rounded-lg"
        >
            <slot />
        </div>
    </div>
</template>

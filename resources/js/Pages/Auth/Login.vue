<script setup>
import { ref, computed } from 'vue';
import Checkbox from '@/Components/Checkbox.vue';
import InputError from '@/Components/InputError.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps({
    canResetPassword: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const showPassword = ref(false);
const currentYear = computed(() => new Date().getFullYear());

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <Head :title="`Log in - ${$page.props.system_settings?.app_name || 'BluHRM'}`" />

    <div class="flex min-h-screen bg-white">
        <!-- Form -->
        <div class="flex w-full flex-col px-6 py-8 sm:px-10 lg:w-1/2">
            <Link href="/" class="inline-flex items-center gap-2.5 self-start">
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

            <div class="mx-auto my-auto w-full max-w-sm py-12">
                <h1 class="text-xl font-semibold tracking-tight text-gray-900">Sign in</h1>
                <p class="mt-1 text-sm text-gray-500">Use your work email and password.</p>

                <div v-if="status" class="notice mt-6 border-emerald-200 bg-emerald-50 text-emerald-800">
                    {{ status }}
                </div>

                <form @submit.prevent="submit" class="mt-6 space-y-4">
                    <div>
                        <label for="email" class="label">Email</label>
                        <input
                            id="email"
                            type="email"
                            v-model="form.email"
                            required
                            autofocus
                            autocomplete="username"
                            placeholder="name@company.com"
                            class="input"
                            :class="{ 'border-red-400 focus:border-red-500 focus:ring-red-500': form.errors.email }"
                        />
                        <InputError :message="form.errors.email" />
                    </div>

                    <div>
                        <div class="mb-1.5 flex items-center justify-between">
                            <label for="password" class="label mb-0">Password</label>
                            <Link
                                v-if="canResetPassword"
                                :href="route('password.request')"
                                class="text-[13px] font-medium text-brand-700 hover:text-brand-800"
                            >
                                Forgot password?
                            </Link>
                        </div>
                        <div class="relative">
                            <input
                                id="password"
                                :type="showPassword ? 'text' : 'password'"
                                v-model="form.password"
                                required
                                autocomplete="current-password"
                                class="input pr-10"
                                :class="{ 'border-red-400 focus:border-red-500 focus:ring-red-500': form.errors.password }"
                            />
                            <button
                                type="button"
                                @click="showPassword = !showPassword"
                                class="absolute inset-y-0 right-0 flex items-center px-3 text-gray-400 hover:text-gray-600 focus:outline-none"
                                :aria-label="showPassword ? 'Hide password' : 'Show password'"
                            >
                                <svg v-if="!showPassword" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                                <svg v-else class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                                </svg>
                            </button>
                        </div>
                        <InputError :message="form.errors.password" />
                    </div>

                    <label class="flex cursor-pointer select-none items-center gap-2">
                        <Checkbox name="remember" v-model:checked="form.remember" />
                        <span class="text-sm text-gray-600">Keep me signed in</span>
                    </label>

                    <button type="submit" :disabled="form.processing" class="btn btn-primary w-full">
                        <svg v-if="form.processing" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z" />
                        </svg>
                        {{ form.processing ? 'Signing in...' : 'Sign in' }}
                    </button>
                </form>

                <div class="mt-6 text-center">
                    <Link href="/" class="text-sm text-gray-500 hover:text-gray-800">Back to home</Link>
                </div>
            </div>

            <p class="text-xs text-gray-400">
                &copy; {{ currentYear }} {{ $page.props.system_settings?.app_name || 'BluHRM' }}
            </p>
        </div>

        <!-- Brand panel (desktop) -->
        <div class="hidden flex-col justify-end bg-brand-700 p-12 lg:flex lg:w-1/2">
            <p class="max-w-sm text-lg font-medium leading-snug text-white/90">
                People, attendance and payroll in one place.
            </p>
        </div>
    </div>
</template>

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

    <div class="min-h-screen flex bg-slate-50 font-sans selection:bg-blue-600 selection:text-white">
        <!-- Left Branding Panel (Desktop) -->
        <div class="hidden lg:flex lg:w-1/2 relative overflow-hidden bg-slate-900 text-white flex-col justify-between p-12 xl:p-16">
            <!-- HRM Background Image -->
            <img
                src="/images/login-hrm-bg.jpg"
                alt="BluHRM Workspace"
                class="pointer-events-none absolute inset-0 h-full w-full object-cover object-center scale-105"
            />
            <!-- Deep Slate-Blue Gradient Overlay for Contrast & Readability -->
            <div class="pointer-events-none absolute inset-0 bg-gradient-to-br from-slate-950/85 via-blue-950/70 to-indigo-950/80"></div>
            <!-- Ambient Decorative Glows -->
            <div class="pointer-events-none absolute -top-24 -left-24 h-96 w-96 rounded-full bg-blue-500/20 blur-3xl"></div>
            <div class="pointer-events-none absolute bottom-0 right-0 h-[28rem] w-[28rem] rounded-full bg-indigo-500/20 blur-3xl"></div>

            <!-- Top Brand Logo -->
            <div class="relative z-10">
                <Link href="/" class="inline-flex items-center gap-3 group">
                    <template v-if="$page.props.system_settings?.app_logo_url">
                        <img
                            :src="$page.props.system_settings.app_logo_url"
                            :alt="$page.props.system_settings?.app_name || 'Logo'"
                            class="h-12 w-auto max-w-[120px] rounded-xl object-contain"
                        />
                        <span class="font-black text-2xl tracking-tight text-white">
                            {{ $page.props.system_settings?.app_name || 'BluHRM' }}
                        </span>
                    </template>
                    <template v-else>
                        <div class="w-11 h-11 bg-blue-600 group-hover:bg-blue-500 transition rounded-xl flex items-center justify-center shadow-lg shadow-blue-500/30">
                            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                            </svg>
                        </div>
                        <span class="font-black text-2xl tracking-tight text-white">
                            {{ $page.props.system_settings?.app_name && $page.props.system_settings.app_name !== 'BluHRM' ? $page.props.system_settings.app_name : '' }}<template v-if="!$page.props.system_settings?.app_name || $page.props.system_settings.app_name === 'BluHRM'">Blu<span class="text-blue-400">HRM</span></template>
                        </span>
                    </template>
                </Link>
            </div>

            <!-- Center Content & Highlights -->
            <div class="relative z-10 max-w-lg my-auto py-10">
                <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/10 border border-white/15 text-blue-200 text-xs font-semibold tracking-wide uppercase mb-6 backdrop-blur-sm">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    Smart Workforce Platform
                </div>

                <h1 class="text-4xl xl:text-5xl font-extrabold tracking-tight leading-tight mb-5">
                    Manage your team with
                    <span class="text-transparent bg-clip-text bg-gradient-to-r from-blue-400 to-indigo-300">
                        clarity & speed.
                    </span>
                </h1>

                <p class="text-slate-300 text-base leading-relaxed mb-10">
                    Access attendance tracking, payroll processing, leave approvals, and candidate pipelines from one unified HR workspace.
                </p>

                <!-- Feature Cards -->
                <div class="space-y-4">
                    <div class="flex items-start gap-4 p-4 rounded-2xl bg-slate-950/40 border border-white/15 backdrop-blur-md">
                        <div class="w-10 h-10 rounded-xl bg-blue-500/20 text-blue-300 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-white">Automated Attendance & Biometric Sync</h3>
                            <p class="text-xs text-slate-400 mt-0.5">Real-time shift monitoring, Tipsoi device sync, and late approvals.</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-4 p-4 rounded-2xl bg-slate-950/40 border border-white/15 backdrop-blur-md">
                        <div class="w-10 h-10 rounded-xl bg-indigo-500/20 text-indigo-300 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-white">Role-Based Multi-Tenant Security</h3>
                            <p class="text-xs text-slate-400 mt-0.5">Isolated company workspaces with Super Admin, HR, and Employee portals.</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="relative z-10 flex items-center justify-between text-xs text-slate-400 border-t border-white/10 pt-6">
                <span>&copy; {{ currentYear }} {{ $page.props.system_settings?.app_name || 'BluHRM' }} System. All rights reserved.</span>
                <span class="text-slate-500">v2.0</span>
            </div>
        </div>

        <!-- Right Login Form Panel -->
        <div class="w-full lg:w-1/2 flex flex-col justify-center items-center px-6 py-12 sm:px-12">
            <div class="w-full max-w-md">
                <!-- Mobile Brand Logo -->
                <div class="flex justify-center mb-8 lg:hidden">
                    <Link href="/" class="inline-flex items-center gap-3">
                        <template v-if="$page.props.system_settings?.app_logo_url">
                            <img
                                :src="$page.props.system_settings.app_logo_url"
                                :alt="$page.props.system_settings?.app_name || 'Logo'"
                                class="h-11 w-auto max-w-[120px] rounded-xl object-contain"
                            />
                            <span class="font-black text-2xl tracking-tight text-slate-900">
                                {{ $page.props.system_settings?.app_name || 'BluHRM' }}
                            </span>
                        </template>
                        <template v-else>
                            <div class="w-10 h-10 bg-blue-600 rounded-xl flex items-center justify-center shadow-lg shadow-blue-500/30">
                                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                </svg>
                            </div>
                            <span class="font-black text-2xl tracking-tight text-slate-900">
                                {{ $page.props.system_settings?.app_name && $page.props.system_settings.app_name !== 'BluHRM' ? $page.props.system_settings.app_name : '' }}<template v-if="!$page.props.system_settings?.app_name || $page.props.system_settings.app_name === 'BluHRM'">Blu<span class="text-blue-600">HRM</span></template>
                            </span>
                        </template>
                    </Link>
                </div>

                <!-- Card Container -->
                <div class="bg-white rounded-2xl shadow-xl shadow-slate-200/70 border border-slate-100 p-8 sm:p-10">
                    <!-- Header -->
                    <div class="mb-8">
                        <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                            Welcome back
                        </h2>
                        <p class="mt-2 text-sm text-slate-500">
                            Sign in with your work credentials to continue.
                        </p>
                    </div>

                    <!-- Status Message -->
                    <div
                        v-if="status"
                        class="mb-6 flex items-center gap-2.5 rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm font-medium text-emerald-700"
                    >
                        <svg class="w-5 h-5 text-emerald-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>{{ status }}</span>
                    </div>

                    <!-- Login Form -->
                    <form @submit.prevent="submit" class="space-y-5">
                        <!-- Email -->
                        <div>
                            <label for="email" class="block text-sm font-semibold text-slate-700 mb-1.5">
                                Email Address
                            </label>
                            <div class="relative">
                                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                    </svg>
                                </div>
                                <input
                                    id="email"
                                    type="email"
                                    v-model="form.email"
                                    required
                                    autofocus
                                    autocomplete="username"
                                    placeholder="name@company.com"
                                    class="block w-full rounded-xl border border-slate-200 bg-slate-50/50 pl-11 pr-4 py-3 text-sm text-slate-900 placeholder-slate-400 transition focus:bg-white focus:border-blue-600 focus:ring-4 focus:ring-blue-500/15 focus:outline-none"
                                    :class="{ 'border-red-400 focus:border-red-500 focus:ring-red-500/15': form.errors.email }"
                                />
                            </div>
                            <InputError class="mt-1.5" :message="form.errors.email" />
                        </div>

                        <!-- Password -->
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="password" class="block text-sm font-semibold text-slate-700">
                                    Password
                                </label>
                                <Link
                                    v-if="canResetPassword"
                                    :href="route('password.request')"
                                    class="text-xs font-semibold text-blue-600 hover:text-blue-700 transition"
                                >
                                    Forgot password?
                                </Link>
                            </div>
                            <div class="relative">
                                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                    </svg>
                                </div>
                                <input
                                    id="password"
                                    :type="showPassword ? 'text' : 'password'"
                                    v-model="form.password"
                                    required
                                    autocomplete="current-password"
                                    placeholder="••••••••"
                                    class="block w-full rounded-xl border border-slate-200 bg-slate-50/50 pl-11 pr-11 py-3 text-sm text-slate-900 placeholder-slate-400 transition focus:bg-white focus:border-blue-600 focus:ring-4 focus:ring-blue-500/15 focus:outline-none"
                                    :class="{ 'border-red-400 focus:border-red-500 focus:ring-red-500/15': form.errors.password }"
                                />
                                <button
                                    type="button"
                                    @click="showPassword = !showPassword"
                                    class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 hover:text-slate-600 transition focus:outline-none"
                                    :aria-label="showPassword ? 'Hide password' : 'Show password'"
                                >
                                    <svg v-if="!showPassword" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                    <svg v-else class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                                    </svg>
                                </button>
                            </div>
                            <InputError class="mt-1.5" :message="form.errors.password" />
                        </div>

                        <!-- Remember Me -->
                        <div class="flex items-center pt-1">
                            <label class="inline-flex items-center cursor-pointer select-none">
                                <Checkbox name="remember" v-model:checked="form.remember" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500" />
                                <span class="ms-2.5 text-sm text-slate-600">Keep me signed in</span>
                            </label>
                        </div>

                        <!-- Submit Button -->
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="w-full flex items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 active:scale-[0.99] px-5 py-3.5 text-sm font-bold text-white shadow-lg shadow-blue-500/25 transition-all disabled:opacity-60 disabled:cursor-not-allowed"
                        >
                            <svg
                                v-if="form.processing"
                                class="w-4 h-4 animate-spin text-white"
                                fill="none"
                                viewBox="0 0 24 24"
                            >
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z" />
                            </svg>
                            <span>{{ form.processing ? 'Signing in...' : 'Sign In' }}</span>
                            <svg
                                v-if="!form.processing"
                                class="w-4 h-4"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                            </svg>
                        </button>
                    </form>
                </div>

                <!-- Back to Home Link -->
                <div class="mt-6 text-center">
                    <Link
                        href="/"
                        class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 hover:text-slate-800 transition"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                        </svg>
                        <span>Back to Home</span>
                    </Link>
                </div>
            </div>
        </div>
    </div>
</template>

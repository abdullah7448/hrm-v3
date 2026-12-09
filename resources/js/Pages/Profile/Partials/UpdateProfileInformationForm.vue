<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';

const props = defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
    phone: {
        type: String,
        default: '',
    },
});

const user = usePage().props.auth.user;

const form = useForm({
    name: user.name,
    email: user.email,
    phone: props.phone || '',
});
</script>

<template>
    <section>
        <header class="pb-4 border-b border-gray-100 flex items-center gap-3">
            <div class="p-2.5 bg-blue-50 text-blue-600 rounded-xl">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
            </div>
            <div>
                <h2 class="text-lg font-extrabold text-gray-900">Profile Information</h2>
                <p class="text-xs text-gray-500 mt-0.5">
                    Update your name, contact phone, and email address.
                </p>
            </div>
        </header>

        <form @submit.prevent="form.patch(route('profile.update'))" class="mt-6 space-y-5">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <InputLabel for="name" value="Full Name" class="text-xs font-bold uppercase tracking-wider text-gray-600" />
                    <input
                        id="name"
                        type="text"
                        class="mt-1.5 block w-full rounded-xl border-gray-200 bg-slate-50/70 focus:bg-white focus:border-blue-500 focus:ring-blue-500 text-sm shadow-sm"
                        v-model="form.name"
                        required
                        autofocus
                        autocomplete="name"
                    />
                    <InputError class="mt-1.5" :message="form.errors.name" />
                </div>

                <div>
                    <InputLabel for="phone" value="Phone Number" class="text-xs font-bold uppercase tracking-wider text-gray-600" />
                    <input
                        id="phone"
                        type="text"
                        class="mt-1.5 block w-full rounded-xl border-gray-200 bg-slate-50/70 focus:bg-white focus:border-blue-500 focus:ring-blue-500 text-sm shadow-sm"
                        v-model="form.phone"
                        placeholder="+880 1XXX XXXXXX"
                        autocomplete="tel"
                    />
                    <InputError class="mt-1.5" :message="form.errors.phone" />
                </div>
            </div>

            <div>
                <InputLabel for="email" value="Email Address" class="text-xs font-bold uppercase tracking-wider text-gray-600" />
                <input
                    id="email"
                    type="email"
                    class="mt-1.5 block w-full rounded-xl border-gray-200 bg-slate-50/70 focus:bg-white focus:border-blue-500 focus:ring-blue-500 text-sm shadow-sm"
                    v-model="form.email"
                    required
                    autocomplete="username"
                />
                <InputError class="mt-1.5" :message="form.errors.email" />
            </div>

            <div v-if="mustVerifyEmail && user.email_verified_at === null" class="p-3.5 bg-amber-50 border border-amber-200 rounded-xl">
                <p class="text-xs text-amber-800">
                    Your email address is unverified.
                    <Link
                        :href="route('verification.send')"
                        method="post"
                        as="button"
                        class="font-bold underline hover:text-amber-950 ml-1"
                    >
                        Click here to re-send the verification email.
                    </Link>
                </p>

                <div
                    v-show="status === 'verification-link-sent'"
                    class="mt-2 text-xs font-bold text-emerald-700"
                >
                    A new verification link has been sent to your email address.
                </div>
            </div>

            <div class="flex items-center gap-4 pt-2">
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="px-6 py-2.5 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white text-sm font-bold rounded-xl shadow-md shadow-blue-500/20 transition disabled:opacity-50"
                >
                    {{ form.processing ? 'Saving...' : 'Save Changes' }}
                </button>

                <Transition
                    enter-active-class="transition ease-in-out"
                    enter-from-class="opacity-0"
                    leave-active-class="transition ease-in-out"
                    leave-to-class="opacity-0"
                >
                    <span
                        v-if="form.recentlySuccessful"
                        class="inline-flex items-center gap-1 text-xs font-bold text-emerald-600 bg-emerald-50 px-3 py-1 rounded-full"
                    >
                        Saved successfully
                    </span>
                </Transition>
            </div>
        </form>
    </section>
</template>

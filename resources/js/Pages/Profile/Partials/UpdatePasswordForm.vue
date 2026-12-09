<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const passwordInput = ref(null);
const currentPasswordInput = ref(null);
const showPasswords = ref(false);

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const updatePassword = () => {
    form.put(route('password.update'), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
        onError: () => {
            if (form.errors.password) {
                form.reset('password', 'password_confirmation');
                passwordInput.value.focus();
            }
            if (form.errors.current_password) {
                form.reset('current_password');
                currentPasswordInput.value.focus();
            }
        },
    });
};
</script>

<template>
    <section>
        <header class="pb-4 border-b border-gray-100 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="p-2.5 bg-indigo-50 text-indigo-600 rounded-xl">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                </div>
                <div>
                    <h2 class="text-lg font-extrabold text-gray-900">Update Password</h2>
                    <p class="text-xs text-gray-500 mt-0.5">
                        Use a strong password to keep your account secure.
                    </p>
                </div>
            </div>
            <button
                type="button"
                @click="showPasswords = !showPasswords"
                class="text-xs font-bold text-indigo-600 hover:text-indigo-800 px-3 py-1.5 rounded-lg bg-indigo-50"
            >
                {{ showPasswords ? 'Hide' : 'Show' }}
            </button>
        </header>

        <form @submit.prevent="updatePassword" class="mt-6 space-y-5">
            <div>
                <InputLabel for="current_password" value="Current Password" class="text-xs font-bold uppercase tracking-wider text-gray-600" />
                <input
                    id="current_password"
                    ref="currentPasswordInput"
                    v-model="form.current_password"
                    :type="showPasswords ? 'text' : 'password'"
                    class="mt-1.5 block w-full rounded-xl border-gray-200 bg-slate-50/70 focus:bg-white focus:border-blue-500 focus:ring-blue-500 text-sm shadow-sm"
                    autocomplete="current-password"
                    placeholder="Enter current password"
                />
                <InputError :message="form.errors.current_password" class="mt-1.5" />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <InputLabel for="password" value="New Password" class="text-xs font-bold uppercase tracking-wider text-gray-600" />
                    <input
                        id="password"
                        ref="passwordInput"
                        v-model="form.password"
                        :type="showPasswords ? 'text' : 'password'"
                        class="mt-1.5 block w-full rounded-xl border-gray-200 bg-slate-50/70 focus:bg-white focus:border-blue-500 focus:ring-blue-500 text-sm shadow-sm"
                        autocomplete="new-password"
                        placeholder="Enter new password"
                    />
                    <InputError :message="form.errors.password" class="mt-1.5" />
                </div>

                <div>
                    <InputLabel for="password_confirmation" value="Confirm Password" class="text-xs font-bold uppercase tracking-wider text-gray-600" />
                    <input
                        id="password_confirmation"
                        v-model="form.password_confirmation"
                        :type="showPasswords ? 'text' : 'password'"
                        class="mt-1.5 block w-full rounded-xl border-gray-200 bg-slate-50/70 focus:bg-white focus:border-blue-500 focus:ring-blue-500 text-sm shadow-sm"
                        autocomplete="new-password"
                        placeholder="Repeat new password"
                    />
                    <InputError :message="form.errors.password_confirmation" class="mt-1.5" />
                </div>
            </div>

            <div class="flex items-center gap-4 pt-2">
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="px-6 py-2.5 bg-slate-900 hover:bg-slate-800 text-white text-sm font-bold rounded-xl shadow-md transition disabled:opacity-50"
                >
                    {{ form.processing ? 'Updating...' : 'Update Password' }}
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
                        Password updated
                    </span>
                </Transition>
            </div>
        </form>
    </section>
</template>

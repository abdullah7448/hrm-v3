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
        <header class="card-header">
            <div>
                <h2 class="section-title">Update password</h2>
                <p class="mt-0.5 text-[13px] text-gray-500">
                    Use a strong password to keep your account secure.
                </p>
            </div>
            <button
                type="button"
                @click="showPasswords = !showPasswords"
                class="btn btn-ghost btn-sm"
            >
                {{ showPasswords ? 'Hide' : 'Show' }}
            </button>
        </header>

        <form @submit.prevent="updatePassword">
            <div class="card-body space-y-4">
                <div>
                    <InputLabel for="current_password" value="Current password" />
                    <input
                        id="current_password"
                        ref="currentPasswordInput"
                        v-model="form.current_password"
                        :type="showPasswords ? 'text' : 'password'"
                        class="input"
                        autocomplete="current-password"
                        placeholder="Enter current password"
                    />
                    <InputError :message="form.errors.current_password" />
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <InputLabel for="password" value="New password" />
                        <input
                            id="password"
                            ref="passwordInput"
                            v-model="form.password"
                            :type="showPasswords ? 'text' : 'password'"
                            class="input"
                            autocomplete="new-password"
                            placeholder="Enter new password"
                        />
                        <InputError :message="form.errors.password" />
                    </div>

                    <div>
                        <InputLabel for="password_confirmation" value="Confirm password" />
                        <input
                            id="password_confirmation"
                            v-model="form.password_confirmation"
                            :type="showPasswords ? 'text' : 'password'"
                            class="input"
                            autocomplete="new-password"
                            placeholder="Repeat new password"
                        />
                        <InputError :message="form.errors.password_confirmation" />
                    </div>
                </div>
            </div>

            <div class="card-footer">
                <Transition
                    enter-active-class="transition ease-in-out"
                    enter-from-class="opacity-0"
                    leave-active-class="transition ease-in-out"
                    leave-to-class="opacity-0"
                >
                    <span v-if="form.recentlySuccessful" class="text-[13px] text-emerald-700">
                        Password updated
                    </span>
                </Transition>

                <button type="submit" :disabled="form.processing" class="btn btn-primary">
                    {{ form.processing ? 'Updating...' : 'Update password' }}
                </button>
            </div>
        </form>
    </section>
</template>

<script setup>
import DangerButton from '@/Components/DangerButton.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import Modal from '@/Components/Modal.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { useForm } from '@inertiajs/vue3';
import { nextTick, ref } from 'vue';

const confirmingUserDeletion = ref(false);
const passwordInput = ref(null);

const form = useForm({
    password: '',
});

const confirmUserDeletion = () => {
    confirmingUserDeletion.value = true;
    nextTick(() => passwordInput.value.focus());
};

const deleteUser = () => {
    form.delete(route('profile.destroy'), {
        preserveScroll: true,
        onSuccess: () => closeModal(),
        onError: () => passwordInput.value.focus(),
        onFinish: () => form.reset(),
    });
};

const closeModal = () => {
    confirmingUserDeletion.value = false;
    form.clearErrors();
    form.reset();
};
</script>

<template>
    <section class="flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between">
        <header>
            <h2 class="section-title text-red-700">Delete account</h2>
            <p class="mt-0.5 text-[13px] text-gray-500">
                Permanently delete your account and all associated data. This action cannot be undone.
            </p>
        </header>

        <button
            type="button"
            @click="confirmUserDeletion"
            class="btn btn-danger shrink-0 self-start sm:self-center"
        >
            Delete account
        </button>

        <Modal :show="confirmingUserDeletion" @close="closeModal" max-width="lg">
            <div class="p-5">
                <h2 class="text-base font-semibold text-gray-900">
                    Are you sure you want to delete your account?
                </h2>

                <p class="mt-1.5 text-sm text-gray-600">
                    Once your account is deleted, all of its resources and data will be permanently deleted. Please enter your password to confirm.
                </p>

                <div class="mt-4">
                    <InputLabel for="password" value="Password" class="sr-only" />
                    <input
                        id="password"
                        ref="passwordInput"
                        v-model="form.password"
                        type="password"
                        class="input"
                        placeholder="Enter your password to confirm"
                        @keyup.enter="deleteUser"
                    />
                    <InputError :message="form.errors.password" />
                </div>
            </div>

            <div class="flex justify-end gap-2 border-t border-gray-200 bg-gray-50/60 px-5 py-3">
                <SecondaryButton @click="closeModal">Cancel</SecondaryButton>
                <DangerButton
                    :disabled="form.processing"
                    @click="deleteUser"
                >
                    Delete account
                </DangerButton>
            </div>
        </Modal>
    </section>
</template>

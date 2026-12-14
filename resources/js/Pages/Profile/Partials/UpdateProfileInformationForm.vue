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
        <header class="card-header">
            <div>
                <h2 class="section-title">Profile information</h2>
                <p class="mt-0.5 text-[13px] text-gray-500">
                    Update your name, contact phone, and email address.
                </p>
            </div>
        </header>

        <form @submit.prevent="form.patch(route('profile.update'))">
            <div class="card-body space-y-4">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <InputLabel for="name" value="Full name" />
                        <input
                            id="name"
                            type="text"
                            class="input"
                            v-model="form.name"
                            required
                            autofocus
                            autocomplete="name"
                        />
                        <InputError :message="form.errors.name" />
                    </div>

                    <div>
                        <InputLabel for="phone" value="Phone number" />
                        <input
                            id="phone"
                            type="text"
                            class="input"
                            v-model="form.phone"
                            placeholder="+880 1XXX XXXXXX"
                            autocomplete="tel"
                        />
                        <InputError :message="form.errors.phone" />
                    </div>
                </div>

                <div>
                    <InputLabel for="email" value="Email address" />
                    <input
                        id="email"
                        type="email"
                        class="input"
                        v-model="form.email"
                        required
                        autocomplete="username"
                    />
                    <InputError :message="form.errors.email" />
                </div>

                <div v-if="mustVerifyEmail && user.email_verified_at === null" class="notice notice-warn">
                    <p>
                        Your email address is unverified.
                        <Link
                            :href="route('verification.send')"
                            method="post"
                            as="button"
                            class="ml-1 font-medium underline underline-offset-2 hover:text-amber-950"
                        >
                            Re-send the verification email.
                        </Link>
                    </p>

                    <div
                        v-show="status === 'verification-link-sent'"
                        class="mt-1.5 text-emerald-700"
                    >
                        A new verification link has been sent to your email address.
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
                        Saved
                    </span>
                </Transition>

                <button type="submit" :disabled="form.processing" class="btn btn-primary">
                    {{ form.processing ? 'Saving...' : 'Save changes' }}
                </button>
            </div>
        </form>
    </section>
</template>

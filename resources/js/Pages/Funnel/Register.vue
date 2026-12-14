<template>
    <div class="min-h-screen bg-gray-50 px-4 py-10 sm:py-14">
        <div class="mx-auto w-full max-w-2xl">
            <!-- Company + step -->
            <div class="mb-3 flex items-center justify-between gap-3">
                <span class="truncate text-[15px] font-semibold text-gray-900">{{ company.name }}</span>
                <span class="shrink-0 text-[13px] text-gray-500">Step 1 of 5</span>
            </div>
            <div class="mb-6 grid grid-cols-5 gap-1.5" aria-hidden="true">
                <span v-for="n in 5" :key="n" class="h-1 rounded-full" :class="n <= 1 ? 'bg-brand-700' : 'bg-gray-200'"></span>
            </div>

            <div class="card">
                <div class="px-6 pt-6 sm:px-8 sm:pt-8">
                    <h1 class="text-xl font-semibold text-gray-900 tracking-tight">Join the {{ company.name }} team</h1>
                    <p class="mt-1 text-sm text-gray-500">Take the first step towards your career at {{ company.name }}.</p>
                    <p v-if="referralLink" class="mt-3">
                        <span class="badge badge-gray">
                            Referred by {{ referralLink.person_name }}
                            <span v-if="referralLink.role_label" class="text-gray-500">({{ referralLink.role_label }})</span>
                        </span>
                    </p>
                </div>

                <form class="space-y-5 px-6 py-6 sm:px-8 sm:py-8" @submit.prevent="submitForm">
                    <div>
                        <label for="name" class="label">Full name</label>
                        <input id="name" v-model="form.name" type="text" required class="input" />
                        <div v-if="form.errors.name" class="field-error">{{ form.errors.name }}</div>
                    </div>

                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <div>
                            <label for="phone" class="label">Phone number</label>
                            <input id="phone" v-model="form.phone" type="tel" required class="input" />
                            <div v-if="form.errors.phone" class="field-error">{{ form.errors.phone }}</div>
                        </div>

                        <div>
                            <label for="email" class="label">Email address</label>
                            <input id="email" v-model="form.email" type="email" required class="input" />
                            <div v-if="form.errors.email" class="field-error">{{ form.errors.email }}</div>
                        </div>
                    </div>

                    <div>
                        <label for="position" class="label">Position applied for</label>
                        <select id="position" v-model="form.position" required class="select">
                            <option value="" disabled>Select your role…</option>
                            <option v-for="dept in departments" :key="dept" :value="dept">
                                {{ dept }}
                            </option>
                        </select>
                        <div v-if="form.errors.position" class="field-error">{{ form.errors.position }}</div>
                    </div>

                    <div class="flex justify-end pt-1">
                        <button type="submit" :disabled="form.processing" class="btn btn-primary w-full sm:w-auto">
                            <span v-if="form.processing">Processing…</span>
                            <span v-else>Continue to assessment</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>

<script setup>
import { useForm } from '@inertiajs/vue3';

// Props received from CandidateFunnelController
const props = defineProps({
    company: Object,
    departments: Array,
    referralLink: { type: Object, default: null },
});

// Form state
const form = useForm({
    name: '',
    phone: '',
    email: '',
    position: '',
    ref: props.referralLink?.slug || '',
});

const submitForm = () => {
    // Turn spaces into dashes for the slug (e.g. BuzzBlu Hub -> buzzblu-hub)
    const companySlug = props.company.slug || props.company.name.toLowerCase().replace(/\s+/g, '-');

    const routeParams = { company_name: companySlug };
    if (props.referralLink?.slug) {
        routeParams.ref = props.referralLink.slug;
    }

    // রাউটের নাম candidate.apply.process এবং প্যারামিটার company_name (+ optional ref) দেওয়া হলো
    form.post(route('candidate.apply.process', routeParams), {
        preserveScroll: true,
        onError: (errors) => {
            console.error("Form Validation Failed:", errors);
        }
    });
};
</script>
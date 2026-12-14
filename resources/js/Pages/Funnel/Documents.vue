<template>
    <div class="min-h-screen bg-gray-50 px-4 py-10 sm:py-14">
        <div class="mx-auto w-full max-w-2xl">
            <!-- Company + step -->
            <div class="mb-3 flex items-center justify-between gap-3">
                <span class="truncate text-[15px] font-semibold text-gray-900">{{ $page.props.funnel_company_name || $page.props.system_settings?.app_name }}</span>
                <span class="shrink-0 text-[13px] text-gray-500">Step 4 of 5</span>
            </div>
            <div class="mb-6 grid grid-cols-5 gap-1.5" aria-hidden="true">
                <span v-for="n in 5" :key="n" class="h-1 rounded-full" :class="n <= 4 ? 'bg-brand-700' : 'bg-gray-200'"></span>
            </div>

            <div class="card">
                <div class="px-6 pt-6 sm:px-8 sm:pt-8">
                    <h1 class="text-xl font-semibold text-gray-900 tracking-tight">Upload documents</h1>
                    <p class="mt-1 text-sm text-gray-500">Please upload your resume, NID and certificate (PDF, JPG or PNG).</p>
                </div>

                <form @submit.prevent="submitForm" class="space-y-5 px-6 py-6 sm:px-8 sm:py-8">
                    <div>
                        <label class="label">Resume / CV <span class="text-red-600">*</span></label>
                        <input
                            type="file"
                            @input="form.resume = $event.target.files[0]"
                            accept=".pdf,.doc,.docx"
                            class="block w-full rounded-md border border-gray-300 bg-white text-sm text-gray-600 shadow-xs file:mr-3 file:h-9 file:border-0 file:border-r file:border-gray-200 file:bg-gray-50 file:px-3 file:text-sm file:font-medium file:text-gray-700 hover:file:bg-gray-100"
                        />
                        <div v-if="form.errors.resume" class="field-error">{{ form.errors.resume }}</div>
                    </div>

                    <div>
                        <label class="label">National ID (NID) / Passport <span class="text-red-600">*</span></label>
                        <input
                            type="file"
                            @input="form.nid = $event.target.files[0]"
                            accept=".pdf,.jpg,.jpeg,.png"
                            class="block w-full rounded-md border border-gray-300 bg-white text-sm text-gray-600 shadow-xs file:mr-3 file:h-9 file:border-0 file:border-r file:border-gray-200 file:bg-gray-50 file:px-3 file:text-sm file:font-medium file:text-gray-700 hover:file:bg-gray-100"
                        />
                        <div v-if="form.errors.nid" class="field-error">{{ form.errors.nid }}</div>
                    </div>

                    <div>
                        <label class="label">Latest educational certificate</label>
                        <input
                            type="file"
                            @input="form.certificate = $event.target.files[0]"
                            accept=".pdf,.jpg,.jpeg,.png"
                            class="block w-full rounded-md border border-gray-300 bg-white text-sm text-gray-600 shadow-xs file:mr-3 file:h-9 file:border-0 file:border-r file:border-gray-200 file:bg-gray-50 file:px-3 file:text-sm file:font-medium file:text-gray-700 hover:file:bg-gray-100"
                        />
                        <div v-if="form.errors.certificate" class="field-error">{{ form.errors.certificate }}</div>
                    </div>

                    <div class="flex justify-end pt-3">
                        <button type="submit" :disabled="form.processing" class="btn btn-primary w-full sm:w-auto">
                            <template v-if="form.processing">
                                <svg class="h-4 w-4 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                Uploading…
                            </template>
                            <span v-else>Submit and continue</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>

<script setup>
import { useForm } from '@inertiajs/vue3';

const form = useForm({
    resume: null,
    nid: null,
    certificate: null,
});

const submitForm = () => {
    form.post(route('candidate.process_documents'), {
        preserveScroll: true,
        forceFormData: true, // Inertia তে ফাইল আপলোডের জন্য এটি বাধ্যতামূলক!
        onSuccess: () => {
            console.log('Documents uploaded successfully!');
        },
        onError: (errors) => {
            console.error('Upload Error:', errors);
        }
    });
};
</script>
<template>
    <div class="min-h-screen bg-gray-50 px-4 py-10 sm:py-14">
        <div class="mx-auto w-full max-w-2xl">
            <!-- Company + step -->
            <div class="mb-3 flex items-center justify-between gap-3">
                <span class="truncate text-[15px] font-semibold text-gray-900">{{ $page.props.funnel_company_name || $page.props.system_settings?.app_name }}</span>
                <span class="shrink-0 text-[13px] text-gray-500">Complete</span>
            </div>
            <div class="mb-6 grid grid-cols-5 gap-1.5" aria-hidden="true">
                <span v-for="n in 5" :key="n" class="h-1 rounded-full bg-brand-700"></span>
            </div>

            <div class="card px-6 py-8 sm:px-8">
                <div class="flex items-start gap-3">
                    <svg v-if="candidate.status === 'Rejected'" class="mt-0.5 h-5 w-5 shrink-0 text-gray-400" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                    <svg v-else class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path>
                    </svg>
                    <h1 class="text-xl font-semibold text-gray-900 tracking-tight">
                        {{ candidate.status === 'Rejected' ? 'Application reviewed' : 'Application submitted' }}
                    </h1>
                </div>

                <dl class="mt-6 divide-y divide-gray-200 rounded-md border border-gray-200 text-sm">
                    <div class="flex justify-between gap-4 px-4 py-2.5">
                        <dt class="text-gray-500">Name</dt>
                        <dd class="font-medium text-gray-900 text-right">{{ candidate.name }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 px-4 py-2.5">
                        <dt class="text-gray-500">Position</dt>
                        <dd class="font-medium text-gray-900 text-right">{{ candidate.position }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 px-4 py-2.5">
                        <dt class="text-gray-500">Current status</dt>
                        <dd>
                            <span
                                class="badge"
                                :class="{
                                    'badge-green': candidate.status === 'Approved',
                                    'badge-sky': candidate.status === 'Call for Interview',
                                    'badge-gray': candidate.status === 'Hold',
                                    'badge-yellow': candidate.status === 'Applied' || candidate.status === 'Pending' || !candidate.status,
                                    'badge-red': candidate.status === 'Rejected'
                                }"
                            >
                                <span v-if="candidate.status === 'Rejected'">Not selected (try later)</span>
                                <span v-else>{{ candidate.status || 'Applied' }}</span>
                            </span>
                        </dd>
                    </div>
                </dl>

                <div class="mt-6 text-sm leading-relaxed text-gray-600">
                    <p v-if="candidate.status === 'Rejected'">
                        Thank you for your interest in joining our team. Although your profile is impressive, we have decided to move forward with other candidates at this time. We wish you the best in your career.
                    </p>
                    <template v-else>
                        <p>Thank you for applying. We have securely received your application and assessment results.</p>
                        <p class="mt-3 font-medium text-gray-900">Our HR team is currently reviewing your profile and will contact you shortly.</p>
                    </template>
                </div>

                <p class="hint mt-6">You can bookmark this page to check your status later.</p>
            </div>
        </div>
    </div>
</template>

<script setup>
defineProps({
    candidate: {
        type: Object,
        required: true
    }
});
</script>
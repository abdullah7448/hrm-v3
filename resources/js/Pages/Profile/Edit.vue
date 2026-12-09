<script setup>
import { computed } from 'vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';

// Employees can never delete their own account; only admins see the Danger Zone.
const canDeleteAccount = computed(() => Boolean(usePage().props.auth?.user?.is_admin));

const props = defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
    profileDetails: {
        type: Object,
        default: () => ({}),
    },
});

const uploadedDocsCount = computed(() =>
    (props.profileDetails?.documents || []).filter((d) => Boolean(d.url)).length
);

const formatDate = (dateStr) => {
    if (!dateStr) return 'N/A';
    return new Date(dateStr + 'T00:00:00').toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
};
</script>

<template>
    <Head title="My Profile" />

    <AdminLayout>
        <template #header>
            My Profile
        </template>

        <div class="space-y-6">

            <!-- Hero Profile Header Card -->
            <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-blue-900 p-6 sm:p-8 text-white shadow-xl border border-indigo-800/40">
                <div class="pointer-events-none absolute -top-20 -right-16 w-72 h-72 rounded-full bg-blue-500/20 blur-3xl"></div>
                <div class="pointer-events-none absolute -bottom-24 -left-16 w-72 h-72 rounded-full bg-indigo-500/20 blur-3xl"></div>

                <div class="relative z-10 flex flex-col sm:flex-row items-center justify-between gap-6">
                    <div class="flex flex-col sm:flex-row items-center gap-5 text-center sm:text-left">
                        <!-- Avatar -->
                        <div class="relative shrink-0">
                            <div class="w-24 h-24 sm:w-28 sm:h-28 rounded-2xl bg-gradient-to-tr from-blue-500 to-indigo-400 p-1 shadow-2xl">
                                <div class="w-full h-full rounded-[13px] overflow-hidden bg-slate-800 flex items-center justify-center">
                                    <img
                                        v-if="profileDetails?.photo_url"
                                        :src="profileDetails.photo_url"
                                        :alt="profileDetails.name"
                                        class="w-full h-full object-cover"
                                    />
                                    <span v-else class="text-4xl font-black text-white">
                                        {{ profileDetails?.name?.charAt(0)?.toUpperCase() || $page.props.auth?.user?.name?.charAt(0)?.toUpperCase() || 'U' }}
                                    </span>
                                </div>
                            </div>
                            <span
                                class="absolute -bottom-1.5 -right-1.5 w-6 h-6 rounded-full border-4 border-slate-900"
                                :class="profileDetails?.is_active !== false ? 'bg-emerald-400' : 'bg-rose-400'"
                            ></span>
                        </div>

                        <div>
                            <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2 mb-2">
                                <span v-if="profileDetails?.company_name" class="px-3 py-0.5 rounded-full bg-white/10 border border-white/15 text-blue-100 text-xs font-semibold">
                                    {{ profileDetails.company_name }}
                                </span>
                                <span v-if="profileDetails?.emp_id" class="px-2.5 py-0.5 rounded-full bg-blue-500/25 border border-blue-400/30 text-blue-200 text-xs font-mono font-bold">
                                    {{ profileDetails.emp_id }}
                                </span>
                                <span
                                    v-for="role in (profileDetails?.roles || [])"
                                    :key="role"
                                    class="px-2.5 py-0.5 rounded-full bg-emerald-500/20 border border-emerald-400/30 text-emerald-200 text-xs font-bold"
                                >
                                    {{ role }}
                                </span>
                            </div>

                            <h1 class="text-2xl sm:text-3xl font-black tracking-tight text-white">
                                {{ profileDetails?.name || $page.props.auth?.user?.name }}
                            </h1>
                            <p class="text-sm text-blue-200 mt-1">
                                {{ profileDetails?.email || $page.props.auth?.user?.email }}
                                <span v-if="profileDetails?.designation"> · {{ profileDetails.designation }}</span>
                                <span v-if="profileDetails?.department"> ({{ profileDetails.department }})</span>
                            </p>
                        </div>
                    </div>

                    <Link
                        :href="route('dashboard')"
                        class="px-4 py-2.5 bg-white/10 hover:bg-white/20 border border-white/15 text-white text-xs font-bold rounded-xl transition backdrop-blur-sm shrink-0"
                    >
                        ← Back to Dashboard
                    </Link>
                </div>
            </div>

            <!-- 2-Column Content -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

                <!-- Left Sidebar Summary (4 cols) -->
                <div class="lg:col-span-4 space-y-6">
                    <!-- Employment Details -->
                    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                        <h3 class="font-extrabold text-gray-900 mb-4 pb-3 border-b border-gray-100 flex items-center gap-2">
                            <span class="p-1.5 bg-indigo-50 text-indigo-600 rounded-lg">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"></path></svg>
                            </span>
                            Work & Account Info
                        </h3>
                        <div class="space-y-3 text-sm">
                            <div class="flex justify-between gap-2">
                                <span class="text-gray-400">Employee ID</span>
                                <span class="font-mono font-bold text-gray-800">{{ profileDetails?.emp_id || 'N/A' }}</span>
                            </div>
                            <div class="flex justify-between gap-2">
                                <span class="text-gray-400">Department</span>
                                <span class="font-semibold text-gray-800">{{ profileDetails?.department || 'N/A' }}</span>
                            </div>
                            <div class="flex justify-between gap-2">
                                <span class="text-gray-400">Designation</span>
                                <span class="font-semibold text-gray-800">{{ profileDetails?.designation || 'N/A' }}</span>
                            </div>
                            <div class="flex justify-between gap-2">
                                <span class="text-gray-400">Shift</span>
                                <span class="font-semibold text-indigo-700 capitalize">{{ profileDetails?.shift_type || 'Morning' }}</span>
                            </div>
                            <div class="flex justify-between gap-2">
                                <span class="text-gray-400">Phone</span>
                                <span class="font-medium text-gray-800">{{ profileDetails?.phone || 'Not added' }}</span>
                            </div>
                            <div class="flex justify-between gap-2">
                                <span class="text-gray-400">Joined</span>
                                <span class="font-medium text-gray-800">{{ formatDate(profileDetails?.joining_date) }}</span>
                            </div>
                            <div class="flex justify-between gap-2 pt-2 border-t border-gray-100">
                                <span class="text-gray-400">Status</span>
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold capitalize" :class="profileDetails?.is_active !== false ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700'">
                                    {{ profileDetails?.employment_status || 'active' }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- My Documents -->
                    <div v-if="profileDetails?.documents?.length" class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                        <div class="flex items-center justify-between mb-4 pb-3 border-b border-gray-100">
                            <h3 class="font-extrabold text-gray-900">My Documents</h3>
                            <span class="text-xs font-bold text-indigo-600 bg-indigo-50 px-2.5 py-0.5 rounded-full">
                                {{ uploadedDocsCount }} / {{ profileDetails.documents.length }}
                            </span>
                        </div>
                        <div class="space-y-2">
                            <div
                                v-for="doc in profileDetails.documents"
                                :key="doc.label"
                                class="flex items-center justify-between px-3 py-2 rounded-xl border"
                                :class="doc.url ? 'bg-emerald-50/50 border-emerald-100' : 'bg-gray-50 border-gray-100'"
                            >
                                <span class="text-xs font-semibold flex items-center gap-2" :class="doc.url ? 'text-gray-800' : 'text-gray-400'">
                                    <span class="w-2 h-2 rounded-full" :class="doc.url ? 'bg-emerald-500' : 'bg-gray-300'"></span>
                                    {{ doc.label }}
                                </span>
                                <a v-if="doc.url" :href="doc.url" target="_blank" class="text-xs font-bold text-blue-600 hover:underline">View</a>
                                <span v-else class="text-[11px] text-gray-400">Missing</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Main Forms (8 cols) -->
                <div class="lg:col-span-8 space-y-6">
                    <!-- Profile Info Form -->
                    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 sm:p-8">
                        <UpdateProfileInformationForm
                            :must-verify-email="mustVerifyEmail"
                            :status="status"
                            :phone="profileDetails?.phone || ''"
                        />
                    </div>

                    <!-- Password Update Form -->
                    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 sm:p-8">
                        <UpdatePasswordForm />
                    </div>

                    <!-- Danger Zone -->
                    <div v-if="canDeleteAccount" class="bg-white rounded-2xl shadow-sm border border-rose-200/80 p-6 sm:p-8">
                        <DeleteUserForm />
                    </div>
                </div>

            </div>
        </div>
    </AdminLayout>
</template>

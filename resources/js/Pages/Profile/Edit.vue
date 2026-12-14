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

        <div class="space-y-5">

            <!-- Profile header -->
            <div class="card flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-4">
                    <div class="relative shrink-0">
                        <span class="avatar h-16 w-16 text-xl">
                            <img
                                v-if="profileDetails?.photo_url"
                                :src="profileDetails.photo_url"
                                :alt="profileDetails.name"
                                class="h-full w-full object-cover"
                            />
                            <template v-else>
                                {{ profileDetails?.name?.charAt(0)?.toUpperCase() || $page.props.auth?.user?.name?.charAt(0)?.toUpperCase() || 'U' }}
                            </template>
                        </span>
                        <span
                            class="absolute bottom-0 right-0 h-3.5 w-3.5 rounded-full border-2 border-white"
                            :class="profileDetails?.is_active !== false ? 'bg-emerald-500' : 'bg-red-500'"
                        ></span>
                    </div>

                    <div class="min-w-0">
                        <h1 class="page-title truncate">
                            {{ profileDetails?.name || $page.props.auth?.user?.name }}
                        </h1>
                        <p class="page-subtitle">
                            {{ profileDetails?.email || $page.props.auth?.user?.email }}
                            <span v-if="profileDetails?.designation"> · {{ profileDetails.designation }}</span>
                            <span v-if="profileDetails?.department"> ({{ profileDetails.department }})</span>
                        </p>
                        <div class="mt-2 flex flex-wrap items-center gap-1.5">
                            <span v-if="profileDetails?.company_name" class="badge badge-gray">
                                {{ profileDetails.company_name }}
                            </span>
                            <span v-if="profileDetails?.emp_id" class="badge badge-gray font-mono">
                                {{ profileDetails.emp_id }}
                            </span>
                            <span
                                v-for="role in (profileDetails?.roles || [])"
                                :key="role"
                                class="badge badge-brand"
                            >
                                {{ role }}
                            </span>
                        </div>
                    </div>
                </div>

                <Link :href="route('dashboard')" class="btn btn-secondary self-start sm:self-center">
                    Back to dashboard
                </Link>
            </div>

            <!-- 2-column content -->
            <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-12">

                <!-- Summary -->
                <div class="space-y-5 lg:col-span-4">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="section-title">Work & account info</h3>
                        </div>
                        <dl class="card-body space-y-3 text-sm">
                            <div class="flex justify-between gap-2">
                                <dt class="text-gray-500">Employee ID</dt>
                                <dd class="font-mono font-medium text-gray-900">{{ profileDetails?.emp_id || 'N/A' }}</dd>
                            </div>
                            <div class="flex justify-between gap-2">
                                <dt class="text-gray-500">Department</dt>
                                <dd class="font-medium text-gray-900">{{ profileDetails?.department || 'N/A' }}</dd>
                            </div>
                            <div class="flex justify-between gap-2">
                                <dt class="text-gray-500">Designation</dt>
                                <dd class="font-medium text-gray-900">{{ profileDetails?.designation || 'N/A' }}</dd>
                            </div>
                            <div class="flex justify-between gap-2">
                                <dt class="text-gray-500">Shift</dt>
                                <dd class="font-medium capitalize text-gray-900">{{ profileDetails?.shift_type || 'Morning' }}</dd>
                            </div>
                            <div class="flex justify-between gap-2">
                                <dt class="text-gray-500">Phone</dt>
                                <dd class="font-medium text-gray-900">{{ profileDetails?.phone || 'Not added' }}</dd>
                            </div>
                            <div class="flex justify-between gap-2">
                                <dt class="text-gray-500">Joined</dt>
                                <dd class="font-medium text-gray-900">{{ formatDate(profileDetails?.joining_date) }}</dd>
                            </div>
                            <div class="flex justify-between gap-2 border-t border-gray-100 pt-3">
                                <dt class="text-gray-500">Status</dt>
                                <dd>
                                    <span class="badge capitalize" :class="profileDetails?.is_active !== false ? 'badge-green' : 'badge-red'">
                                        {{ profileDetails?.employment_status || 'active' }}
                                    </span>
                                </dd>
                            </div>
                        </dl>
                    </div>

                    <!-- My documents -->
                    <div v-if="profileDetails?.documents?.length" class="card">
                        <div class="card-header">
                            <h3 class="section-title">My documents</h3>
                            <span class="text-xs text-gray-500 tabular-nums">
                                {{ uploadedDocsCount }} / {{ profileDetails.documents.length }}
                            </span>
                        </div>
                        <ul class="divide-y divide-gray-100">
                            <li
                                v-for="doc in profileDetails.documents"
                                :key="doc.label"
                                class="flex items-center justify-between gap-2 px-5 py-2.5 text-sm"
                            >
                                <span class="flex items-center gap-2" :class="doc.url ? 'text-gray-800' : 'text-gray-400'">
                                    <span class="dot" :class="doc.url ? 'text-emerald-500' : 'text-gray-300'"></span>
                                    {{ doc.label }}
                                </span>
                                <a v-if="doc.url" :href="doc.url" target="_blank" class="text-[13px] font-medium text-brand-700 hover:underline">View</a>
                                <span v-else class="text-xs text-gray-400">Missing</span>
                            </li>
                        </ul>
                    </div>
                </div>

                <!-- Forms -->
                <div class="space-y-5 lg:col-span-8">
                    <div class="card">
                        <UpdateProfileInformationForm
                            :must-verify-email="mustVerifyEmail"
                            :status="status"
                            :phone="profileDetails?.phone || ''"
                        />
                    </div>

                    <div class="card">
                        <UpdatePasswordForm />
                    </div>

                    <div v-if="canDeleteAccount" class="card border-red-200">
                        <DeleteUserForm />
                    </div>
                </div>

            </div>
        </div>
    </AdminLayout>
</template>

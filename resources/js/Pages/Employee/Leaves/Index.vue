<template>
    <AdminLayout>
        <template #header>
            Leave & Holidays
        </template>

        <div class="space-y-5">

            <!-- Page header -->
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="avatar h-10 w-10 text-sm">
                        <img
                            v-if="$page.props.auth?.user?.photo"
                            :src="$page.props.auth.user.photo"
                            :alt="$page.props.auth?.user?.name || 'User'"
                            class="w-full h-full object-cover"
                        />
                        <span v-else>{{ $page.props.auth?.user?.name?.charAt(0)?.toUpperCase() || 'E' }}</span>
                    </div>
                    <div>
                        <h1 class="page-title">Leave requests</h1>
                        <p class="page-subtitle">
                            <span v-if="$page.props.auth?.user?.emp_id" class="tabular-nums">{{ $page.props.auth.user.emp_id }} · </span>Submit leave applications and track their approval status.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Summary -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                <div class="stat">
                    <div class="stat-label">Total applied</div>
                    <div class="stat-value">{{ leaves.length }}</div>
                    <div class="stat-meta">All leave applications</div>
                </div>
                <div class="stat">
                    <div class="stat-label">Approved</div>
                    <div class="stat-value">{{ approvedCount }}</div>
                    <div class="stat-meta">{{ approvedDaysTotal }} total day{{ approvedDaysTotal === 1 ? '' : 's' }}</div>
                </div>
                <div class="stat">
                    <div class="stat-label">Pending</div>
                    <div class="stat-value text-amber-600">{{ pendingCount }}</div>
                    <div class="stat-meta">Awaiting HR review</div>
                </div>
                <div class="stat">
                    <div class="stat-label">Rejected</div>
                    <div class="stat-value">{{ rejectedCount }}</div>
                    <div class="stat-meta">Declined requests</div>
                </div>
            </div>

            <!-- Form + history -->
            <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">

                <!-- Apply for leave -->
                <div class="xl:col-span-5 card">
                    <div class="card-header">
                        <h3 class="section-title">Apply for leave</h3>
                        <span v-if="calculatedDays > 0" class="badge badge-brand tabular-nums">
                            {{ calculatedDays }} day{{ calculatedDays > 1 ? 's' : '' }}
                        </span>
                    </div>

                    <form @submit.prevent="submitLeave">
                        <div class="card-body space-y-4">
                            <div>
                                <label class="label">Leave type</label>
                                <div class="grid grid-cols-2 gap-2">
                                    <button
                                        v-for="type in leaveTypes"
                                        :key="type.value"
                                        type="button"
                                        @click="form.leave_type = type.value"
                                        :class="form.leave_type === type.value
                                            ? 'border-brand-600 ring-1 ring-brand-600 bg-brand-50 text-gray-900'
                                            : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50'"
                                        class="h-9 px-3 rounded-md border text-left text-sm flex items-center gap-2 transition-colors"
                                    >
                                        <span class="w-1.5 h-1.5 rounded-full shrink-0" :class="type.dotClass"></span>
                                        <span class="truncate">{{ type.label }}</span>
                                    </button>
                                </div>
                                <p v-if="form.errors.leave_type" class="field-error">{{ form.errors.leave_type }}</p>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="label">Start date</label>
                                    <input
                                        type="date"
                                        v-model="form.start_date"
                                        required
                                        class="input"
                                    >
                                    <p v-if="form.errors.start_date" class="field-error">{{ form.errors.start_date }}</p>
                                </div>

                                <div>
                                    <label class="label">End date</label>
                                    <input
                                        type="date"
                                        v-model="form.end_date"
                                        :min="form.start_date || undefined"
                                        required
                                        class="input"
                                    >
                                    <p v-if="form.errors.end_date" class="field-error">{{ form.errors.end_date }}</p>
                                </div>
                            </div>

                            <div>
                                <label class="label">Reason</label>
                                <textarea
                                    v-model="form.reason"
                                    rows="4"
                                    required
                                    class="textarea"
                                    placeholder="Briefly explain the reason for your leave request..."
                                ></textarea>
                                <p v-if="form.errors.reason" class="field-error">{{ form.errors.reason }}</p>
                            </div>
                        </div>

                        <div class="card-footer">
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="btn btn-primary"
                            >
                                {{ form.processing ? 'Submitting...' : 'Submit application' }}
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Leave history -->
                <div class="xl:col-span-7 card">
                    <div class="card-header flex-col sm:flex-row items-start sm:items-center">
                        <h3 class="section-title">My leave history</h3>

                        <div class="segmented">
                            <button
                                v-for="tab in statusTabs"
                                :key="tab.value"
                                type="button"
                                @click="activeFilter = tab.value"
                                :class="{ 'is-active': activeFilter === tab.value }"
                            >
                                {{ tab.label }}<span class="ml-1 text-gray-400 tabular-nums">{{ tab.count }}</span>
                            </button>
                        </div>
                    </div>

                    <ul class="divide-y divide-gray-100">
                        <li
                            v-for="leave in filteredLeaves"
                            :key="leave.id"
                            class="px-5 py-4 flex flex-col sm:flex-row sm:items-start justify-between gap-3"
                        >
                            <div class="min-w-0 flex-1 space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-sm font-medium text-gray-900">{{ leave.leave_type }}</span>
                                    <span class="text-xs text-gray-500 tabular-nums">
                                        {{ getDaysBetween(leave.start_date, leave.end_date) }} day{{ getDaysBetween(leave.start_date, leave.end_date) > 1 ? 's' : '' }}
                                    </span>
                                </div>
                                <div class="text-xs text-gray-500 tabular-nums">
                                    {{ formatDate(leave.start_date) }} → {{ formatDate(leave.end_date) }}
                                </div>
                                <p class="text-sm text-gray-600">{{ leave.reason }}</p>
                            </div>

                            <div class="shrink-0">
                                <span v-if="leave.status === 'approved'" class="badge badge-green">Approved</span>
                                <span v-else-if="leave.status === 'rejected'" class="badge badge-red">Rejected</span>
                                <span v-else class="badge badge-yellow">Pending</span>
                            </div>
                        </li>

                        <li v-if="filteredLeaves.length === 0" class="empty">
                            No leave applications found. Submit a request using the form.
                        </li>
                    </ul>
                </div>

            </div>
        </div>
    </AdminLayout>
</template>

<script setup>
import { computed, ref } from 'vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { useForm } from '@inertiajs/vue3';
import { swalSuccess } from '@/utils/swal';

const props = defineProps({
    leaves: {
        type: Array,
        default: () => [],
    },
});

const activeFilter = ref('all');

const leaveTypes = [
    { value: 'Casual Leave', label: 'Casual Leave', dotClass: 'bg-blue-500' },
    { value: 'Sick Leave', label: 'Sick Leave', dotClass: 'bg-rose-500' },
    { value: 'Annual Leave', label: 'Annual Leave', dotClass: 'bg-emerald-500' },
    { value: 'Unpaid Leave', label: 'Unpaid Leave', dotClass: 'bg-amber-500' },
];

const form = useForm({
    leave_type: 'Casual Leave',
    start_date: '',
    end_date: '',
    reason: '',
});

const getDaysBetween = (start, end) => {
    if (!start || !end) return 0;
    const s = new Date(start + 'T00:00:00');
    const e = new Date(end + 'T00:00:00');
    const diff = Math.round((e - s) / (1000 * 60 * 60 * 24)) + 1;
    return diff > 0 ? diff : 0;
};

const calculatedDays = computed(() => getDaysBetween(form.start_date, form.end_date));

const approvedCount = computed(() => props.leaves.filter((l) => l.status === 'approved').length);
const pendingCount = computed(() => props.leaves.filter((l) => l.status === 'pending').length);
const rejectedCount = computed(() => props.leaves.filter((l) => l.status === 'rejected').length);

const approvedDaysTotal = computed(() =>
    props.leaves
        .filter((l) => l.status === 'approved')
        .reduce((acc, l) => acc + getDaysBetween(l.start_date, l.end_date), 0)
);

const statusTabs = computed(() => [
    { label: 'All', value: 'all', count: props.leaves.length },
    { label: 'Pending', value: 'pending', count: pendingCount.value },
    { label: 'Approved', value: 'approved', count: approvedCount.value },
    { label: 'Rejected', value: 'rejected', count: rejectedCount.value },
]);

const filteredLeaves = computed(() => {
    if (activeFilter.value === 'all') return props.leaves;
    return props.leaves.filter((l) => l.status === activeFilter.value);
});

const formatDate = (dateStr) => {
    if (!dateStr) return '';
    return new Date(dateStr + 'T00:00:00').toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
};

const submitLeave = () => {
    form.post(route('leaves.store'), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            swalSuccess('Leave application submitted successfully!');
        },
    });
};
</script>

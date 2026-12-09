<template>
    <AdminLayout>
        <template #header>
            Leave & Holidays
        </template>

        <div class="space-y-6">

            <!-- Hero Banner -->
            <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-blue-900 p-6 sm:p-7 text-white shadow-xl border border-indigo-800/40">
                <div class="pointer-events-none absolute -top-20 -right-16 w-64 h-64 rounded-full bg-blue-500/20 blur-3xl"></div>
                <div class="pointer-events-none absolute -bottom-24 -left-16 w-64 h-64 rounded-full bg-indigo-500/20 blur-3xl"></div>

                <div class="relative z-10 flex flex-col md:flex-row items-center justify-between gap-6">
                    <div class="flex items-center gap-4 text-center sm:text-left">
                        <div class="w-16 h-16 rounded-2xl bg-gradient-to-tr from-blue-500 to-indigo-400 p-0.5 shadow-lg shrink-0">
                            <div class="w-full h-full rounded-[14px] overflow-hidden bg-slate-800 flex items-center justify-center">
                                <img
                                    v-if="$page.props.auth?.user?.photo"
                                    :src="$page.props.auth.user.photo"
                                    :alt="$page.props.auth?.user?.name || 'User'"
                                    class="w-full h-full object-cover"
                                />
                                <span v-else class="text-2xl font-black text-white">
                                    {{ $page.props.auth?.user?.name?.charAt(0)?.toUpperCase() || 'E' }}
                                </span>
                            </div>
                        </div>
                        <div>
                            <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2 mb-1">
                                <span v-if="$page.props.auth?.user?.emp_id" class="px-2.5 py-0.5 rounded-full bg-blue-500/25 border border-blue-400/30 text-blue-200 text-xs font-mono font-bold">
                                    {{ $page.props.auth.user.emp_id }}
                                </span>
                                <span class="px-2.5 py-0.5 rounded-full bg-sky-500/20 border border-sky-400/30 text-sky-200 text-xs font-bold">
                                    Leave Portal
                                </span>
                            </div>
                            <h2 class="text-xl sm:text-2xl font-black tracking-tight text-white">
                                Leave & Time Off Requests
                            </h2>
                            <p class="text-xs text-blue-200 mt-0.5">
                                Submit new leave applications and track approval status in real time.
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-3 bg-white/10 backdrop-blur-md border border-white/15 px-5 py-3.5 rounded-2xl">
                        <div class="text-center px-3 border-r border-white/15">
                            <p class="text-2xl font-black text-emerald-300">{{ approvedDaysTotal }}</p>
                            <p class="text-[10px] uppercase tracking-wider text-blue-200 font-bold">Approved Days</p>
                        </div>
                        <div class="text-center px-3">
                            <p class="text-2xl font-black text-amber-300">{{ pendingCount }}</p>
                            <p class="text-[10px] uppercase tracking-wider text-blue-200 font-bold">Pending</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 4 KPI Cards -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow-md transition">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-bold text-gray-500 uppercase tracking-wider">Total Applied</span>
                        <div class="p-2 bg-indigo-50 text-indigo-600 rounded-xl">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                        </div>
                    </div>
                    <h4 class="text-3xl font-black text-gray-900">{{ leaves.length }}</h4>
                    <p class="text-xs text-gray-400 mt-1">All leave applications</p>
                </div>

                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow-md transition">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-bold text-gray-500 uppercase tracking-wider">Approved</span>
                        <div class="p-2 bg-emerald-50 text-emerald-600 rounded-xl">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        </div>
                    </div>
                    <h4 class="text-3xl font-black text-emerald-600">{{ approvedCount }}</h4>
                    <p class="text-xs text-gray-400 mt-1">{{ approvedDaysTotal }} total day{{ approvedDaysTotal === 1 ? '' : 's' }}</p>
                </div>

                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow-md transition">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-bold text-gray-500 uppercase tracking-wider">Pending</span>
                        <div class="p-2 bg-amber-50 text-amber-600 rounded-xl">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        </div>
                    </div>
                    <h4 class="text-3xl font-black text-amber-500">{{ pendingCount }}</h4>
                    <p class="text-xs text-gray-400 mt-1">Awaiting HR review</p>
                </div>

                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow-md transition">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-bold text-gray-500 uppercase tracking-wider">Rejected</span>
                        <div class="p-2 bg-rose-50 text-rose-600 rounded-xl">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        </div>
                    </div>
                    <h4 class="text-3xl font-black text-rose-600">{{ rejectedCount }}</h4>
                    <p class="text-xs text-gray-400 mt-1">Declined requests</p>
                </div>
            </div>

            <!-- Main 2-Column Layout -->
            <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">

                <!-- Left: Apply for Leave Form Card (5 cols) -->
                <div class="xl:col-span-5 bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="px-6 py-4 bg-gray-50/80 border-b border-gray-100 flex items-center justify-between">
                        <h3 class="text-base font-extrabold text-gray-900 flex items-center gap-2.5">
                            <span class="p-2 bg-blue-100 text-blue-600 rounded-xl">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                            </span>
                            Apply for Leave
                        </h3>
                        <span v-if="calculatedDays > 0" class="px-3 py-1 bg-indigo-100 text-indigo-700 text-xs font-extrabold rounded-full">
                            {{ calculatedDays }} Day{{ calculatedDays > 1 ? 's' : '' }}
                        </span>
                    </div>

                    <form @submit.prevent="submitLeave" class="p-6 space-y-5">
                        <!-- Leave Type Selector Cards -->
                        <div>
                            <label class="block text-xs font-bold text-gray-600 uppercase tracking-wider mb-2.5">Leave Type</label>
                            <div class="grid grid-cols-2 gap-2.5">
                                <button
                                    v-for="type in leaveTypes"
                                    :key="type.value"
                                    type="button"
                                    @click="form.leave_type = type.value"
                                    :class="form.leave_type === type.value
                                        ? 'border-blue-600 bg-blue-50 text-blue-800 ring-2 ring-blue-100'
                                        : 'border-gray-200 bg-white text-gray-600 hover:border-gray-300'"
                                    class="px-3.5 py-2.5 rounded-xl border text-left transition-all flex items-center gap-2"
                                >
                                    <span class="w-2.5 h-2.5 rounded-full shrink-0" :class="type.dotClass"></span>
                                    <span class="text-xs font-bold truncate">{{ type.label }}</span>
                                </button>
                            </div>
                            <p v-if="form.errors.leave_type" class="text-rose-500 text-xs mt-1">{{ form.errors.leave_type }}</p>
                        </div>

                        <!-- Start & End Date -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-gray-600 uppercase tracking-wider mb-1.5">Start Date</label>
                                <input
                                    type="date"
                                    v-model="form.start_date"
                                    required
                                    class="w-full border-gray-200 bg-slate-50/70 focus:bg-white rounded-xl text-sm focus:ring-blue-500 focus:border-blue-500 shadow-sm"
                                >
                                <p v-if="form.errors.start_date" class="text-rose-500 text-xs mt-1">{{ form.errors.start_date }}</p>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-600 uppercase tracking-wider mb-1.5">End Date</label>
                                <input
                                    type="date"
                                    v-model="form.end_date"
                                    :min="form.start_date || undefined"
                                    required
                                    class="w-full border-gray-200 bg-slate-50/70 focus:bg-white rounded-xl text-sm focus:ring-blue-500 focus:border-blue-500 shadow-sm"
                                >
                                <p v-if="form.errors.end_date" class="text-rose-500 text-xs mt-1">{{ form.errors.end_date }}</p>
                            </div>
                        </div>

                        <!-- Reason -->
                        <div>
                            <label class="block text-xs font-bold text-gray-600 uppercase tracking-wider mb-1.5">Reason for Leave</label>
                            <textarea
                                v-model="form.reason"
                                rows="4"
                                required
                                class="w-full border-gray-200 bg-slate-50/70 focus:bg-white rounded-xl text-sm focus:ring-blue-500 focus:border-blue-500 shadow-sm"
                                placeholder="Briefly explain the reason for your leave request..."
                            ></textarea>
                            <p v-if="form.errors.reason" class="text-rose-500 text-xs mt-1">{{ form.errors.reason }}</p>
                        </div>

                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="w-full py-3 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white font-extrabold text-sm rounded-xl shadow-lg shadow-blue-500/20 transition disabled:opacity-50 flex items-center justify-center gap-2"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"></path></svg>
                            {{ form.processing ? 'Submitting...' : 'Submit Leave Application' }}
                        </button>
                    </form>
                </div>

                <!-- Right: My Leave History (7 cols) -->
                <div class="xl:col-span-7 bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="px-6 py-4 bg-gray-50/80 border-b border-gray-100 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
                        <h3 class="text-base font-extrabold text-gray-900">My Leave History</h3>

                        <!-- Filter Pills -->
                        <div class="flex flex-wrap gap-1.5">
                            <button
                                v-for="tab in statusTabs"
                                :key="tab.value"
                                type="button"
                                @click="activeFilter = tab.value"
                                :class="activeFilter === tab.value
                                    ? 'bg-slate-900 text-white shadow-sm'
                                    : 'bg-white text-gray-600 hover:bg-gray-100 border border-gray-200'"
                                class="px-3 py-1 rounded-xl text-xs font-bold transition flex items-center gap-1.5"
                            >
                                <span>{{ tab.label }}</span>
                                <span
                                    :class="activeFilter === tab.value ? 'bg-white/20 text-white' : 'bg-gray-100 text-gray-500'"
                                    class="px-1.5 py-0.5 rounded-md text-[10px]"
                                >
                                    {{ tab.count }}
                                </span>
                            </button>
                        </div>
                    </div>

                    <div class="divide-y divide-gray-100">
                        <div
                            v-for="leave in filteredLeaves"
                            :key="leave.id"
                            class="p-5 hover:bg-slate-50/70 transition flex flex-col sm:flex-row sm:items-center justify-between gap-4"
                        >
                            <div class="space-y-1.5 min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-extrabold text-gray-900 text-sm">{{ leave.leave_type }}</span>
                                    <span class="px-2.5 py-0.5 bg-indigo-50 text-indigo-700 text-[11px] font-bold rounded-full border border-indigo-100">
                                        {{ getDaysBetween(leave.start_date, leave.end_date) }} Day{{ getDaysBetween(leave.start_date, leave.end_date) > 1 ? 's' : '' }}
                                    </span>
                                </div>
                                <div class="flex items-center gap-2 text-xs text-gray-500 font-mono">
                                    <svg class="w-3.5 h-3.5 text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                    <span>{{ formatDate(leave.start_date) }} → {{ formatDate(leave.end_date) }}</span>
                                </div>
                                <p class="text-xs text-gray-600 leading-relaxed bg-gray-50 px-3 py-2 rounded-xl border border-gray-100">
                                    {{ leave.reason }}
                                </p>
                            </div>

                            <div class="shrink-0 self-start sm:self-center">
                                <span
                                    v-if="leave.status === 'approved'"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-emerald-100 text-emerald-700 text-xs font-extrabold rounded-full"
                                >
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    Approved
                                </span>
                                <span
                                    v-else-if="leave.status === 'rejected'"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-rose-100 text-rose-700 text-xs font-extrabold rounded-full"
                                >
                                    <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                    Rejected
                                </span>
                                <span
                                    v-else
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-amber-100 text-amber-700 text-xs font-extrabold rounded-full"
                                >
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                    Pending
                                </span>
                            </div>
                        </div>

                        <div v-if="filteredLeaves.length === 0" class="p-12 text-center text-gray-500">
                            <div class="w-14 h-14 rounded-2xl bg-gray-100 text-gray-400 flex items-center justify-center mx-auto mb-3">
                                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                            </div>
                            <p class="font-bold text-gray-700">No leave applications found</p>
                            <p class="text-xs text-gray-400 mt-1">Submit a leave request using the form on the left.</p>
                        </div>
                    </div>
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

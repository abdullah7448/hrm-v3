<template>
    <AdminLayout>
        <template #header>
            My Attendance History
        </template>

        <div class="space-y-5">

            <!-- Header row: identity + month navigator -->
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="avatar h-10 w-10 text-sm">
                        <img
                            v-if="$page.props.auth?.user?.photo"
                            :src="$page.props.auth.user.photo"
                            :alt="$page.props.auth?.user?.name || 'User'"
                            class="w-full h-full object-cover"
                        />
                        <span v-else>{{ $page.props.auth?.user?.name?.charAt(0)?.toUpperCase() || 'E' }}</span>
                    </div>
                    <div class="min-w-0">
                        <h1 class="page-title">{{ summary.month_name || 'Attendance log' }}</h1>
                        <p class="page-subtitle">
                            {{ $page.props.auth?.user?.name }}
                            <span v-if="$page.props.auth?.user?.emp_id" class="tabular-nums"> · {{ $page.props.auth.user.emp_id }}</span>
                            <span v-if="$page.props.auth?.user?.designation"> · {{ $page.props.auth.user.designation }}</span>
                            <span v-if="summary.total_working_minutes"> · Logged {{ formatDuration(summary.total_working_minutes) }}</span>
                        </p>
                        <div class="mt-1 flex flex-wrap items-center gap-1.5">
                            <span class="badge badge-gray">
                                <span class="capitalize">{{ employeeShift?.name || (($page.props.auth?.user?.shift_type || 'morning') + ' Shift') }}</span>
                                <span v-if="employeeShift?.in_time && employeeShift?.out_time" class="tabular-nums text-gray-500">
                                    {{ formatTime12h(employeeShift.in_time) }} – {{ formatTime12h(employeeShift.out_time) }}
                                </span>
                            </span>
                            <span class="badge badge-green">
                                <span class="dot"></span>
                                Live sync
                            </span>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        @click="stepMonth(-1)"
                        class="btn btn-secondary btn-icon h-9 w-9"
                        title="Previous Month"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"></path></svg>
                    </button>

                    <input
                        type="month"
                        v-model="selectedMonthYear"
                        @change="applyFilter"
                        class="input w-auto"
                    >

                    <button
                        type="button"
                        @click="stepMonth(1)"
                        class="btn btn-secondary btn-icon h-9 w-9"
                        title="Next Month"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"></path></svg>
                    </button>

                    <button
                        type="button"
                        @click="applyFilter"
                        class="btn btn-primary"
                    >
                        Filter
                    </button>
                </div>
            </div>

            <!-- Summary -->
            <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-5 gap-3">
                <div class="stat">
                    <div class="stat-label">Attendance</div>
                    <div class="stat-value">{{ attendanceRate }}%</div>
                    <div class="w-full h-1 bg-gray-100 rounded-full mt-2 overflow-hidden">
                        <div class="h-full bg-brand-600 rounded-full transition-all duration-500" :style="{ width: `${Math.min(100, attendanceRate)}%` }"></div>
                    </div>
                </div>

                <div class="stat">
                    <div class="stat-label">Present</div>
                    <div class="stat-value">{{ summary.present || 0 }}</div>
                    <div class="stat-meta">On-time check-ins</div>
                </div>

                <div class="stat">
                    <div class="stat-label">Late</div>
                    <div class="stat-value text-amber-600">{{ summary.late || 0 }}</div>
                    <div class="stat-meta">{{ unapprovedLateCount ? `${unapprovedLateCount} awaiting approval` : 'No pending lates' }}</div>
                </div>

                <div class="stat">
                    <div class="stat-label">Absent</div>
                    <div class="stat-value text-red-600">{{ summary.absent || 0 }}</div>
                    <div class="stat-meta">Out of {{ summary.total_days || 0 }} days</div>
                </div>

                <div class="stat col-span-2 md:col-span-1">
                    <div class="stat-label">On leave</div>
                    <div class="stat-value">{{ summary.leave || 0 }}</div>
                    <div class="stat-meta">Approved leave days</div>
                </div>
            </div>

            <!-- Detailed log -->
            <div class="card">
                <div class="card-header flex-col md:flex-row items-start md:items-center">
                    <h3 class="section-title">
                        Detailed log<span v-if="summary.month_name" class="font-normal text-gray-500"> · {{ summary.month_name }}</span>
                    </h3>

                    <div class="segmented flex-wrap">
                        <button
                            v-for="tab in statusTabs"
                            :key="tab.value"
                            type="button"
                            @click="activeStatusFilter = tab.value"
                            :class="{ 'is-active': activeStatusFilter === tab.value }"
                        >
                            {{ tab.label }}<span class="ml-1 text-gray-400 tabular-nums">{{ tab.count }}</span>
                        </button>
                    </div>
                </div>

                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Check in</th>
                                <th>Check out</th>
                                <th>Duration</th>
                                <th>Status</th>
                                <th>Late reason / note</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="att in filteredAttendances"
                                :key="att.date"
                                :class="isToday(att.date) ? 'bg-brand-50/50' : ''"
                            >
                                <!-- Date -->
                                <td class="whitespace-nowrap">
                                    <div class="flex items-center gap-3">
                                        <div
                                            class="w-9 h-9 rounded-md flex flex-col items-center justify-center border shrink-0"
                                            :class="isToday(att.date)
                                                ? 'border-brand-600 text-brand-700 bg-white'
                                                : 'border-gray-200 text-gray-600 bg-white'"
                                        >
                                            <span class="text-[10px] leading-none text-gray-500">{{ formatWeekday(att.date) }}</span>
                                            <span class="text-sm font-medium leading-tight tabular-nums">{{ formatDayNumber(att.date) }}</span>
                                        </div>
                                        <div>
                                            <div class="cell-primary flex items-center gap-1.5">
                                                <span>{{ formatShortDate(att.date) }}</span>
                                                <span v-if="isToday(att.date)" class="badge badge-brand">Today</span>
                                            </div>
                                            <div class="cell-secondary tabular-nums">{{ att.date }}</div>
                                        </div>
                                    </div>
                                </td>

                                <!-- Check in -->
                                <td class="whitespace-nowrap">
                                    <div v-if="att.check_in">
                                        <div class="text-gray-900 tabular-nums">{{ formatTime12h(att.check_in) }}</div>
                                        <span v-if="att.late_minutes > 0" class="badge badge-yellow mt-1">
                                            +{{ formatMinutesShort(att.late_minutes) }} late
                                        </span>
                                    </div>
                                    <span v-else class="text-gray-300 tabular-nums">--:--</span>
                                </td>

                                <!-- Check out -->
                                <td class="whitespace-nowrap">
                                    <div v-if="att.check_out">
                                        <div class="text-gray-900 tabular-nums">{{ formatTime12h(att.check_out) }}</div>
                                        <span v-if="att.out_status === 'early_out' && att.early_out_minutes > 0" class="badge badge-red mt-1">
                                            Early out (-{{ formatMinutesShort(att.early_out_minutes) }})
                                        </span>
                                        <span v-else-if="att.out_status === 'overtime' && att.overtime_minutes > 0" class="badge badge-brand mt-1">
                                            Overtime (+{{ formatMinutesShort(att.overtime_minutes) }})
                                        </span>
                                    </div>
                                    <span v-else-if="att.check_in && isToday(att.date)" class="text-xs text-brand-700">Active shift</span>
                                    <span v-else class="text-gray-300 tabular-nums">--:--</span>
                                </td>

                                <!-- Working hours -->
                                <td class="whitespace-nowrap tabular-nums">
                                    <span v-if="att.working_minutes" class="text-gray-900">{{ formatDuration(att.working_minutes) }}</span>
                                    <span v-else class="text-gray-300">--</span>
                                </td>

                                <!-- Status -->
                                <td class="whitespace-nowrap">
                                    <span v-if="att.status === 'present'" class="badge badge-green">Present</span>
                                    <span v-else-if="att.status === 'late'" class="badge badge-yellow">Late</span>
                                    <span v-else-if="att.status === 'absent'" class="badge badge-red">Absent</span>
                                    <span v-else-if="att.status === 'leave'" class="badge badge-sky">{{ att.leave_type || 'Leave' }}</span>
                                    <span v-else class="badge badge-gray capitalize">{{ att.status }}</span>
                                </td>

                                <!-- Late reason / note -->
                                <td>
                                    <div v-if="att.late_reason" class="flex flex-wrap items-center gap-2">
                                        <span class="text-gray-700 text-sm">"{{ att.late_reason }}"</span>
                                        <span v-if="att.is_late_approved" class="badge badge-green">Approved</span>
                                        <span v-else class="badge badge-yellow">Pending approval</span>
                                    </div>

                                    <button
                                        v-else-if="att.status === 'late' && att.id"
                                        @click="openReasonModal(att)"
                                        class="btn btn-secondary btn-sm"
                                    >
                                        Add reason
                                    </button>

                                    <span v-else class="text-gray-300">--</span>
                                </td>
                            </tr>

                            <tr v-if="filteredAttendances.length === 0">
                                <td colspan="6" class="empty">
                                    No {{ activeStatusFilter === 'all' ? '' : activeStatusFilter + ' ' }}attendance entries for {{ summary.month_name }}.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>

        <!-- Late reason modal -->
        <div v-if="showModal" class="fixed inset-0 bg-gray-900/40 flex items-center justify-center z-50 p-4" @click.self="showModal = false">
            <div class="bg-white rounded-lg shadow-xl w-full max-w-lg">
                <div class="px-5 py-4 border-b border-gray-200 flex items-start justify-between gap-4">
                    <div>
                        <h3 class="text-base font-semibold text-gray-900">Provide late reason</h3>
                        <p class="text-sm text-gray-500">{{ formatShortDate(selectedAttendance?.date) }}</p>
                    </div>
                    <button @click="showModal = false" class="btn btn-ghost btn-icon -mr-2" title="Close">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>

                <div class="px-5 py-4">
                    <label class="label">Reason</label>
                    <textarea
                        v-model="form.late_reason"
                        rows="4"
                        class="textarea"
                        placeholder="E.g., Heavy traffic congestion, medical emergency..."
                    ></textarea>
                    <p v-if="form.errors.late_reason" class="field-error">{{ form.errors.late_reason }}</p>
                    <p class="hint">Management will review this and may waive any penalty.</p>
                </div>

                <div class="flex justify-end gap-2 px-5 py-3 border-t border-gray-200 bg-gray-50/60 rounded-b-lg">
                    <button
                        type="button"
                        @click="showModal = false"
                        class="btn btn-secondary"
                    >
                        Cancel
                    </button>
                    <button
                        type="button"
                        @click="submitReason"
                        :disabled="form.processing"
                        class="btn btn-primary"
                    >
                        {{ form.processing ? 'Submitting...' : 'Submit reason' }}
                    </button>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>

<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { usePage, router, useForm } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { formatTime12h, formatMinutesShort } from '@/utils/time';

const page = usePage();

const employeeShift = computed(() => page.props.employeeShift || page.props.auth?.user?.shift || null);
const attendances = computed(() => page.props.attendances || []);
const summary = computed(() => page.props.summary || {});
const selectedMonthYear = ref(page.props.filterDate);
const activeStatusFilter = ref('all');

const attendanceRate = computed(() => {
    if (summary.value.attendance_rate !== undefined) return summary.value.attendance_rate;
    const total = Number(summary.value.total_days || 0);
    if (!total) return 0;
    return Math.round(((Number(summary.value.present || 0) + Number(summary.value.late || 0)) / total) * 100);
});

const unapprovedLateCount = computed(() =>
    attendances.value.filter((a) => a.status === 'late' && !a.is_late_approved).length
);

const statusTabs = computed(() => [
    { label: 'All', value: 'all', count: attendances.value.length },
    { label: 'Present', value: 'present', count: summary.value.present || 0 },
    { label: 'Late', value: 'late', count: summary.value.late || 0 },
    { label: 'Absent', value: 'absent', count: summary.value.absent || 0 },
    { label: 'Leave', value: 'leave', count: summary.value.leave || 0 },
]);

const filteredAttendances = computed(() => {
    if (activeStatusFilter.value === 'all') return attendances.value;
    return attendances.value.filter((att) => att.status === activeStatusFilter.value);
});

const todayIso = new Date().toISOString().slice(0, 10);
const isToday = (dateStr) => dateStr === todayIso;

const formatShortDate = (dateStr) => {
    if (!dateStr) return '';
    return new Date(dateStr + 'T00:00:00').toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
};

const formatWeekday = (dateStr) => {
    if (!dateStr) return '';
    return new Date(dateStr + 'T00:00:00').toLocaleDateString('en-US', { weekday: 'short' });
};

const formatDayNumber = (dateStr) => {
    if (!dateStr) return '';
    return dateStr.slice(8, 10);
};

const formatDuration = (minutes) => {
    const m = Number(minutes || 0);
    if (!m) return '--';
    const hrs = Math.floor(m / 60);
    const rem = m % 60;
    if (hrs && rem) return `${hrs}h ${rem}m`;
    if (hrs) return `${hrs}h`;
    return `${rem}m`;
};

const stepMonth = (delta) => {
    const [y, m] = (selectedMonthYear.value || todayIso.slice(0, 7)).split('-').map(Number);
    const d = new Date(y, m - 1 + delta, 1);
    const nextVal = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
    selectedMonthYear.value = nextVal;
    applyFilter();
};

// Modal & Form State
const showModal = ref(false);
const selectedAttendance = ref(null);

const form = useForm({
    late_reason: '',
});

const openReasonModal = (att) => {
    selectedAttendance.value = att;
    form.late_reason = '';
    form.clearErrors();
    showModal.value = true;
};

const submitReason = () => {
    if (!selectedAttendance.value) return;

    form.post(route('attendance.update-reason', selectedAttendance.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            showModal.value = false;
            selectedAttendance.value = null;
        },
    });
};

const applyFilter = () => {
    router.get(route('my-attendance'), {
        month_year: selectedMonthYear.value,
    }, {
        preserveState: true,
        preserveScroll: true,
    });
};

let liveSyncTimer = null;

onMounted(() => {
    liveSyncTimer = setInterval(() => {
        if (document.hidden || showModal.value) return;
        router.reload({
            only: ['attendances', 'summary'],
            preserveScroll: true,
            preserveState: true,
        });
    }, 5000);
});

onUnmounted(() => {
    if (liveSyncTimer) clearInterval(liveSyncTimer);
});
</script>

<template>
    <AdminLayout>
        <template #header>
            Daily Attendance
        </template>

        <div class="space-y-5">
            <!-- Header row: date + sync controls -->
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="page-title">Company attendance</h1>
                    <p class="page-subtitle">{{ todayDate }}</p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        @click="isLiveSync = !isLiveSync"
                        class="btn btn-secondary"
                        title="Automatically pulls new Tipsoi punches every 20 seconds and refreshes live attendance"
                    >
                        <span class="dot" :class="isLiveSync ? 'text-emerald-500' : 'text-gray-400'"></span>
                        <span>{{ isLiveSync ? 'Auto-sync on' : 'Auto-sync paused' }}</span>
                        <span v-if="isLiveSync && lastAutoSyncTimeLabel" class="text-xs font-normal text-gray-500 tabular-nums">{{ lastAutoSyncTimeLabel }}</span>
                    </button>

                    <button
                        @click="syncAttendance"
                        :disabled="isSyncing"
                        type="button"
                        class="btn btn-primary"
                    >
                        <svg
                            class="w-4 h-4"
                            :class="{ 'animate-spin': isSyncing }"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.6"
                            viewBox="0 0 24 24"
                        >
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                        </svg>
                        <span>{{ isSyncing ? 'Syncing machine data...' : 'Sync Tipsoi attendance' }}</span>
                    </button>
                </div>
            </div>

            <!-- Filters: period, date, search -->
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div class="segmented self-start">
                    <button type="button" @click="selectTab('today')" :class="{ 'is-active': activeTab === 'today' }">Today</button>
                    <button type="button" @click="selectTab('last_7_days')" :class="{ 'is-active': activeTab === 'last_7_days' }">Last 7 days</button>
                    <button type="button" @click="selectTab('all')" :class="{ 'is-active': activeTab === 'all' }">All</button>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <input
                        type="date"
                        v-model="dateFilter"
                        @change="applyDateFilter"
                        class="input w-auto"
                    />
                    <button type="button" @click="applyDateFilter" class="btn btn-secondary">
                        Filter date
                    </button>
                    <div class="relative flex-1 sm:flex-initial">
                        <svg class="w-4 h-4 text-gray-400 absolute left-2.5 top-2.5 pointer-events-none" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                        <input
                            v-model="searchQuery"
                            type="text"
                            placeholder="Search employee..."
                            class="input pl-8 w-full sm:w-56"
                        />
                    </div>
                </div>
            </div>

            <!-- Summary (clickable status filters) -->
            <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
                <button type="button" @click="currentFilter = 'all'" :class="currentFilter === 'all' ? 'border-brand-600 ring-1 ring-brand-600' : 'hover:border-gray-300'" class="stat text-left transition-colors">
                    <div class="stat-label">Total</div>
                    <div class="stat-value">{{ summary.total || 0 }}</div>
                </button>
                <button type="button" @click="currentFilter = 'present'" :class="currentFilter === 'present' ? 'border-brand-600 ring-1 ring-brand-600' : 'hover:border-gray-300'" class="stat text-left transition-colors">
                    <div class="stat-label">Present</div>
                    <div class="stat-value text-emerald-700">{{ summary.present || 0 }}</div>
                </button>
                <button type="button" @click="currentFilter = 'late'" :class="currentFilter === 'late' ? 'border-brand-600 ring-1 ring-brand-600' : 'hover:border-gray-300'" class="stat text-left transition-colors">
                    <div class="stat-label">Late</div>
                    <div class="stat-value text-amber-600">{{ summary.late || 0 }}</div>
                </button>
                <button type="button" @click="currentFilter = 'leave'" :class="currentFilter === 'leave' ? 'border-brand-600 ring-1 ring-brand-600' : 'hover:border-gray-300'" class="stat text-left transition-colors">
                    <div class="stat-label">On leave</div>
                    <div class="stat-value">{{ summary.leave || 0 }}</div>
                </button>
                <button type="button" @click="currentFilter = 'absent'" :class="currentFilter === 'absent' ? 'border-brand-600 ring-1 ring-brand-600' : 'hover:border-gray-300'" class="stat text-left transition-colors col-span-2 md:col-span-1">
                    <div class="stat-label">Absent</div>
                    <div class="stat-value text-red-600">{{ summary.absent || 0 }}</div>
                </button>
            </div>

            <!-- Employee attendance table -->
            <div class="card">
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Employee</th>
                                <th>Status</th>
                                <th>Check in</th>
                                <th>Check out</th>
                                <th>IP &amp; late reason</th>
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="emp in filteredAttendanceList" :key="emp.row_key || `${emp.id}-${emp.date}`">
                                <td class="whitespace-nowrap">
                                    <div class="cell-primary">{{ formatShortDate(emp.date) }}</div>
                                    <div class="cell-secondary tabular-nums">{{ emp.date }}</div>
                                </td>
                                <td>
                                    <div class="flex items-center gap-3">
                                        <div class="avatar">
                                            <img
                                                v-if="emp.photo"
                                                :src="`/storage/${emp.photo}`"
                                                :alt="emp.name"
                                                class="w-full h-full object-cover"
                                            />
                                            <span v-else>{{ emp.name?.charAt(0) || 'U' }}</span>
                                        </div>
                                        <div class="min-w-0">
                                            <Link :href="route('employees.show', emp.id)" class="cell-primary hover:text-brand-700">
                                                {{ emp.name }}
                                            </Link>
                                            <div class="cell-secondary">{{ emp.email }}</div>
                                            <div v-if="emp.shift_name" class="cell-secondary mt-0.5">
                                                {{ emp.shift_name }} · <span class="tabular-nums">{{ formatTime12h(emp.shift_in_time) }}–{{ formatTime12h(emp.shift_out_time) }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap">
                                    <span v-if="emp.status === 'present'" class="badge badge-green">Present</span>
                                    <span v-else-if="emp.status === 'late'" class="badge badge-yellow">
                                        Late<span v-if="emp.is_late_approved"> (approved)</span>
                                    </span>
                                    <span v-else-if="emp.status === 'leave'" class="badge badge-sky">On leave</span>
                                    <span v-else class="badge badge-red">Absent</span>
                                </td>
                                <td class="whitespace-nowrap">
                                    <div class="text-gray-900 tabular-nums">{{ formatTime12h(emp.check_in) }}</div>
                                    <div v-if="emp.shift_in_time" class="cell-secondary">
                                        Shift in <span class="tabular-nums">{{ formatTime12h(emp.shift_in_time) }}</span>
                                    </div>
                                    <span v-if="emp.check_in && emp.late_minutes > 0" class="badge badge-yellow mt-1">
                                        +{{ formatMinutesShort(emp.late_minutes) }} late
                                    </span>
                                </td>
                                <td class="whitespace-nowrap">
                                    <div class="text-gray-900 tabular-nums">{{ formatTime12h(emp.check_out) }}</div>
                                    <div v-if="emp.shift_out_time" class="cell-secondary">
                                        Shift out <span class="tabular-nums">{{ formatTime12h(emp.shift_out_time) }}</span>
                                    </div>
                                    <span v-if="emp.out_status === 'early_out' && emp.early_out_minutes > 0" class="badge badge-red mt-1">
                                        Early out (-{{ formatMinutesShort(emp.early_out_minutes) }})
                                    </span>
                                    <span v-else-if="emp.out_status === 'overtime' && emp.overtime_minutes > 0" class="badge badge-brand mt-1">
                                        Overtime (+{{ formatMinutesShort(emp.overtime_minutes) }})
                                    </span>
                                </td>

                                <td class="max-w-xs">
                                    <div v-if="emp.ip_address" class="cell-secondary mb-1">
                                        IP <span class="text-gray-700 tabular-nums">{{ emp.ip_address }}</span>
                                    </div>
                                    <div v-if="emp.late_reason" class="text-xs text-gray-700">
                                        <span class="text-gray-500">{{ emp.status === 'leave' ? 'Type:' : 'Reason:' }}</span> {{ emp.late_reason }}
                                    </div>
                                    <span v-else class="text-gray-400">—</span>
                                </td>

                                <td class="text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1">
                                        <button
                                            v-if="emp.status === 'late' && !emp.is_late_approved && emp.attendance_id"
                                            @click="approveLate(emp.attendance_id)"
                                            class="btn btn-secondary btn-sm"
                                        >
                                            Approve
                                        </button>
                                        <Link :href="route('employees.show', emp.id)" class="btn btn-ghost btn-sm">
                                            Details
                                        </Link>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="filteredAttendanceList.length === 0">
                                <td colspan="7" class="empty">
                                    No attendance records found for this filter.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>

<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { usePage, Link, router } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { swalConfirm, swalSuccess, swalError, swalWarning } from '@/utils/swal';
import { formatTime12h, formatMinutesShort } from '@/utils/time';
import { useTipsoiAutoSync } from '@/composables/useTipsoiAutoSync';

const page = usePage();
const { lastAutoSyncedAt } = useTipsoiAutoSync();
const lastAutoSyncTimeLabel = computed(() => {
    if (!lastAutoSyncedAt.value) return '';
    try {
        return new Date(lastAutoSyncedAt.value).toLocaleTimeString('en-US', {
            hour: 'numeric',
            minute: '2-digit',
            second: '2-digit',
            hour12: true,
        });
    } catch {
        return '';
    }
});
const attendanceList = computed(() => page.props.attendanceList || []);
const summary = computed(() => page.props.summary || {});
const todayDate = computed(() => page.props.todayDate);
const activeTab = computed(() => page.props.activeTab || 'today');

const dateFilter = ref(page.props.selectedDate || new Date().toISOString().slice(0, 10));
watch(() => page.props.selectedDate, (val) => {
    if (val) dateFilter.value = val;
});

const currentFilter = ref('all');
const searchQuery = ref('');
const isLiveSync = ref(true);
let liveSyncTimer = null;

const reloadAttendanceProps = () => {
    router.reload({
        only: ['attendanceList', 'summary'],
        preserveScroll: true,
        preserveState: true,
    });
};

const handleTipsoiSynced = () => {
    if (isLiveSync.value) {
        reloadAttendanceProps();
    }
};

onMounted(() => {
    window.addEventListener('tipsoi:synced', handleTipsoiSynced);
    liveSyncTimer = setInterval(() => {
        if (!isLiveSync.value || document.hidden) return;
        reloadAttendanceProps();
    }, 5000);
});

onUnmounted(() => {
    window.removeEventListener('tipsoi:synced', handleTipsoiSynced);
    if (liveSyncTimer) clearInterval(liveSyncTimer);
});

const filteredAttendanceList = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    return attendanceList.value.filter((emp) => {
        if (currentFilter.value !== 'all' && emp.status !== currentFilter.value) {
            return false;
        }
        if (!q) return true;
        return (
            (emp.name || '').toLowerCase().includes(q) ||
            (emp.email || '').toLowerCase().includes(q) ||
            (emp.emp_id || '').toLowerCase().includes(q) ||
            (emp.date || '').includes(q)
        );
    });
});

const selectTab = (tab) => {
    currentFilter.value = 'all';
    router.get(route('company.attendance.today'), { tab }, {
        preserveState: true,
        preserveScroll: true,
    });
};

const applyDateFilter = () => {
    if (!dateFilter.value) return;
    currentFilter.value = 'all';
    router.get(route('company.attendance.today'), {
        tab: 'custom',
        date: dateFilter.value,
    }, {
        preserveState: true,
        preserveScroll: true,
    });
};

const formatShortDate = (dateStr) => {
    if (!dateStr) return '';
    return new Date(dateStr + 'T00:00:00').toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
};

// Manual Tipsoi Sync Button Function
const isSyncing = ref(false);

const syncAttendance = () => {
    if (isSyncing.value) return;
    isSyncing.value = true;

    router.post('/attendance/sync-tipsoi', {}, {
        preserveScroll: true,
        onSuccess: () => {
            swalSuccess('Tipsoi machine attendance synced successfully!');
        },
        onError: (errors) => {
            console.error(errors);
            swalError('Failed to sync attendance. Please check server logs.');
        },
        onFinish: () => {
            isSyncing.value = false;
        },
    });
};

// Approve Late Logic
const approveLate = async (attendanceId) => {
    if (!attendanceId) {
        swalWarning('Attendance record not found.');
        return;
    }

    const confirmed = await swalConfirm({
        title: 'Approve Late Arrival?',
        text: 'Are you sure you want to approve this late arrival? This will waive the fine.',
        confirmButtonText: 'Yes, Approve',
    });
    if (confirmed) {
        router.post(route('attendance.approve-late', attendanceId), {}, {
            preserveScroll: true,
            onSuccess: () => swalSuccess('Late arrival approved successfully!'),
        });
    }
};
</script>

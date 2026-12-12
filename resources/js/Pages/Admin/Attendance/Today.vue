<template>
    <AdminLayout>
        <template #header>
            Daily Attendance
        </template>

        <div class="space-y-6">
            <!-- Header, Tabs (Today / Last 7 Days / All), Date Filter & Sync Button -->
            <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm space-y-5">
                <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4">
                    <div>
                        <h2 class="text-xl font-extrabold text-gray-900">Company Attendance Report</h2>
                        <p class="text-sm text-indigo-600 font-semibold mt-0.5">{{ todayDate }}</p>
                    </div>

                    <!-- Live Badge + Sync Tipsoi Button -->
                    <div class="flex flex-wrap items-center gap-2.5">
                        <button
                            type="button"
                            @click="isLiveSync = !isLiveSync"
                            :class="isLiveSync
                                ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                : 'bg-gray-100 text-gray-500 border-gray-200'"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl text-xs font-bold border transition"
                            title="Automatically pulls new Tipsoi punches every 20 seconds and refreshes live attendance"
                        >
                            <span class="w-2 h-2 rounded-full" :class="isLiveSync ? 'bg-emerald-500 animate-ping' : 'bg-gray-400'"></span>
                            <span>{{ isLiveSync ? 'Auto-Sync ON' : 'Auto-Sync Paused' }}</span>
                            <span v-if="isLiveSync && lastAutoSyncTimeLabel" class="text-[11px] font-semibold text-emerald-600/80 ml-1">({{ lastAutoSyncTimeLabel }})</span>
                        </button>

                        <button
                            @click="syncAttendance"
                            :disabled="isSyncing"
                            type="button"
                            class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 disabled:bg-indigo-400 text-white text-sm font-bold rounded-xl shadow-sm transition flex items-center gap-2"
                        >
                            <svg
                                class="w-4 h-4"
                                :class="{ 'animate-spin': isSyncing }"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                            </svg>
                            <span>{{ isSyncing ? 'Syncing Machine Data...' : 'Sync Tipsoi Attendance' }}</span>
                        </button>
                    </div>
                </div>

                <!-- Tabs + Date-Wise Filter Bar -->
                <div class="pt-4 border-t border-gray-100 flex flex-col xl:flex-row justify-between items-stretch xl:items-center gap-4">
                    <!-- Tabs: Today | Last 7 Days | All -->
                    <div class="inline-flex bg-gray-100 p-1 rounded-xl self-start">
                        <button
                            type="button"
                            @click="selectTab('today')"
                            :class="activeTab === 'today'
                                ? 'bg-white text-indigo-700 shadow-sm font-extrabold'
                                : 'text-gray-600 hover:text-gray-900 font-semibold'"
                            class="px-4 py-2 rounded-lg text-sm transition-all"
                        >
                            Today
                        </button>
                        <button
                            type="button"
                            @click="selectTab('last_7_days')"
                            :class="activeTab === 'last_7_days'
                                ? 'bg-white text-indigo-700 shadow-sm font-extrabold'
                                : 'text-gray-600 hover:text-gray-900 font-semibold'"
                            class="px-4 py-2 rounded-lg text-sm transition-all"
                        >
                            Last 7 Days
                        </button>
                        <button
                            type="button"
                            @click="selectTab('all')"
                            :class="activeTab === 'all'
                                ? 'bg-white text-indigo-700 shadow-sm font-extrabold'
                                : 'text-gray-600 hover:text-gray-900 font-semibold'"
                            class="px-4 py-2 rounded-lg text-sm transition-all"
                        >
                            All
                        </button>
                    </div>

                    <!-- Date-Wise Picker & Search -->
                    <div class="flex flex-wrap items-center gap-2.5">
                        <div class="flex items-center gap-2">
                            <input
                                type="date"
                                v-model="dateFilter"
                                @change="applyDateFilter"
                                class="border-gray-300 rounded-xl text-sm font-medium focus:ring-indigo-500 focus:border-indigo-500 shadow-sm"
                            />
                            <button
                                type="button"
                                @click="applyDateFilter"
                                class="px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold rounded-xl shadow-sm transition inline-flex items-center gap-1.5"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"></path></svg>
                                Filter Date
                            </button>
                        </div>

                        <div class="relative flex-1 sm:flex-initial">
                            <input
                                v-model="searchQuery"
                                type="text"
                                placeholder="Search employee..."
                                class="w-full sm:w-52 pl-9 pr-3 py-2 border-gray-300 rounded-xl text-sm focus:ring-indigo-500 focus:border-indigo-500 shadow-sm"
                            />
                            <svg class="w-4 h-4 text-gray-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Summary Cards (Clickable Status Filters) -->
            <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
                <div @click="currentFilter = 'all'" :class="currentFilter === 'all' ? 'ring-2 ring-blue-500' : ''" class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm flex items-center justify-between cursor-pointer hover:shadow-md transition">
                    <div>
                        <p class="text-xs font-bold text-gray-500 uppercase mb-1">Total</p>
                        <h4 class="text-2xl font-black text-blue-600">{{ summary.total || 0 }}</h4>
                    </div>
                    <div class="p-3 bg-blue-50 text-blue-600 rounded-xl">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                    </div>
                </div>
                <div @click="currentFilter = 'present'" :class="currentFilter === 'present' ? 'ring-2 ring-emerald-500' : ''" class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm flex items-center justify-between cursor-pointer hover:shadow-md transition">
                    <div>
                        <p class="text-xs font-bold text-gray-500 uppercase mb-1">Present</p>
                        <h4 class="text-2xl font-black text-emerald-600">{{ summary.present || 0 }}</h4>
                    </div>
                    <div class="p-3 bg-emerald-50 text-emerald-600 rounded-xl">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </div>
                </div>
                <div @click="currentFilter = 'late'" :class="currentFilter === 'late' ? 'ring-2 ring-amber-500' : ''" class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm flex items-center justify-between cursor-pointer hover:shadow-md transition">
                    <div>
                        <p class="text-xs font-bold text-gray-500 uppercase mb-1">Late</p>
                        <h4 class="text-2xl font-black text-amber-500">{{ summary.late || 0 }}</h4>
                    </div>
                    <div class="p-3 bg-amber-50 text-amber-600 rounded-xl">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </div>
                </div>
                <div @click="currentFilter = 'leave'" :class="currentFilter === 'leave' ? 'ring-2 ring-sky-500' : ''" class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm flex items-center justify-between cursor-pointer hover:shadow-md transition">
                    <div>
                        <p class="text-xs font-bold text-gray-500 uppercase mb-1">On Leave</p>
                        <h4 class="text-2xl font-black text-sky-600">{{ summary.leave || 0 }}</h4>
                    </div>
                    <div class="p-3 bg-sky-50 text-sky-600 rounded-xl">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                    </div>
                </div>
                <div @click="currentFilter = 'absent'" :class="currentFilter === 'absent' ? 'ring-2 ring-rose-500' : ''" class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm flex items-center justify-between cursor-pointer hover:shadow-md transition col-span-2 md:col-span-1">
                    <div>
                        <p class="text-xs font-bold text-gray-500 uppercase mb-1">Absent</p>
                        <h4 class="text-2xl font-black text-rose-600">{{ summary.absent || 0 }}</h4>
                    </div>
                    <div class="p-3 bg-rose-50 text-rose-600 rounded-xl">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </div>
                </div>
            </div>

            <!-- Employee Attendance Table -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead class="bg-gray-50 border-b border-gray-100 text-gray-500 text-xs uppercase tracking-wider">
                            <tr>
                                <th class="p-4 font-semibold">Date</th>
                                <th class="p-4 font-semibold">Employee Info</th>
                                <th class="p-4 font-semibold text-center">Status</th>
                                <th class="p-4 font-semibold">Check In</th>
                                <th class="p-4 font-semibold">Check Out</th>
                                <th class="p-4 font-semibold">IP & Late Reason</th>
                                <th class="p-4 font-semibold text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="emp in filteredAttendanceList" :key="emp.row_key || `${emp.id}-${emp.date}`" class="hover:bg-slate-50/80 transition">
                                <td class="p-4 whitespace-nowrap">
                                    <div class="text-xs font-bold text-gray-800">{{ formatShortDate(emp.date) }}</div>
                                    <div class="text-[11px] font-mono text-gray-400">{{ emp.date }}</div>
                                </td>
                                <td class="p-4">
                                    <div class="flex items-center">
                                        <div class="h-10 w-10 rounded-full bg-blue-600 text-white flex items-center justify-center font-bold text-xs overflow-hidden shrink-0 border border-blue-200">
                                            <img
                                                v-if="emp.photo"
                                                :src="`/storage/${emp.photo}`"
                                                :alt="emp.name"
                                                class="w-full h-full object-cover"
                                            />
                                            <span v-else>{{ emp.name?.charAt(0) || 'U' }}</span>
                                        </div>
                                        <div class="ml-3">
                                            <Link :href="route('employees.show', emp.id)" class="text-sm font-bold text-gray-900 hover:text-blue-600 transition">
                                                {{ emp.name }}
                                            </Link>
                                            <p class="text-xs text-gray-500">{{ emp.email }}</p>
                                            <div v-if="emp.shift_name" class="mt-1 inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-indigo-50 text-indigo-700 text-[11px] font-semibold">
                                                <span>{{ emp.shift_name }}</span>
                                                <span class="text-indigo-400">·</span>
                                                <span class="font-mono">{{ formatTime12h(emp.shift_in_time) }}–{{ formatTime12h(emp.shift_out_time) }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="p-4 text-center whitespace-nowrap">
                                    <span v-if="emp.status === 'present'" class="px-2.5 py-1 bg-emerald-100 text-emerald-700 text-xs font-bold rounded-full capitalize">Present</span>
                                    <span v-else-if="emp.status === 'late'" class="px-2.5 py-1 bg-amber-100 text-amber-700 text-xs font-bold rounded-full capitalize">
                                        Late <span v-if="emp.is_late_approved" class="text-emerald-700 font-bold">(Approved)</span>
                                    </span>
                                    <span v-else-if="emp.status === 'leave'" class="px-2.5 py-1 bg-sky-100 text-sky-700 text-xs font-bold rounded-full capitalize">On Leave</span>
                                    <span v-else class="px-2.5 py-1 bg-rose-100 text-rose-700 text-xs font-bold rounded-full capitalize">Absent</span>
                                </td>
                                <td class="p-4 whitespace-nowrap">
                                    <div class="text-xs text-gray-800 font-mono font-bold">{{ formatTime12h(emp.check_in) }}</div>
                                    <div v-if="emp.shift_in_time" class="text-[11px] text-gray-400 mt-0.5">
                                        Shift In: <span class="font-mono">{{ formatTime12h(emp.shift_in_time) }}</span>
                                    </div>
                                    <span
                                        v-if="emp.check_in && emp.late_minutes > 0"
                                        class="mt-1 inline-block px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold"
                                    >
                                        +{{ formatMinutesShort(emp.late_minutes) }} late
                                    </span>
                                </td>
                                <td class="p-4 whitespace-nowrap">
                                    <div class="text-xs text-gray-800 font-mono font-bold">{{ formatTime12h(emp.check_out) }}</div>
                                    <div v-if="emp.shift_out_time" class="text-[11px] text-gray-400 mt-0.5">
                                        Shift Out: <span class="font-mono">{{ formatTime12h(emp.shift_out_time) }}</span>
                                    </div>
                                    <span
                                        v-if="emp.out_status === 'early_out' && emp.early_out_minutes > 0"
                                        class="mt-1 inline-block px-1.5 py-0.5 rounded bg-rose-100 text-rose-700 text-[10px] font-bold"
                                    >
                                        Early Out (-{{ formatMinutesShort(emp.early_out_minutes) }})
                                    </span>
                                    <span
                                        v-else-if="emp.out_status === 'overtime' && emp.overtime_minutes > 0"
                                        class="mt-1 inline-block px-1.5 py-0.5 rounded bg-indigo-100 text-indigo-700 text-[10px] font-bold"
                                    >
                                        Overtime (+{{ formatMinutesShort(emp.overtime_minutes) }})
                                    </span>
                                </td>

                                <td class="p-4 text-sm text-gray-600">
                                    <div v-if="emp.ip_address" class="text-xs font-mono text-gray-500 mb-1">
                                        IP: <span class="text-gray-800 font-semibold">{{ emp.ip_address }}</span>
                                    </div>
                                    <div v-if="emp.late_reason" class="text-xs text-amber-800 bg-amber-50 p-1.5 rounded-lg border border-amber-200">
                                        <span class="font-bold">{{ emp.status === 'leave' ? 'Type:' : 'Reason:' }}</span> {{ emp.late_reason }}
                                    </div>
                                    <span v-else class="text-xs text-gray-400 italic">--</span>
                                </td>

                                <td class="p-4 text-right space-x-2 whitespace-nowrap">
                                    <button
                                        v-if="emp.status === 'late' && !emp.is_late_approved && emp.attendance_id"
                                        @click="approveLate(emp.attendance_id)"
                                        class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-lg shadow-sm transition"
                                    >
                                        Approve
                                    </button>

                                    <Link :href="route('employees.show', emp.id)" class="text-blue-600 hover:underline text-xs font-bold">
                                        Details
                                    </Link>
                                </td>
                            </tr>
                            <tr v-if="filteredAttendanceList.length === 0">
                                <td colspan="7" class="p-10 text-center text-gray-500 text-sm">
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
        confirmButtonColor: '#059669',
    });
    if (confirmed) {
        router.post(route('attendance.approve-late', attendanceId), {}, {
            preserveScroll: true,
            onSuccess: () => swalSuccess('Late arrival approved successfully!'),
        });
    }
};
</script>

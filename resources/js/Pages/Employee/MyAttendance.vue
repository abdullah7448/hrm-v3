<template>
    <AdminLayout>
        <template #header>
            My Attendance History
        </template>

        <div class="space-y-6">

            <!-- Hero Header & Month Navigator -->
            <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-blue-900 p-6 sm:p-7 text-white shadow-xl border border-indigo-800/40">
                <div class="pointer-events-none absolute -top-20 -right-16 w-64 h-64 rounded-full bg-blue-500/20 blur-3xl"></div>
                <div class="pointer-events-none absolute -bottom-24 -left-16 w-64 h-64 rounded-full bg-indigo-500/20 blur-3xl"></div>

                <div class="relative z-10 flex flex-col lg:flex-row items-center justify-between gap-6">
                    <!-- Left: Employee Identity -->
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
                            <div class="flex flex-wrap items-center gap-2 mb-1">
                                <span v-if="$page.props.auth?.user?.emp_id" class="px-2.5 py-0.5 rounded-full bg-blue-500/25 border border-blue-400/30 text-blue-200 text-xs font-mono font-bold">
                                    {{ $page.props.auth.user.emp_id }}
                                </span>
                                <span class="px-2.5 py-0.5 rounded-full bg-emerald-500/20 border border-emerald-400/30 text-emerald-200 text-xs font-bold">
                                    {{ employeeShift?.name || (($page.props.auth?.user?.shift_type || 'morning') + ' Shift') }}
                                    <span v-if="employeeShift?.in_time && employeeShift?.out_time" class="font-mono text-emerald-100/90 ml-1">
                                        ({{ formatTime12h(employeeShift.in_time) }} – {{ formatTime12h(employeeShift.out_time) }})
                                    </span>
                                </span>
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-400/20 border border-emerald-300/30 text-emerald-100 text-[11px] font-bold">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-300 animate-ping"></span>
                                    Live Sync
                                </span>
                            </div>
                            <h2 class="text-xl sm:text-2xl font-black tracking-tight text-white">
                                {{ summary.month_name || 'Attendance Log' }}
                            </h2>
                            <p class="text-xs text-blue-200 mt-0.5">
                                {{ $page.props.auth?.user?.name }}
                                <span v-if="$page.props.auth?.user?.designation"> · {{ $page.props.auth.user.designation }}</span>
                                <span v-if="summary.total_working_minutes"> · Logged {{ formatDuration(summary.total_working_minutes) }}</span>
                            </p>
                        </div>
                    </div>

                    <!-- Right: Month Picker & Navigation Controls -->
                    <div class="flex flex-wrap items-center justify-center gap-2 bg-white/10 backdrop-blur-md border border-white/15 p-2 rounded-2xl">
                        <button
                            type="button"
                            @click="stepMonth(-1)"
                            class="p-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-white transition"
                            title="Previous Month"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                        </button>

                        <input
                            type="month"
                            v-model="selectedMonthYear"
                            @change="applyFilter"
                            class="bg-white/95 text-slate-900 border-0 rounded-xl text-sm font-semibold px-3.5 py-2 focus:ring-2 focus:ring-blue-400 shadow-sm"
                        >

                        <button
                            type="button"
                            @click="stepMonth(1)"
                            class="p-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-white transition"
                            title="Next Month"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                        </button>

                        <button
                            type="button"
                            @click="applyFilter"
                            class="px-4 py-2 bg-blue-500 hover:bg-blue-400 text-white text-xs font-extrabold rounded-xl shadow transition flex items-center gap-1.5"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"></path></svg>
                            Filter
                        </button>
                    </div>
                </div>
            </div>

            <!-- 5 KPI Summary Cards -->
            <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-5 gap-4">
                <!-- Attendance Rate -->
                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow-md transition">
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-xs font-bold text-gray-500 uppercase tracking-wider">Attendance</span>
                        <div class="p-2 bg-indigo-50 text-indigo-600 rounded-xl">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>
                        </div>
                    </div>
                    <h4 class="text-3xl font-black text-indigo-600">{{ attendanceRate }}%</h4>
                    <div class="w-full h-1.5 bg-gray-100 rounded-full mt-3 overflow-hidden">
                        <div class="h-full bg-indigo-600 rounded-full transition-all duration-500" :style="{ width: `${Math.min(100, attendanceRate)}%` }"></div>
                    </div>
                </div>

                <!-- Present -->
                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow-md transition">
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-xs font-bold text-gray-500 uppercase tracking-wider">Present</span>
                        <div class="p-2 bg-emerald-50 text-emerald-600 rounded-xl">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        </div>
                    </div>
                    <h4 class="text-3xl font-black text-emerald-600">{{ summary.present || 0 }}</h4>
                    <p class="text-xs text-gray-400 mt-1">On-time check-ins</p>
                </div>

                <!-- Late -->
                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow-md transition">
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-xs font-bold text-gray-500 uppercase tracking-wider">Late</span>
                        <div class="p-2 bg-amber-50 text-amber-600 rounded-xl">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        </div>
                    </div>
                    <h4 class="text-3xl font-black text-amber-500">{{ summary.late || 0 }}</h4>
                    <p class="text-xs text-gray-400 mt-1">{{ unapprovedLateCount ? `${unapprovedLateCount} awaiting approval` : 'No pending lates' }}</p>
                </div>

                <!-- Absent -->
                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow-md transition">
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-xs font-bold text-gray-500 uppercase tracking-wider">Absent</span>
                        <div class="p-2 bg-rose-50 text-rose-600 rounded-xl">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        </div>
                    </div>
                    <h4 class="text-3xl font-black text-rose-600">{{ summary.absent || 0 }}</h4>
                    <p class="text-xs text-gray-400 mt-1">Out of {{ summary.total_days || 0 }} days</p>
                </div>

                <!-- On Leave -->
                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow-md transition col-span-2 md:col-span-1">
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-xs font-bold text-gray-500 uppercase tracking-wider">On Leave</span>
                        <div class="p-2 bg-sky-50 text-sky-600 rounded-xl">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                        </div>
                    </div>
                    <h4 class="text-3xl font-black text-sky-600">{{ summary.leave || 0 }}</h4>
                    <p class="text-xs text-gray-400 mt-1">Approved leave days</p>
                </div>
            </div>

            <!-- Detailed Attendance Table Card -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <!-- Table Header + Status Filter Tabs -->
                <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/70 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                    <h3 class="font-bold text-gray-800 flex items-center gap-2.5">
                        <span class="p-2 bg-blue-100 text-blue-600 rounded-xl">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                        </span>
                        <span>
                            Detailed Log:
                            <span class="text-blue-600">{{ summary.month_name }}</span>
                        </span>
                    </h3>

                    <!-- Status Filter Pills -->
                    <div class="flex flex-wrap items-center gap-1.5">
                        <button
                            v-for="tab in statusTabs"
                            :key="tab.value"
                            type="button"
                            @click="activeStatusFilter = tab.value"
                            :class="activeStatusFilter === tab.value
                                ? 'bg-slate-900 text-white shadow-sm'
                                : 'bg-white text-gray-600 hover:bg-gray-100 border border-gray-200'"
                            class="px-3 py-1.5 rounded-xl text-xs font-bold transition flex items-center gap-1.5"
                        >
                            <span>{{ tab.label }}</span>
                            <span
                                :class="activeStatusFilter === tab.value ? 'bg-white/20 text-white' : 'bg-gray-100 text-gray-500'"
                                class="px-1.5 py-0.5 rounded-md text-[10px]"
                            >
                                {{ tab.count }}
                            </span>
                        </button>
                    </div>
                </div>

                <!-- Table Body -->
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead class="bg-white border-b border-gray-100 text-gray-500 text-xs uppercase tracking-wider">
                            <tr>
                                <th class="px-6 py-4 font-semibold">Date</th>
                                <th class="px-6 py-4 font-semibold">Check In</th>
                                <th class="px-6 py-4 font-semibold">Check Out</th>
                                <th class="px-6 py-4 font-semibold">Duration</th>
                                <th class="px-6 py-4 font-semibold text-center">Status</th>
                                <th class="px-6 py-4 font-semibold">Late Reason / Note</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-sm">
                            <tr
                                v-for="att in filteredAttendances"
                                :key="att.date"
                                :class="isToday(att.date) ? 'bg-blue-50/40' : 'hover:bg-slate-50/80'"
                                class="transition-colors"
                            >
                                <!-- Date -->
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center gap-2.5">
                                        <div
                                            class="w-10 h-10 rounded-xl flex flex-col items-center justify-center font-bold border shrink-0"
                                            :class="isToday(att.date)
                                                ? 'bg-blue-600 text-white border-blue-600'
                                                : 'bg-slate-50 text-slate-700 border-slate-200'"
                                        >
                                            <span class="text-[10px] uppercase leading-none opacity-75">{{ formatWeekday(att.date) }}</span>
                                            <span class="text-sm leading-tight mt-0.5">{{ formatDayNumber(att.date) }}</span>
                                        </div>
                                        <div>
                                            <div class="font-bold text-gray-900 flex items-center gap-1.5">
                                                <span>{{ formatShortDate(att.date) }}</span>
                                                <span v-if="isToday(att.date)" class="px-2 py-0.5 bg-blue-100 text-blue-700 text-[10px] font-extrabold rounded-full uppercase">Today</span>
                                            </div>
                                            <div class="text-xs text-gray-400 font-mono">{{ att.date }}</div>
                                        </div>
                                    </div>
                                </td>

                                <!-- Check In -->
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div v-if="att.check_in">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 font-mono text-xs font-bold border border-emerald-100">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            {{ formatTime12h(att.check_in) }}
                                        </span>
                                        <span v-if="att.late_minutes > 0" class="block mt-1 text-[10px] font-bold text-amber-700">
                                            +{{ formatMinutesShort(att.late_minutes) }} late
                                        </span>
                                    </div>
                                    <span v-else class="text-gray-300 font-mono text-xs">--:--</span>
                                </td>

                                <!-- Check Out -->
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div v-if="att.check_out">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 font-mono text-xs font-bold border border-slate-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-slate-500"></span>
                                            {{ formatTime12h(att.check_out) }}
                                        </span>
                                        <span v-if="att.out_status === 'early_out' && att.early_out_minutes > 0" class="block mt-1 text-[10px] font-bold text-rose-600">
                                            Early Out (-{{ formatMinutesShort(att.early_out_minutes) }})
                                        </span>
                                        <span v-else-if="att.out_status === 'overtime' && att.overtime_minutes > 0" class="block mt-1 text-[10px] font-bold text-indigo-600">
                                            Overtime (+{{ formatMinutesShort(att.overtime_minutes) }})
                                        </span>
                                    </div>
                                    <span v-else-if="att.check_in && isToday(att.date)" class="text-xs font-semibold text-blue-600">Active shift</span>
                                    <span v-else class="text-gray-300 font-mono text-xs">--:--</span>
                                </td>

                                <!-- Working Hours -->
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span v-if="att.working_minutes" class="text-xs font-bold text-indigo-700 bg-indigo-50 px-2.5 py-1 rounded-lg">
                                        {{ formatDuration(att.working_minutes) }}
                                    </span>
                                    <span v-else class="text-gray-300 text-xs">--</span>
                                </td>

                                <!-- Status -->
                                <td class="px-6 py-4 text-center whitespace-nowrap">
                                    <span v-if="att.status === 'present'" class="px-3 py-1 bg-emerald-100 text-emerald-700 text-xs font-bold rounded-full">
                                        Present
                                    </span>
                                    <span v-else-if="att.status === 'late'" class="px-3 py-1 bg-amber-100 text-amber-700 text-xs font-bold rounded-full">
                                        Late
                                    </span>
                                    <span v-else-if="att.status === 'absent'" class="px-3 py-1 bg-rose-100 text-rose-700 text-xs font-bold rounded-full">
                                        Absent
                                    </span>
                                    <span v-else-if="att.status === 'leave'" class="px-3 py-1 bg-sky-100 text-sky-700 text-xs font-bold rounded-full">
                                        {{ att.leave_type || 'Leave' }}
                                    </span>
                                    <span v-else class="px-3 py-1 bg-gray-100 text-gray-600 text-xs font-bold rounded-full capitalize">
                                        {{ att.status }}
                                    </span>
                                </td>

                                <!-- Late Reason / Note -->
                                <td class="px-6 py-4">
                                    <div v-if="att.late_reason" class="flex flex-wrap items-center gap-2">
                                        <span class="text-gray-800 text-xs font-medium italic bg-gray-50 px-3 py-1.5 rounded-lg border border-gray-100">
                                            "{{ att.late_reason }}"
                                        </span>
                                        <span v-if="att.is_late_approved" class="text-[11px] bg-emerald-100 text-emerald-700 px-2.5 py-0.5 rounded-full font-bold">
                                            Approved
                                        </span>
                                        <span v-else class="text-[11px] bg-amber-100 text-amber-700 px-2.5 py-0.5 rounded-full font-bold">
                                            Pending Approval
                                        </span>
                                    </div>

                                    <button
                                        v-else-if="att.status === 'late' && att.id"
                                        @click="openReasonModal(att)"
                                        class="px-3.5 py-1.5 bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold rounded-xl shadow-sm transition inline-flex items-center gap-1.5"
                                    >
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                        Add Reason
                                    </button>

                                    <span v-else class="text-gray-300 text-xs">--</span>
                                </td>
                            </tr>

                            <tr v-if="filteredAttendances.length === 0">
                                <td colspan="6" class="p-12 text-center text-gray-500 text-sm">
                                    <div class="flex flex-col items-center justify-center">
                                        <div class="w-14 h-14 rounded-2xl bg-gray-100 text-gray-400 flex items-center justify-center mb-3">
                                            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                        </div>
                                        <p class="font-bold text-gray-700">No records found</p>
                                        <p class="text-xs text-gray-400 mt-1">
                                            No {{ activeStatusFilter === 'all' ? '' : activeStatusFilter + ' ' }}attendance entries for {{ summary.month_name }}.
                                        </p>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>

        <!-- Reason Submit Modal -->
        <div v-if="showModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center z-50 p-4" @click.self="showModal = false">
            <div class="bg-white rounded-2xl shadow-2xl border border-gray-100 w-full max-w-md overflow-hidden">
                <div class="px-6 py-4 bg-amber-50 border-b border-amber-100 flex items-center justify-between">
                    <div class="flex items-center gap-2.5 text-amber-700">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        <div>
                            <h3 class="text-base font-extrabold text-gray-900">Provide Late Reason</h3>
                            <p class="text-xs text-amber-700 font-medium">{{ formatShortDate(selectedAttendance?.date) }}</p>
                        </div>
                    </div>
                    <button @click="showModal = false" class="text-gray-400 hover:text-gray-700 p-1">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>

                <div class="p-6 space-y-4">
                    <p class="text-xs text-gray-600">
                        Explain why you arrived late so management can review and waive any penalty.
                    </p>

                    <div>
                        <textarea
                            v-model="form.late_reason"
                            rows="4"
                            class="w-full border-gray-300 rounded-xl text-sm focus:ring-blue-500 focus:border-blue-500 shadow-sm"
                            placeholder="E.g., Heavy traffic congestion, medical emergency..."
                        ></textarea>
                        <p v-if="form.errors.late_reason" class="text-red-500 text-xs mt-1">{{ form.errors.late_reason }}</p>
                    </div>

                    <div class="flex justify-end gap-2.5 pt-2">
                        <button
                            type="button"
                            @click="showModal = false"
                            class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-bold rounded-xl transition"
                        >
                            Cancel
                        </button>
                        <button
                            type="button"
                            @click="submitReason"
                            :disabled="form.processing"
                            class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold rounded-xl shadow-sm transition disabled:opacity-50"
                        >
                            {{ form.processing ? 'Submitting...' : 'Submit Reason' }}
                        </button>
                    </div>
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

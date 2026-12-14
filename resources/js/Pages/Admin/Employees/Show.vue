<template>
    <AdminLayout>
        <template #header>
            Employee profile
        </template>

        <div class="max-w-6xl mx-auto space-y-5">
            <Link :href="route('employees.index')" class="inline-flex items-center gap-1.5 text-sm text-gray-500 hover:text-gray-900">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                Back to employees
            </Link>

            <!-- Profile header -->
            <div class="card">
                <div class="card-body flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="flex items-center gap-4 min-w-0">
                        <span class="avatar h-14 w-14 text-lg uppercase">
                            <img
                                v-if="employee.photo"
                                :src="`/storage/${employee.photo}`"
                                :alt="employee.name"
                                class="h-full w-full object-cover"
                            />
                            <span v-else>{{ employee.name.charAt(0) }}</span>
                        </span>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h1 class="page-title truncate">{{ employee.name }}</h1>
                                <span v-if="employee.employment_status === 'fired'" class="badge badge-red">Fired</span>
                                <span v-else-if="employee.employment_status === 'resigned'" class="badge badge-yellow">Resigned</span>
                                <span v-else-if="employee.is_active === false || employee.is_active === 0" class="badge badge-gray">Inactive</span>
                                <span v-else class="badge badge-green">Active</span>
                            </div>
                            <p class="page-subtitle mt-0.5">
                                {{ employee.designation || candidateData?.position || 'Employee' }}
                                <template v-if="employee.department"> · {{ employee.department }}</template>
                            </p>
                        </div>
                    </div>
                    <div class="flex gap-2 shrink-0">
                        <Link :href="route('employees.edit', employee.id)" class="btn btn-secondary">Edit</Link>
                        <!-- Hidden for company admins -->
                        <button
                            v-if="!employee.is_admin"
                            type="button"
                            @click="confirmTerminate(employee)"
                            class="btn btn-danger-ghost"
                        >
                            Delete
                        </button>
                    </div>
                </div>

                <!-- Key facts -->
                <dl class="grid grid-cols-2 md:grid-cols-4 gap-x-6 gap-y-3 px-5 py-4 border-t border-gray-200 text-sm">
                    <div class="min-w-0">
                        <dt class="text-xs text-gray-500">Email</dt>
                        <dd class="mt-0.5 text-gray-900 truncate">{{ employee.email }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-gray-500">Phone</dt>
                        <dd class="mt-0.5 text-gray-900">{{ employee.phone || candidateData?.phone || 'Not provided' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-gray-500">Joined</dt>
                        <dd class="mt-0.5 text-gray-900">{{ formatDate(employee.joining_date) }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-gray-500">Biometric ID</dt>
                        <dd class="mt-0.5 text-gray-900 font-mono tabular-nums">{{ employee.tipsoi_identifier || '—' }}</dd>
                    </div>
                </dl>

                <!-- Today's attendance -->
                <button
                    v-if="todayAttendance"
                    type="button"
                    @click="activeTab = 'attendance'"
                    class="w-full text-left flex flex-wrap items-center gap-x-5 gap-y-2 px-5 py-3 border-t border-gray-200 bg-gray-50/60 rounded-b-lg hover:bg-gray-50 text-sm"
                >
                    <span class="flex items-center gap-2 text-xs text-gray-500">
                        <span class="dot text-emerald-500"></span>
                        Today
                    </span>
                    <span v-if="todayAttendance.status === 'present'" class="badge badge-green">Present</span>
                    <span v-else-if="todayAttendance.status === 'late'" class="badge badge-yellow">Late</span>
                    <span v-else-if="todayAttendance.status === 'leave'" class="badge badge-sky">{{ todayAttendance.leave_type || 'On leave' }}</span>
                    <span v-else class="badge badge-red">Absent</span>
                    <span v-if="todayAttendance.punch_type" class="badge badge-gray capitalize">{{ todayAttendance.punch_type }}</span>

                    <span class="tabular-nums text-gray-500">
                        In <span class="text-gray-900">{{ formatTime12h(todayAttendance.check_in) }}</span>
                        <span v-if="todayAttendance.late_minutes > 0" class="text-amber-700"> (+{{ formatMinutesShort(todayAttendance.late_minutes) }} late)</span>
                    </span>
                    <span class="tabular-nums text-gray-500">
                        Out <span class="text-gray-900">{{ formatTime12h(todayAttendance.check_out) }}</span>
                        <span v-if="todayAttendance.out_status === 'early_out' && todayAttendance.early_out_minutes > 0" class="text-red-600"> (early out -{{ formatMinutesShort(todayAttendance.early_out_minutes) }})</span>
                        <span v-else-if="todayAttendance.out_status === 'overtime' && todayAttendance.overtime_minutes > 0" class="text-brand-700"> (overtime +{{ formatMinutesShort(todayAttendance.overtime_minutes) }})</span>
                    </span>
                    <span v-if="todayAttendance.working_minutes" class="tabular-nums text-gray-500">
                        Logged <span class="text-gray-900">{{ formatDuration(todayAttendance.working_minutes) }}</span>
                    </span>
                    <span v-if="employeeShift" class="tabular-nums text-gray-500 sm:ml-auto">
                        {{ employeeShift.name }} · {{ formatTime12h(employeeShift.in_time) }} – {{ formatTime12h(employeeShift.out_time) }}
                    </span>
                </button>
            </div>

            <!-- Tabs -->
            <div class="card">
                <nav class="tabs px-3 overflow-x-auto custom-scrollbar" aria-label="Tabs">
                    <button
                        v-for="tab in tabs"
                        :key="tab.id"
                        type="button"
                        @click="activeTab = tab.id"
                        :class="['tab whitespace-nowrap', activeTab === tab.id ? 'tab-active' : '']"
                    >
                        {{ tab.name }}
                    </button>
                </nav>

                <!-- TAB 1: Personal info, IQ assessment, salary setup -->
                <div v-show="activeTab === 'personal'" class="divide-y divide-gray-200">

                    <!-- Personal & job information -->
                    <section class="card-body">
                        <h3 class="section-title mb-4">Personal & job information</h3>
                        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-4 text-sm">
                            <div>
                                <dt class="text-xs text-gray-500">Full name</dt>
                                <dd class="mt-0.5 text-gray-900">{{ employee.name }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-gray-500">Date of joining</dt>
                                <dd class="mt-0.5 text-gray-900">{{ formatDate(employee.joining_date) }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-gray-500">Designation / role</dt>
                                <dd class="mt-0.5 text-gray-900">{{ employee.designation || candidateData?.position || 'Employee' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-gray-500">Department</dt>
                                <dd class="mt-0.5 text-gray-900">{{ employee.department || 'N/A' }}</dd>
                            </div>
                        </dl>
                    </section>

                    <!-- IQ test assessment (funnel Q&A vs manual PDF upload) -->
                    <section class="card-body">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                            <h3 class="section-title">IQ test assessment</h3>
                            <span v-if="hasFunnelIqData" class="badge badge-brand">Synced from recruitment funnel</span>
                            <span v-else class="badge badge-gray">Manual / direct entry</span>
                        </div>

                        <!-- Case A: from funnel, show IQ questions and answers -->
                        <ol v-if="hasFunnelIqData" class="max-h-96 overflow-y-auto custom-scrollbar rounded-md border border-gray-200 divide-y divide-gray-100">
                            <li
                                v-for="(item, index) in iqAnswersList"
                                :key="index"
                                class="px-4 py-3 text-sm"
                            >
                                <p class="text-gray-900 flex gap-2">
                                    <span class="text-gray-500 tabular-nums">Q{{ index + 1 }}.</span>
                                    <span v-html="safeHtml(item.question)"></span>
                                </p>
                                <p class="mt-1 text-gray-500">
                                    Answer: <span class="font-medium text-gray-900">{{ item.answer || 'Not answered' }}</span>
                                </p>
                            </li>
                        </ol>

                        <!-- Case B: manual employee, view / upload PDF -->
                        <div v-else class="rounded-md border border-gray-200">
                            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 px-4 py-3">
                                <div>
                                    <p class="text-sm font-medium text-gray-900">IQ test result sheet (PDF)</p>
                                    <p class="hint">
                                        {{ employee.iq_pdf_path ? 'IQ test PDF is uploaded and available to view.' : 'No funnel IQ data found. Upload a PDF result sheet for this employee.' }}
                                    </p>
                                </div>
                                <a
                                    v-if="employee.iq_pdf_path"
                                    :href="route('documents.employee', [employee.id, 'iq_pdf'])"
                                    target="_blank"
                                    class="btn btn-secondary btn-sm"
                                >
                                    View PDF
                                </a>
                            </div>

                            <!-- Upload / replace IQ PDF -->
                            <form @submit.prevent="submitIqPdf" class="flex flex-col sm:flex-row sm:items-center gap-3 px-4 py-3 border-t border-gray-200 bg-gray-50/60 rounded-b-md">
                                <input
                                    type="file"
                                    accept="application/pdf"
                                    @change="handleIqFileChange"
                                    class="block w-full text-sm text-gray-600 file:mr-3 file:h-8 file:rounded-md file:border file:border-gray-300 file:bg-white file:px-3 file:text-[13px] file:font-medium file:text-gray-700 hover:file:bg-gray-50"
                                />
                                <button
                                    type="submit"
                                    :disabled="iqPdfForm.processing || !iqPdfForm.iq_pdf"
                                    class="btn btn-primary btn-sm"
                                >
                                    {{ employee.iq_pdf_path ? 'Replace PDF' : 'Upload IQ PDF' }}
                                </button>
                            </form>
                        </div>
                    </section>

                    <!-- Admin salary & shift configuration -->
                    <section class="card-body">
                        <h3 class="section-title">Salary & shift</h3>
                        <p class="hint mb-4">Admin only.</p>

                        <form @submit.prevent="updateEmployeeProfile" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="label">Basic salary (BDT)</label>
                                <input
                                    type="number"
                                    v-model="profileForm.basic_salary"
                                    class="input"
                                    placeholder="e.g. 25000"
                                >
                            </div>
                            <div>
                                <div class="flex items-center justify-between">
                                    <label class="label">Assigned shift</label>
                                    <Link :href="route('shifts.index')" class="mb-1.5 text-xs font-medium text-brand-700 hover:underline">Manage shifts</Link>
                                </div>
                                <select
                                    v-if="shifts && shifts.length > 0"
                                    v-model="profileForm.shift_id"
                                    class="select"
                                >
                                    <option value="" disabled>Select shift</option>
                                    <option v-for="shift in shifts" :key="shift.id" :value="shift.id">
                                        {{ shift.name }} ({{ formatTime12h(shift.in_time) }} – {{ formatTime12h(shift.out_time) }})
                                    </option>
                                </select>
                                <select
                                    v-else
                                    v-model="profileForm.shift_type"
                                    class="select"
                                >
                                    <option value="morning">Morning shift (9:00 AM)</option>
                                    <option value="evening">Evening shift (2:00 PM)</option>
                                </select>
                            </div>
                            <div class="sm:col-span-2 flex justify-end">
                                <button
                                    type="submit"
                                    class="btn btn-primary"
                                    :disabled="profileForm.processing"
                                >
                                    Save changes
                                </button>
                            </div>
                        </form>
                    </section>
                </div>

                <!-- TAB 2: Documents -->
                <div v-show="activeTab === 'documents'" class="card-body">
                    <h3 class="section-title mb-4">Recruitment documents</h3>
                    <ul class="rounded-md border border-gray-200 divide-y divide-gray-200 text-sm">
                        <li class="flex items-center justify-between gap-3 px-4 py-3">
                            <span class="text-gray-900">National ID card</span>
                            <a v-if="employee.nid_path || candidateData?.nid_path" :href="employee.nid_path ? route('documents.employee', [employee.id, 'nid']) : route('documents.candidate', [candidateData.id, 'nid'])" target="_blank" class="btn btn-secondary btn-sm">View</a>
                            <span v-else class="badge badge-gray">Not uploaded</span>
                        </li>
                        <li class="flex items-center justify-between gap-3 px-4 py-3">
                            <span class="text-gray-900">Certificate / CV</span>
                            <a v-if="employee.certificate_path || candidateData?.certificate_path" :href="employee.certificate_path ? route('documents.employee', [employee.id, 'certificate']) : route('documents.candidate', [candidateData.id, 'certificate'])" target="_blank" class="btn btn-secondary btn-sm">View</a>
                            <span v-else class="badge badge-gray">Not uploaded</span>
                        </li>
                        <li class="flex items-center justify-between gap-3 px-4 py-3">
                            <span class="text-gray-900">Resume</span>
                            <a v-if="employee.resume_path || candidateData?.resume_path" :href="employee.resume_path ? route('documents.employee', [employee.id, 'resume']) : route('documents.candidate', [candidateData.id, 'resume'])" target="_blank" class="btn btn-secondary btn-sm">View</a>
                            <span v-else class="badge badge-gray">Not uploaded</span>
                        </li>
                        <li class="flex items-center justify-between gap-3 px-4 py-3">
                            <span class="text-gray-900">Deed paper</span>
                            <a v-if="employee.deed_paper_path" :href="route('documents.employee', [employee.id, 'deed_paper'])" target="_blank" class="btn btn-secondary btn-sm">View</a>
                            <span v-else class="badge badge-gray">Not uploaded</span>
                        </li>
                        <li v-if="candidateData?.portfolio" class="flex items-center justify-between gap-3 px-4 py-3">
                            <span class="text-gray-900 shrink-0">Portfolio</span>
                            <a :href="candidateData.portfolio" target="_blank" class="text-brand-700 hover:underline truncate">{{ candidateData.portfolio }}</a>
                        </li>
                    </ul>
                </div>

                <!-- TAB 3: Attendance -->
                <div v-show="activeTab === 'attendance'">
                    <div class="card-body">
                        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 mb-4">
                            <div class="flex items-center gap-3">
                                <h3 class="section-title">Attendance</h3>
                                <button
                                    type="button"
                                    @click="isLiveAttendanceSync = !isLiveAttendanceSync"
                                    :class="isLiveAttendanceSync ? 'badge-green' : 'badge-gray'"
                                    class="badge"
                                    title="Auto-updates every 5 seconds when employee punches on biometric machine"
                                >
                                    <span class="dot"></span>
                                    {{ isLiveAttendanceSync ? 'Live sync on' : 'Paused' }}
                                </button>
                            </div>

                            <!-- Month filter -->
                            <div class="flex items-center gap-2">
                                <input
                                    type="month"
                                    v-model="selectedMonthYear"
                                    class="input w-auto"
                                >
                                <button
                                    type="button"
                                    @click="applyFilter"
                                    class="btn btn-secondary"
                                >
                                    Filter
                                </button>
                            </div>
                        </div>

                        <!-- Summary -->
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                            <div class="stat">
                                <div class="stat-label">Present</div>
                                <div class="stat-value">{{ attSummary.present }}</div>
                            </div>
                            <div class="stat">
                                <div class="stat-label">Late</div>
                                <div class="stat-value" :class="attSummary.late > 0 ? 'text-amber-700' : ''">{{ attSummary.late }}</div>
                            </div>
                            <div class="stat">
                                <div class="stat-label">On leave</div>
                                <div class="stat-value">{{ attSummary.leave || 0 }}</div>
                            </div>
                            <div class="stat">
                                <div class="stat-label">Absent</div>
                                <div class="stat-value" :class="attSummary.absent > 0 ? 'text-red-600' : ''">{{ attSummary.absent }}</div>
                            </div>
                        </div>
                    </div>

                    <!-- Attendance table -->
                    <div class="table-wrap max-h-96 overflow-y-auto custom-scrollbar border-t border-gray-200">
                        <table class="data-table">
                            <thead class="sticky top-0 z-10">
                                <tr>
                                    <th>Date</th>
                                    <th>Check in</th>
                                    <th>Check out</th>
                                    <th>Hours / mode</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="att in attendances" :key="att.date">
                                    <td class="cell-primary whitespace-nowrap">{{ att.date }}</td>
                                    <td class="whitespace-nowrap tabular-nums">
                                        <div>{{ formatTime12h(att.check_in) }}</div>
                                        <div v-if="att.check_in && att.late_minutes > 0" class="text-xs text-amber-700">
                                            +{{ formatMinutesShort(att.late_minutes) }} late
                                        </div>
                                    </td>
                                    <td class="whitespace-nowrap tabular-nums">
                                        <div>{{ formatTime12h(att.check_out) }}</div>
                                        <div v-if="att.out_status === 'early_out' && att.early_out_minutes > 0" class="text-xs text-red-600">
                                            Early out (-{{ formatMinutesShort(att.early_out_minutes) }})
                                        </div>
                                        <div v-else-if="att.out_status === 'overtime' && att.overtime_minutes > 0" class="text-xs text-brand-700">
                                            Overtime (+{{ formatMinutesShort(att.overtime_minutes) }})
                                        </div>
                                    </td>
                                    <td class="whitespace-nowrap">
                                        <div class="flex items-center gap-2">
                                            <span v-if="att.working_minutes" class="tabular-nums text-gray-900">
                                                {{ formatDuration(att.working_minutes) }}
                                            </span>
                                            <span v-if="att.punch_type" class="badge badge-gray capitalize">
                                                {{ att.punch_type }}
                                            </span>
                                            <span v-if="!att.working_minutes && !att.punch_type" class="text-gray-400">—</span>
                                        </div>
                                    </td>
                                    <td class="whitespace-nowrap">
                                        <span v-if="att.status === 'present'" class="badge badge-green">Present</span>
                                        <span v-else-if="att.status === 'late'" class="badge badge-yellow">
                                            Late<template v-if="att.is_late_approved"> (approved)</template>
                                        </span>
                                        <span v-else-if="att.status === 'leave'" class="badge badge-sky">{{ att.leave_type || 'On leave' }}</span>
                                        <span v-else class="badge badge-red">Absent</span>
                                    </td>
                                </tr>
                                <tr v-if="attendances.length === 0">
                                    <td colspan="5" class="empty">
                                        No attendance records for {{ attSummary.month_name }}.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- TAB 4: Payroll & payslip (builder + variable trackers) -->
                <div v-show="activeTab === 'payroll'" class="card-body space-y-5">

                    <!-- Month filter & actions -->
                    <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-3">
                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <h3 class="section-title">Payslip — {{ payroll?.month_name }}</h3>
                                <span v-if="payroll?.is_saved" class="badge badge-green">
                                    Saved {{ payroll.updated_at_formatted }}
                                </span>
                                <span v-else class="badge badge-yellow">
                                    Not saved (auto-calculated)
                                </span>
                            </div>
                            <p class="hint">Pick a month to view or update its upsells, fines and advances.</p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 w-full lg:w-auto">
                            <input
                                type="month"
                                v-model="selectedMonthYear"
                                @change="applyFilter"
                                class="input w-auto"
                                aria-label="Month"
                            >
                            <button
                                @click="recalculateFromRules"
                                type="button"
                                class="btn btn-secondary"
                            >
                                Recalculate
                            </button>
                            <button
                                @click="printPaySlip"
                                type="button"
                                class="btn btn-secondary"
                            >
                                Print
                            </button>
                            <button
                                @click="savePayrollData"
                                type="button"
                                :disabled="payrollForm.processing"
                                class="btn btn-primary"
                            >
                                {{ payroll?.is_saved ? 'Update payslip' : 'Save payslip' }}
                            </button>
                        </div>
                    </div>

                    <!-- 1. Attendance & period split -->
                    <section class="rounded-md border border-gray-200">
                        <h4 class="section-title px-4 py-3 border-b border-gray-200">Attendance & period split <span class="font-normal text-gray-500">· {{ payroll?.month_name }}</span></h4>
                        <div class="p-4 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1">Day count (month days)</label>
                                <input type="number" v-model.number="payrollForm.day_count" @input="recalculateFromRules" class="input">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1">Active days (total)</label>
                                <input type="number" v-model.number="payrollForm.active_days" @input="recalculateFromRules" class="input font-medium">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1">Training days (3–10)</label>
                                <input type="number" v-model.number="payrollForm.training_days" @input="recalculateFromRules" class="input">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1">Internship days</label>
                                <input type="number" v-model.number="payrollForm.internship_days" @input="recalculateFromRules" class="input">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1">Internship rate (%)</label>
                                <input type="number" v-model.number="payrollForm.internship_percent" @input="recalculateFromRules" class="input" placeholder="60 - 80">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1">Leave days (allowed: 4)</label>
                                <input type="number" v-model.number="payrollForm.leave_days" @input="recalculateFromRules" class="input">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1">Leave days hold</label>
                                <input type="number" v-model.number="payrollForm.leave_days_hold" class="input">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1">Unapproved late</label>
                                <input type="number" v-model.number="payrollForm.late_days" @input="recalculateFromRules" class="input">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1">Absent days</label>
                                <input type="number" v-model.number="payrollForm.absent_days" class="input">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1">Payment address</label>
                                <input type="text" v-model="payrollForm.payment_address" class="input" placeholder="Cash / Bank / bKash">
                            </div>
                        </div>
                    </section>

                    <!-- 2. Salary, fixed bonuses & attendance fine -->
                    <section class="rounded-md border border-gray-200">
                        <h4 class="section-title px-4 py-3 border-b border-gray-200">Salary, bonuses & attendance fine <span class="font-normal text-gray-500">· BDT</span></h4>
                        <div class="p-4 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4">
                            <div>
                                <div class="flex justify-between items-center mb-1">
                                    <label class="block text-xs font-medium text-gray-600">Basic salary (profile)</label>
                                    <button type="button" @click="activeTab = 'personal'" class="text-xs font-medium text-brand-700 hover:underline">Edit</button>
                                </div>
                                <input type="number" :value="employee.basic_salary || 0" readonly class="input bg-gray-50 text-gray-500 cursor-not-allowed">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1">Received basic salary</label>
                                <input type="number" v-model.number="payrollForm.received_basic_salary" class="input font-medium">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1">Training payment (1k)</label>
                                <input type="number" v-model.number="payrollForm.training_payment" class="input">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1">Internship payment</label>
                                <input type="number" v-model.number="payrollForm.internship_payment" class="input">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1">Attendance bonus</label>
                                <input type="number" v-model.number="payrollForm.attendance_bonus" class="input">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1">Overtime (unused leave)</label>
                                <input type="number" v-model.number="payrollForm.overtime" class="input">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1">Eid bonus</label>
                                <input type="number" v-model.number="payrollForm.eid_bonus" class="input">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1">Baby care bonus</label>
                                <input type="number" v-model.number="payrollForm.baby_care_bonus" class="input">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1">Pre-payment (−)</label>
                                <input type="number" v-model.number="payrollForm.pre_payment" class="input">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1">Absent / late fine (auto, −)</label>
                                <input type="number" v-model.number="payrollForm.absent_fine" class="input">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1">Total up sale bonus (+)</label>
                                <input type="number" v-model.number="payrollForm.upsale_payment" class="input">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1">Total normal / mistake fine (−)</label>
                                <input type="number" v-model.number="payrollForm.normal_fine" class="input">
                            </div>
                        </div>
                    </section>

                    <!-- 3A. Up sale bonus tracker -->
                    <section class="rounded-md border border-gray-200">
                        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2 px-4 py-3 border-b border-gray-200">
                            <div>
                                <h4 class="section-title">Up sale bonus</h4>
                                <p class="hint">Add daily upsell commission/bonus throughout the month.</p>
                            </div>
                            <div class="text-sm text-gray-500">
                                Total <span class="font-semibold text-gray-900 tabular-nums">Tk {{ payrollForm.upsale_payment }}</span>
                            </div>
                        </div>

                        <ul v-if="payrollForm.upsale_logs && payrollForm.upsale_logs.length > 0" class="max-h-40 overflow-y-auto custom-scrollbar divide-y divide-gray-100 border-b border-gray-200">
                            <li
                                v-for="(item, index) in payrollForm.upsale_logs"
                                :key="index"
                                class="flex justify-between items-center gap-3 px-4 py-2 text-sm"
                            >
                                <div class="flex items-center gap-3 min-w-0">
                                    <span class="text-xs text-gray-400 tabular-nums">#{{ index + 1 }}</span>
                                    <span class="text-gray-900 tabular-nums">{{ item.date }}</span>
                                    <span class="text-gray-500 truncate">{{ item.note || 'Daily Up Sale Bonus' }}</span>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <span class="font-medium text-emerald-700 tabular-nums">+ Tk {{ item.amount }}</span>
                                    <button type="button" @click="removeUpsaleEntry(index)" class="btn btn-danger-ghost btn-xs">Remove</button>
                                </div>
                            </li>
                        </ul>

                        <div class="grid grid-cols-1 sm:grid-cols-4 gap-2 p-4">
                            <input type="date" v-model="newUpsale.date" class="input">
                            <input type="number" v-model.number="newUpsale.amount" placeholder="Amount (Tk)" class="input">
                            <input type="text" v-model="newUpsale.note" placeholder="Note (e.g. 5 orders upsell)" class="input">
                            <button type="button" @click="addUpsaleEntry" class="btn btn-secondary">
                                Add bonus
                            </button>
                        </div>
                    </section>

                    <!-- 3B. Normal / mistake fine tracker -->
                    <section class="rounded-md border border-gray-200">
                        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2 px-4 py-3 border-b border-gray-200">
                            <div>
                                <h4 class="section-title">Mistake fines</h4>
                                <p class="hint">Fines for work mistakes or rule violations (separate from attendance/late fine).</p>
                            </div>
                            <div class="text-sm text-gray-500">
                                Total <span class="font-semibold text-gray-900 tabular-nums">Tk {{ payrollForm.normal_fine }}</span>
                            </div>
                        </div>

                        <ul v-if="payrollForm.fine_logs && payrollForm.fine_logs.length > 0" class="max-h-40 overflow-y-auto custom-scrollbar divide-y divide-gray-100 border-b border-gray-200">
                            <li
                                v-for="(item, index) in payrollForm.fine_logs"
                                :key="index"
                                class="flex justify-between items-center gap-3 px-4 py-2 text-sm"
                            >
                                <div class="flex items-center gap-3 min-w-0">
                                    <span class="text-xs text-gray-400 tabular-nums">#{{ index + 1 }}</span>
                                    <span class="text-gray-900 tabular-nums">{{ item.date }}</span>
                                    <span class="text-gray-500 truncate">{{ item.note || 'Mistake Fine' }}</span>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <span class="font-medium text-red-600 tabular-nums">− Tk {{ item.amount }}</span>
                                    <button type="button" @click="removeFineEntry(index)" class="btn btn-danger-ghost btn-xs">Remove</button>
                                </div>
                            </li>
                        </ul>

                        <div class="grid grid-cols-1 sm:grid-cols-4 gap-2 p-4">
                            <input type="date" v-model="newFine.date" class="input">
                            <input type="number" v-model.number="newFine.amount" placeholder="Amount (Tk)" class="input">
                            <input type="text" v-model="newFine.note" placeholder="Reason (e.g. wrong order entry)" class="input">
                            <button type="button" @click="addFineEntry" class="btn btn-secondary">
                                Add fine
                            </button>
                        </div>
                    </section>

                    <!-- 3C. Advance salary tracker -->
                    <section class="rounded-md border border-gray-200">
                        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2 px-4 py-3 border-b border-gray-200">
                            <div>
                                <h4 class="section-title">Advance salary</h4>
                                <p class="hint">Add each advance installment taken during the month.</p>
                            </div>
                            <div class="text-sm text-gray-500">
                                Total <span class="font-semibold text-gray-900 tabular-nums">Tk {{ payrollForm.advance_salary }}</span>
                            </div>
                        </div>

                        <ul v-if="payrollForm.advance_logs && payrollForm.advance_logs.length > 0" class="max-h-40 overflow-y-auto custom-scrollbar divide-y divide-gray-100 border-b border-gray-200">
                            <li
                                v-for="(item, index) in payrollForm.advance_logs"
                                :key="index"
                                class="flex justify-between items-center gap-3 px-4 py-2 text-sm"
                            >
                                <div class="flex items-center gap-3 min-w-0">
                                    <span class="text-xs text-gray-400 tabular-nums">#{{ index + 1 }}</span>
                                    <span class="text-gray-900 tabular-nums">{{ item.date }}</span>
                                    <span class="text-gray-500 truncate">{{ item.note || 'Advance Salary' }}</span>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <span class="font-medium text-red-600 tabular-nums">− Tk {{ item.amount }}</span>
                                    <button type="button" @click="removeAdvanceEntry(index)" class="btn btn-danger-ghost btn-xs">Remove</button>
                                </div>
                            </li>
                        </ul>

                        <div class="grid grid-cols-1 sm:grid-cols-4 gap-2 p-4">
                            <input type="date" v-model="newAdvance.date" class="input">
                            <input type="number" v-model.number="newAdvance.amount" placeholder="Amount (Tk)" class="input">
                            <input type="text" v-model="newAdvance.note" placeholder="Note (e.g. 2nd installment)" class="input">
                            <button type="button" @click="addAdvanceEntry" class="btn btn-secondary">
                                Add advance
                            </button>
                        </div>
                    </section>

                    <!-- Printable payslip preview -->
                    <div>
                        <h4 class="section-title mb-2">Preview</h4>
                        <div class="overflow-x-auto rounded-md border border-gray-200 bg-gray-50 p-4">
                            <div id="printable-payslip" class="bg-white border border-gray-300 p-8 text-gray-900 max-w-4xl min-w-[640px] mx-auto">

                                <!-- Company header -->
                                <div class="flex justify-between items-start border-b-2 border-gray-800 pb-4 mb-6">
                                    <div>
                                        <h1 class="text-2xl font-bold tracking-tight text-gray-900 uppercase">{{ company?.name || employee.company?.name || 'Company' }}</h1>
                                        <p v-if="company?.domain" class="text-sm font-semibold text-gray-700 mt-1">{{ company.domain }}</p>
                                        <p v-if="company?.phone" class="text-xs text-gray-600">Phone: {{ company.phone }}</p>
                                        <p v-if="company?.email" class="text-xs text-gray-600">E-mail: {{ company.email }}</p>
                                    </div>
                                    <div class="text-right">
                                        <h2 class="text-xl font-bold text-gray-800 uppercase">Payslip</h2>
                                        <div class="mt-2 inline-block bg-gray-100 border border-gray-300 px-4 py-2 rounded">
                                            <p class="text-xs font-semibold text-gray-500">Net pay</p>
                                            <p class="text-lg font-bold text-gray-900 tabular-nums">Tk{{ computedNetPay.toLocaleString() }}</p>
                                        </div>
                                    </div>
                                </div>

                                <!-- Employee details -->
                                <div class="mb-6">
                                    <div class="bg-gray-800 text-white text-xs font-semibold uppercase px-3 py-1.5 mb-2">
                                        Employee Details
                                    </div>
                                    <div class="grid grid-cols-2 gap-6 text-xs">
                                        <table class="w-full border-collapse border border-gray-300">
                                            <tbody>
                                                <tr class="border-b border-gray-300">
                                                    <td class="p-2 font-semibold bg-gray-50 w-2/5 border-r border-gray-300">Employee Name:</td>
                                                    <td class="p-2 font-medium">{{ employee.name }}</td>
                                                </tr>
                                                <tr class="border-b border-gray-300">
                                                    <td class="p-2 font-semibold bg-gray-50 border-r border-gray-300">Employee ID:</td>
                                                    <td class="p-2">{{ employee.emp_id || `#EMP-${employee.id}` }}</td>
                                                </tr>
                                                <tr class="border-b border-gray-300">
                                                    <td class="p-2 font-semibold bg-gray-50 border-r border-gray-300">E-mail ID:</td>
                                                    <td class="p-2">{{ employee.email }}</td>
                                                </tr>
                                                <tr class="border-b border-gray-300">
                                                    <td class="p-2 font-semibold bg-gray-50 border-r border-gray-300">Contact No:</td>
                                                    <td class="p-2">{{ employee.phone || candidateData?.phone || '' }}</td>
                                                </tr>
                                                <tr>
                                                    <td class="p-2 font-semibold bg-gray-50 border-r border-gray-300">Payment Address:</td>
                                                    <td class="p-2 font-medium">{{ payrollForm.payment_address }}</td>
                                                </tr>
                                            </tbody>
                                        </table>

                                        <table class="w-full border-collapse border border-gray-300">
                                            <tbody>
                                                <tr class="border-b border-gray-300">
                                                    <td class="p-2 font-semibold bg-gray-50 w-2/5 border-r border-gray-300">Department:</td>
                                                    <td class="p-2 font-medium">{{ employee.department || 'LensLumino' }}</td>
                                                </tr>
                                                <tr class="border-b border-gray-300">
                                                    <td class="p-2 font-semibold bg-gray-50 border-r border-gray-300">Designation:</td>
                                                    <td class="p-2">{{ employee.designation || candidateData?.position || 'Executive' }}</td>
                                                </tr>
                                                <tr class="border-b border-gray-300">
                                                    <td class="p-2 font-semibold bg-gray-50 border-r border-gray-300">Salary Month:</td>
                                                    <td class="p-2 font-medium">{{ payroll?.month_only || payroll?.month_name }}</td>
                                                </tr>
                                                <tr>
                                                    <td class="p-2 font-semibold bg-gray-50 border-r border-gray-300">Basic Salary:</td>
                                                    <td class="p-2 font-semibold tabular-nums">{{ employee.basic_salary || 0 }}</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <!-- Breakdown & attendance side by side -->
                                <div class="grid grid-cols-12 gap-6 text-xs">

                                    <!-- Left: salary & deductions -->
                                    <div class="col-span-7">
                                        <table class="w-full border-collapse border border-gray-300 tabular-nums">
                                            <thead>
                                                <tr class="bg-gray-800 text-white uppercase">
                                                    <th class="p-2 text-left font-semibold border-r border-gray-600">DEDUCTIONS</th>
                                                    <th class="p-2 text-right font-semibold">AMOUNT</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr class="border-b border-gray-300">
                                                    <td class="p-2 border-r border-gray-300">Received Basic Salary</td>
                                                    <td class="p-2 text-right font-medium">Tk{{ payrollForm.received_basic_salary.toLocaleString() }}</td>
                                                </tr>
                                                <tr class="border-b border-gray-300">
                                                    <td class="p-2 border-r border-gray-300">Attendance Bonus</td>
                                                    <td class="p-2 text-right font-medium">Tk{{ payrollForm.attendance_bonus.toLocaleString() }}</td>
                                                </tr>
                                                <tr class="border-b border-gray-300">
                                                    <td class="p-2 border-r border-gray-300">Overtime</td>
                                                    <td class="p-2 text-right font-medium">Tk{{ payrollForm.overtime.toLocaleString() }}</td>
                                                </tr>
                                                <tr class="border-b border-gray-300">
                                                    <td class="p-2 border-r border-gray-300">Eid Bonus</td>
                                                    <td class="p-2 text-right font-medium">Tk{{ payrollForm.eid_bonus.toLocaleString() }}</td>
                                                </tr>
                                                <tr class="border-b border-gray-300">
                                                    <td class="p-2 border-r border-gray-300">Baby care Bonus</td>
                                                    <td class="p-2 text-right font-medium">Tk{{ payrollForm.baby_care_bonus.toLocaleString() }}</td>
                                                </tr>
                                                <tr class="border-b border-gray-300">
                                                    <td class="p-2 border-r border-gray-300">Pre-Payment</td>
                                                    <td class="p-2 text-right font-medium">Tk{{ payrollForm.pre_payment.toLocaleString() }}</td>
                                                </tr>
                                                <tr class="border-b border-gray-300">
                                                    <td class="p-2 border-r border-gray-300">Up Sale Payment</td>
                                                    <td class="p-2 text-right font-medium">Tk{{ payrollForm.upsale_payment.toLocaleString() }}</td>
                                                </tr>
                                                <tr class="border-b border-gray-300">
                                                    <td class="p-2 border-r border-gray-300">Training Payment</td>
                                                    <td class="p-2 text-right font-medium">Tk{{ payrollForm.training_payment.toLocaleString() }}</td>
                                                </tr>
                                                <tr class="border-b border-gray-300">
                                                    <td class="p-2 border-r border-gray-300">Internship Payment</td>
                                                    <td class="p-2 text-right font-medium">Tk{{ payrollForm.internship_payment.toLocaleString() }}</td>
                                                </tr>
                                                <tr class="border-b border-gray-300">
                                                    <td class="p-2 border-r border-gray-300">Absent Fine</td>
                                                    <td class="p-2 text-right font-medium text-red-600">Tk{{ payrollForm.absent_fine.toLocaleString() }}</td>
                                                </tr>
                                                <tr class="border-b border-gray-300">
                                                    <td class="p-2 border-r border-gray-300">Normal Fine</td>
                                                    <td class="p-2 text-right font-medium text-red-600">Tk{{ payrollForm.normal_fine.toLocaleString() }}</td>
                                                </tr>
                                                <tr class="border-b border-gray-300">
                                                    <td class="p-2 border-r border-gray-300">Advance Salary</td>
                                                    <td class="p-2 text-right font-medium text-red-600">Tk{{ payrollForm.advance_salary.toLocaleString() }}</td>
                                                </tr>
                                                <tr class="bg-gray-100 font-bold text-sm">
                                                    <td class="p-2.5 border-r border-gray-300">To Pay</td>
                                                    <td class="p-2.5 text-right">Tk{{ computedNetPay.toLocaleString() }}</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>

                                    <!-- Right: attendance quantities -->
                                    <div class="col-span-5">
                                        <table class="w-full border-collapse border border-gray-300 tabular-nums">
                                            <thead>
                                                <tr class="bg-gray-800 text-white uppercase">
                                                    <th class="p-2 text-left font-semibold border-r border-gray-600">Attendance</th>
                                                    <th class="p-2 text-right font-semibold">Quantity</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr class="border-b border-gray-300">
                                                    <td class="p-2 border-r border-gray-300">Active Days</td>
                                                    <td class="p-2 text-right font-semibold">{{ payrollForm.active_days }}</td>
                                                </tr>
                                                <tr class="border-b border-gray-300">
                                                    <td class="p-2 border-r border-gray-300">Late Days</td>
                                                    <td class="p-2 text-right font-semibold">{{ payrollForm.late_days }}</td>
                                                </tr>
                                                <tr class="border-b border-gray-300">
                                                    <td class="p-2 border-r border-gray-300">Leave Days</td>
                                                    <td class="p-2 text-right font-semibold">{{ payrollForm.leave_days }}</td>
                                                </tr>
                                                <tr class="border-b border-gray-300">
                                                    <td class="p-2 border-r border-gray-300">Leave Days Hold</td>
                                                    <td class="p-2 text-right font-semibold">{{ payrollForm.leave_days_hold }}</td>
                                                </tr>
                                                <tr class="border-b border-gray-300">
                                                    <td class="p-2 border-r border-gray-300">Absent</td>
                                                    <td class="p-2 text-right font-semibold">{{ payrollForm.absent_days }}</td>
                                                </tr>
                                                <tr>
                                                    <td class="p-2 border-r border-gray-300">Day Count</td>
                                                    <td class="p-2 text-right font-semibold">{{ payrollForm.day_count }}</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <!-- Signatures -->
                                <div class="mt-16 pt-6 flex justify-between items-center text-xs font-medium text-gray-700">
                                    <div class="border-t border-gray-400 pt-2 w-44 text-center">
                                        Employee Signature:
                                    </div>
                                    <div class="border-t border-gray-400 pt-2 w-44 text-center">
                                        Employer Signature:
                                    </div>
                                </div>

                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </AdminLayout>
</template>

<script setup>
import { safeHtml } from '@/utils/safeHtml';
import { ref, computed, watch, onMounted, onUnmounted } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { swalConfirm, swalSuccess, swalError, swalWarning } from '@/utils/swal';
import { formatTime12h, formatMinutesShort } from '@/utils/time';

const props = defineProps({
    employee: Object,
    employeeShift: { type: Object, default: null },
    shifts: { type: Array, default: () => [] },
    candidateData: Object,
    questions: { type: Array, default: () => [] },
    attendances: Array,
    attSummary: Object,
    todayAttendance: { type: Object, default: null },
    filterDate: String,
    payroll: Object,
    company: { type: Object, default: null },
});

// IQ Assessment Logic (Funnel Q&A vs Manual PDF Upload)
const iqAnswersList = computed(() => {
    if (!props.candidateData || !props.candidateData.assessment || !props.candidateData.assessment.answers) {
        return [];
    }

    let rawAnswers = props.candidateData.assessment.answers;
    let parsedAnswers = typeof rawAnswers === 'string' ? JSON.parse(rawAnswers) : rawAnswers;

    if (!parsedAnswers || Object.keys(parsedAnswers).length === 0) {
        return [];
    }

    const candidatePos = props.candidateData.position || props.employee?.designation;

    const filteredQuestions = (props.questions || []).filter(q => {
        return q.category === 'iq' && (q.is_global || q.department === 'All' || q.department === candidatePos);
    });

    return filteredQuestions.map(q => ({
        question: q.question_text || q.title || 'Unknown Question',
        answer: parsedAnswers ? parsedAnswers[q.id] : null
    }));
});

// ফানেল থেকে আসা ক্যান্ডিডেটের IQ উত্তর আছে কি না চেক করা
const hasFunnelIqData = computed(() => {
    return iqAnswersList.value.length > 0 && iqAnswersList.value.some(item => item.answer !== null && item.answer !== undefined);
});

// ম্যানুয়াল এমপ্লয়ির জন্য IQ PDF Upload Form
const iqPdfForm = useForm({
    iq_pdf: null,
});

const handleIqFileChange = (e) => {
    iqPdfForm.iq_pdf = e.target.files[0] || null;
};

const submitIqPdf = () => {
    if (!iqPdfForm.iq_pdf) {
        swalWarning('Please select a PDF file first.');
        return;
    }

    iqPdfForm.post(`/employees/${props.employee.id}/upload-iq-pdf`, {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            iqPdfForm.reset();
            swalSuccess('IQ Test Result PDF uploaded successfully!');
        },
        onError: (errors) => {
            console.error(errors);
            swalError('Failed to upload PDF. Make sure it is a valid PDF under 5MB.');
        }
    });
};

// 1. Profile Update Form State
const profileForm = useForm({
    name: props.employee.name || '',
    phone: props.employee.phone || '',
    basic_salary: props.employee.basic_salary || '',
    shift_id: props.employee.shift_id || props.employeeShift?.id || props.shifts?.[0]?.id || '',
    shift_type: props.employee.shift_type || 'morning',
});

const updateEmployeeProfile = () => {
    profileForm.put(`/employees/${props.employee.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            swalSuccess('Employee Profile, Salary & Shift Updated Successfully!');
            recalculateFromRules();
        },
        onError: (errors) => {
            console.error(errors);
            swalError('Failed to update. Please check the fields.');
        }
    });
};

// 2. Tab State Management
const activeTab = ref('personal');

const tabs = [
    { id: 'personal', name: 'Personal Info', icon: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />' },
    { id: 'documents', name: 'Documents', icon: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />' },
    { id: 'attendance', name: 'Attendance', icon: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />' },
    { id: 'payroll', name: 'Payroll', icon: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />' },
];

// 3. Terminate Logic
const confirmTerminate = async () => {
    const confirmed = await swalConfirm({
        title: 'Delete Permanently?',
        text: `Are you absolutely sure you want to terminate ${props.employee.name}? This action cannot be undone.`,
        confirmButtonText: 'Yes, Delete',
        icon: 'error',
        danger: true,
    });
    if (confirmed) {
        router.delete(`/employees/${props.employee.id}/terminate`);
    }
};

// 4. Date & Duration Formatter
const formatDate = (dateString) => {
    const options = { year: 'numeric', month: 'long', day: 'numeric' };
    return new Date(dateString).toLocaleDateString('en-US', options);
};

const formatDuration = (minutes) => {
    const m = Math.round(Number(minutes || 0));
    if (!m) return '--';
    const hrs = Math.floor(m / 60);
    const rem = m % 60;
    if (hrs && rem) return `${hrs}h ${rem}m`;
    if (hrs) return `${hrs}h`;
    return `${rem}m`;
};

// Live Biometric Attendance Auto-Sync (every 5 seconds)
const isLiveAttendanceSync = ref(true);
let attendanceSyncTimer = null;

onMounted(() => {
    attendanceSyncTimer = setInterval(() => {
        if (!isLiveAttendanceSync.value || document.hidden) return;
        const reloadProps = ['attendances', 'attSummary', 'todayAttendance'];
        if (!payrollForm.isDirty && !props.payroll?.is_saved) {
            reloadProps.push('payroll');
        }
        router.reload({
            only: reloadProps,
            preserveScroll: true,
            preserveState: true,
        });
    }, 5000);
});

onUnmounted(() => {
    if (attendanceSyncTimer) clearInterval(attendanceSyncTimer);
});

// 5. Month Filter Logic (Attendance & Payroll উভয় ট্যাবে কাজ করবে)
const selectedMonthYear = ref(props.filterDate);

const getDaysInMonth = (monthYearStr) => {
    if (monthYearStr && /^\d{4}-\d{2}$/.test(monthYearStr)) {
        const [y, m] = monthYearStr.split('-').map(Number);
        return new Date(y, m, 0).getDate();
    }
    const now = new Date();
    return new Date(now.getFullYear(), now.getMonth() + 1, 0).getDate();
};

const applyFilter = () => {
    router.get(`/employees/${props.employee.id}`, { 
        month_year: selectedMonthYear.value 
    }, {
        preserveState: true,
        preserveScroll: true
    });
};

// 6. Dynamic Payroll Form State
const payrollForm = useForm({
    month_year: props.payroll?.month_year || props.filterDate,
    day_count: props.payroll?.day_count ?? getDaysInMonth(props.filterDate),
    active_days: props.payroll?.active_days ?? 0,
    late_days: props.payroll?.late_days ?? 0,
    leave_days: props.payroll?.leave_days ?? 0,
    leave_days_hold: props.payroll?.leave_days_hold ?? 0,
    absent_days: props.payroll?.absent_days ?? 0,
    training_days: props.payroll?.training_days ?? 0,
    internship_days: props.payroll?.internship_days ?? 0,
    internship_percent: props.payroll?.internship_percent ?? 80,
    basic_salary: Number(props.employee?.basic_salary) || 0,
    received_basic_salary: props.payroll?.received_basic_salary ?? 0,
    attendance_bonus: props.payroll?.attendance_bonus ?? 0,
    overtime: props.payroll?.overtime ?? 0,
    eid_bonus: props.payroll?.eid_bonus ?? 0,
    baby_care_bonus: props.payroll?.baby_care_bonus ?? 0,
    upsale_payment: props.payroll?.upsale_payment ?? 0,
    training_payment: props.payroll?.training_payment ?? 0,
    internship_payment: props.payroll?.internship_payment ?? 0,
    pre_payment: props.payroll?.pre_payment ?? 0,
    absent_fine: props.payroll?.absent_fine ?? 0,
    normal_fine: props.payroll?.normal_fine ?? 0,
    advance_salary: props.payroll?.advance_salary ?? 0,
    upsale_logs: Array.isArray(props.payroll?.upsale_logs) ? [...props.payroll.upsale_logs] : [],
    fine_logs: Array.isArray(props.payroll?.fine_logs) ? [...props.payroll.fine_logs] : [],
    advance_logs: Array.isArray(props.payroll?.advance_logs) ? [...props.payroll.advance_logs] : [],
    payment_address: props.payroll?.payment_address || 'Cash',
    net_salary: props.payroll?.net_salary ?? 0,
});

// মাস ফিল্টার পরিবর্তন হলে ফর্মের ডাটা আপডেট হবে
watch(() => props.payroll, (newVal) => {
    if (newVal) {
        Object.keys(newVal).forEach(key => {
            if (key in payrollForm) {
                if (['upsale_logs', 'fine_logs', 'advance_logs'].includes(key)) {
                    payrollForm[key] = Array.isArray(newVal[key]) ? [...newVal[key]] : [];
                } else {
                    payrollForm[key] = newVal[key];
                }
            }
        });
        payrollForm.basic_salary = Number(props.employee?.basic_salary) || 0;
    }
}, { deep: true });

// Live Net Pay Calculation
const computedNetPay = computed(() => {
    const totalEarnings = 
        (Number(payrollForm.received_basic_salary) || 0) +
        (Number(payrollForm.attendance_bonus) || 0) +
        (Number(payrollForm.overtime) || 0) +
        (Number(payrollForm.eid_bonus) || 0) +
        (Number(payrollForm.baby_care_bonus) || 0) +
        (Number(payrollForm.upsale_payment) || 0) +
        (Number(payrollForm.training_payment) || 0) +
        (Number(payrollForm.internship_payment) || 0);

    const totalDeductions = 
        (Number(payrollForm.pre_payment) || 0) +
        (Number(payrollForm.absent_fine) || 0) +
        (Number(payrollForm.normal_fine) || 0) +
        (Number(payrollForm.advance_salary) || 0);

    return Math.max(0, Math.round(totalEarnings - totalDeductions));
});

// Save or Update Monthly Payslip
const savePayrollData = (showAlert = true) => {
    payrollForm.month_year = selectedMonthYear.value;
    payrollForm.basic_salary = Number(props.employee?.basic_salary) || 0;
    payrollForm.net_salary = computedNetPay.value;

    payrollForm.post(`/employees/${props.employee.id}/save-payroll`, {
        preserveScroll: true,
        onSuccess: () => {
            if (showAlert !== false) {
                swalSuccess(`Payslip for ${selectedMonthYear.value} saved & updated successfully!`);
            }
        },
        onError: (errors) => {
            console.error('Payroll Save Errors:', errors);
            swalError('Failed to save payslip. Please check the fields.');
        }
    });
};

// 3A. Variable Up Sale Bonus Tracker Logic
const newUpsale = ref({
    date: new Date().toISOString().slice(0, 10),
    amount: '',
    note: '',
});

const addUpsaleEntry = () => {
    const amount = Number(newUpsale.value.amount);
    if (!amount || amount <= 0) {
        swalWarning('Please enter a valid Up Sale bonus amount.');
        return;
    }
    payrollForm.upsale_logs.push({
        date: newUpsale.value.date || new Date().toISOString().slice(0, 10),
        amount: amount,
        note: newUpsale.value.note || `Upsell #${payrollForm.upsale_logs.length + 1}`,
    });
    payrollForm.upsale_payment = payrollForm.upsale_logs.reduce((sum, item) => sum + Number(item.amount), 0);
    newUpsale.value.amount = '';
    newUpsale.value.note = '';

    savePayrollData(false);
};

const removeUpsaleEntry = (index) => {
    payrollForm.upsale_logs.splice(index, 1);
    payrollForm.upsale_payment = payrollForm.upsale_logs.reduce((sum, item) => sum + Number(item.amount), 0);
    savePayrollData(false);
};

// 3B. Variable Normal / Mistake Fine Tracker Logic
const newFine = ref({
    date: new Date().toISOString().slice(0, 10),
    amount: '',
    note: '',
});

const addFineEntry = () => {
    const amount = Number(newFine.value.amount);
    if (!amount || amount <= 0) {
        swalWarning('Please enter a valid fine amount.');
        return;
    }
    payrollForm.fine_logs.push({
        date: newFine.value.date || new Date().toISOString().slice(0, 10),
        amount: amount,
        note: newFine.value.note || `Mistake Fine #${payrollForm.fine_logs.length + 1}`,
    });
    payrollForm.normal_fine = payrollForm.fine_logs.reduce((sum, item) => sum + Number(item.amount), 0);
    newFine.value.amount = '';
    newFine.value.note = '';

    savePayrollData(false);
};

const removeFineEntry = (index) => {
    payrollForm.fine_logs.splice(index, 1);
    payrollForm.normal_fine = payrollForm.fine_logs.reduce((sum, item) => sum + Number(item.amount), 0);
    savePayrollData(false);
};

// 3C. Multiple Advance Salary Tracker Logic
const newAdvance = ref({
    date: new Date().toISOString().slice(0, 10),
    amount: '',
    note: '',
});

const addAdvanceEntry = () => {
    const amount = Number(newAdvance.value.amount);
    if (!amount || amount <= 0) {
        swalWarning('Please enter a valid advance amount.');
        return;
    }
    payrollForm.advance_logs.push({
        date: newAdvance.value.date || new Date().toISOString().slice(0, 10),
        amount: amount,
        note: newAdvance.value.note || `Installment #${payrollForm.advance_logs.length + 1}`,
    });
    payrollForm.advance_salary = payrollForm.advance_logs.reduce((sum, item) => sum + Number(item.amount), 0);
    newAdvance.value.amount = '';
    newAdvance.value.note = '';

    savePayrollData(false);
};

const removeAdvanceEntry = (index) => {
    payrollForm.advance_logs.splice(index, 1);
    payrollForm.advance_salary = payrollForm.advance_logs.reduce((sum, item) => sum + Number(item.amount), 0);
    savePayrollData(false);
};

// Auto Recalculate Function (Dynamic 28/29/30/31 Calendar Days)
const recalculateFromRules = () => {
    const basic = Number(props.employee?.basic_salary) || 0;
    payrollForm.basic_salary = basic;

    const dayCount = Number(payrollForm.day_count) || getDaysInMonth(selectedMonthYear.value);
    const perDay = dayCount > 0 ? (basic / dayCount) : 0;

    const activeDays = Number(payrollForm.active_days) || 0;
    const trainingDays = Number(payrollForm.training_days) || 0;
    const internDays = Number(payrollForm.internship_days) || 0;
    const internPercent = Number(payrollForm.internship_percent) || 100;
    const leaveDays = Number(payrollForm.leave_days) || 0;
    const lateDays = Number(payrollForm.late_days) || 0;

    payrollForm.training_payment = trainingDays > 0 ? 1000 : 0;

    const internPerDay = perDay * (internPercent / 100);
    payrollForm.internship_payment = Math.floor(internDays * internPerDay + 0.0001);

    const regularDays = Math.max(0, activeDays - trainingDays - internDays);
    payrollForm.received_basic_salary = (regularDays >= dayCount && trainingDays === 0 && internDays === 0)
        ? Math.round(basic)
        : Math.floor(regularDays * perDay + 0.0001);

    const allowedLeaves = 4;
    const fullBonusDays = Math.max(1, dayCount - allowedLeaves);
    payrollForm.attendance_bonus = activeDays >= fullBonusDays 
        ? 2000 
        : Math.round((2000 / dayCount) * activeDays);

    const unusedLeaves = Math.max(0, allowedLeaves - leaveDays);
    payrollForm.overtime = activeDays >= 15 ? Math.floor(unusedLeaves * perDay + 0.0001) : 0;

    let latePenaltyDays = 0;
    if (lateDays > 3) {
        latePenaltyDays = Math.ceil((lateDays - 3) / 3);
    }
    const extraLeaves = Math.max(0, leaveDays - allowedLeaves);
    payrollForm.absent_fine = Math.round((latePenaltyDays + extraLeaves) * perDay);
};

// 7. Print Payslip Function
const printPaySlip = () => {
    const printContent = document.getElementById('printable-payslip').innerHTML;
    const originalContent = document.body.innerHTML;

    document.body.innerHTML = printContent;
    window.print();
    document.body.innerHTML = originalContent;
    window.location.reload();
};
</script>

<style scoped>
/* Custom Scrollbar for Tables & Tabs */
.custom-scrollbar::-webkit-scrollbar { width: 6px; height: 6px; }
.custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
.custom-scrollbar::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
.custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #94a3b8; }

/* Hide scrollbar for Tabs on mobile but keep functionality */
.no-scrollbar::-webkit-scrollbar { display: none; }
.no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }

</style>
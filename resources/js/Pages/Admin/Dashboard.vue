<template>
    <AdminLayout>
        <template #header>
            <span v-if="!isAdmin()">My workspace</span>
            <span v-else>Dashboard</span>
        </template>

        <!-- Admin dashboard (Super Admin global view / company view) -->
        <div v-if="isAdmin()" class="space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="page-title">
                        {{ $page.props.adminStats?.is_global_mode ? 'All companies' : 'Company overview' }}
                    </h1>
                    <p class="page-subtitle">
                        {{ new Date().toLocaleDateString('en-US', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' }) }}
                        <span v-if="$page.props.adminStats?.is_global_mode"> · Totals across every company</span>
                    </p>
                </div>
                <span v-if="$page.props.active_company_id" class="badge badge-brand">Client workspace</span>
            </div>

            <template v-if="$page.props.adminStats">
                <!-- Stats row -->
                <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                    <Link
                        v-if="$page.props.adminStats.is_global_mode"
                        :href="route('companies.index')"
                        class="stat block hover:border-gray-300 transition-colors"
                    >
                        <div class="stat-label">Companies</div>
                        <div class="stat-value">{{ $page.props.adminStats.total_companies }}</div>
                    </Link>
                    <div class="stat">
                        <div class="stat-label">Employees</div>
                        <div class="stat-value">{{ $page.props.adminStats.total_employees }}</div>
                    </div>
                    <div class="stat">
                        <div class="stat-label">Present today</div>
                        <div class="stat-value">{{ $page.props.adminStats.today_present }}</div>
                        <div class="stat-meta">On time</div>
                    </div>
                    <div class="stat">
                        <div class="stat-label">Late today</div>
                        <div class="stat-value" :class="$page.props.adminStats.today_late ? 'text-amber-600' : ''">{{ $page.props.adminStats.today_late }}</div>
                    </div>
                    <div v-if="!$page.props.adminStats.is_global_mode" class="stat">
                        <div class="stat-label">Absent today</div>
                        <div class="stat-value" :class="$page.props.adminStats.today_absent ? 'text-red-600' : ''">{{ $page.props.adminStats.today_absent }}</div>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
                    <!-- Today's attendance -->
                    <div class="card lg:col-span-2">
                        <div class="card-header">
                            <h2 class="section-title">Today's attendance</h2>
                            <Link
                                v-if="!$page.props.adminStats.is_global_mode"
                                :href="route('company.attendance.today')"
                                class="btn btn-ghost btn-sm"
                            >
                                View attendance
                            </Link>
                        </div>
                        <div class="card-body">
                            <div class="flex items-baseline gap-2">
                                <span class="text-2xl font-semibold text-gray-900 tabular-nums">
                                    {{ $page.props.adminStats.today_present + $page.props.adminStats.today_late }}
                                </span>
                                <span class="text-sm text-gray-500">
                                    of {{ $page.props.adminStats.total_employees }} employees checked in
                                </span>
                            </div>

                            <!-- Distribution bar -->
                            <div class="mt-4 flex h-2 w-full overflow-hidden rounded-full bg-gray-100">
                                <div
                                    class="h-full bg-emerald-500"
                                    :style="{ width: ($page.props.adminStats.total_employees ? ($page.props.adminStats.today_present / $page.props.adminStats.total_employees) * 100 : 0) + '%' }"
                                ></div>
                                <div
                                    class="h-full bg-amber-400"
                                    :style="{ width: ($page.props.adminStats.total_employees ? ($page.props.adminStats.today_late / $page.props.adminStats.total_employees) * 100 : 0) + '%' }"
                                ></div>
                                <div
                                    class="h-full bg-red-400"
                                    :style="{ width: ($page.props.adminStats.total_employees ? ($page.props.adminStats.today_absent / $page.props.adminStats.total_employees) * 100 : 0) + '%' }"
                                ></div>
                            </div>

                            <dl class="mt-5 grid grid-cols-1 sm:grid-cols-3 gap-px overflow-hidden rounded-md border border-gray-200 bg-gray-200">
                                <div class="bg-white px-4 py-3">
                                    <dt class="flex items-center gap-2 text-[13px] text-gray-500">
                                        <span class="dot text-emerald-500"></span> Present
                                    </dt>
                                    <dd class="mt-1 text-lg font-semibold text-gray-900 tabular-nums">
                                        {{ $page.props.adminStats.today_present }}
                                        <span class="ml-1 text-xs font-normal text-gray-500">
                                            {{ $page.props.adminStats.total_employees ? Math.round(($page.props.adminStats.today_present / $page.props.adminStats.total_employees) * 100) : 0 }}%
                                        </span>
                                    </dd>
                                </div>
                                <div class="bg-white px-4 py-3">
                                    <dt class="flex items-center gap-2 text-[13px] text-gray-500">
                                        <span class="dot text-amber-400"></span> Late
                                    </dt>
                                    <dd class="mt-1 text-lg font-semibold text-gray-900 tabular-nums">
                                        {{ $page.props.adminStats.today_late }}
                                        <span class="ml-1 text-xs font-normal text-gray-500">
                                            {{ $page.props.adminStats.total_employees ? Math.round(($page.props.adminStats.today_late / $page.props.adminStats.total_employees) * 100) : 0 }}%
                                        </span>
                                    </dd>
                                </div>
                                <div class="bg-white px-4 py-3">
                                    <dt class="flex items-center gap-2 text-[13px] text-gray-500">
                                        <span class="dot text-red-400"></span> Absent
                                    </dt>
                                    <dd class="mt-1 text-lg font-semibold text-gray-900 tabular-nums">
                                        {{ $page.props.adminStats.today_absent }}
                                        <span class="ml-1 text-xs font-normal text-gray-500">
                                            {{ $page.props.adminStats.total_employees ? Math.round(($page.props.adminStats.today_absent / $page.props.adminStats.total_employees) * 100) : 0 }}%
                                        </span>
                                    </dd>
                                </div>
                            </dl>
                            <p class="hint mt-3">Absent excludes employees on approved leave. Updates every few seconds.</p>
                        </div>
                    </div>

                    <!-- Pending items -->
                    <div class="card">
                        <div class="card-header">
                            <h2 class="section-title">Needs attention</h2>
                        </div>
                        <ul class="divide-y divide-gray-100">
                            <li>
                                <component
                                    :is="$page.props.adminStats.is_global_mode ? 'div' : Link"
                                    v-bind="$page.props.adminStats.is_global_mode ? {} : { href: route('leaves.index') }"
                                    class="flex items-center justify-between gap-3 px-5 py-3.5"
                                    :class="$page.props.adminStats.is_global_mode ? '' : 'hover:bg-gray-50'"
                                >
                                    <div>
                                        <div class="text-sm font-medium text-gray-900">Leave requests</div>
                                        <div class="text-xs text-gray-500">Waiting for approval</div>
                                    </div>
                                    <span class="badge tabular-nums" :class="$page.props.adminStats.pending_leaves ? 'badge-yellow' : 'badge-gray'">
                                        {{ $page.props.adminStats.pending_leaves }}
                                    </span>
                                </component>
                            </li>
                            <li>
                                <component
                                    :is="$page.props.adminStats.is_global_mode ? 'div' : Link"
                                    v-bind="$page.props.adminStats.is_global_mode ? {} : { href: route('applications.index') }"
                                    class="flex items-center justify-between gap-3 px-5 py-3.5"
                                    :class="$page.props.adminStats.is_global_mode ? '' : 'hover:bg-gray-50'"
                                >
                                    <div>
                                        <div class="text-sm font-medium text-gray-900">Candidates</div>
                                        <div class="text-xs text-gray-500">Applications not yet approved</div>
                                    </div>
                                    <span class="badge tabular-nums" :class="$page.props.adminStats.pending_candidates ? 'badge-yellow' : 'badge-gray'">
                                        {{ $page.props.adminStats.pending_candidates }}
                                    </span>
                                </component>
                            </li>
                            <li v-if="$page.props.adminStats.is_global_mode">
                                <Link :href="route('companies.index')" class="flex items-center justify-between gap-3 px-5 py-3.5 hover:bg-gray-50">
                                    <div>
                                        <div class="text-sm font-medium text-gray-900">Companies</div>
                                        <div class="text-xs text-gray-500">Manage client workspaces</div>
                                    </div>
                                    <span class="badge badge-gray tabular-nums">{{ $page.props.adminStats.total_companies }}</span>
                                </Link>
                            </li>
                            <li v-if="$page.props.adminStats.is_global_mode">
                                <div class="flex items-center justify-between gap-3 px-5 py-3.5">
                                    <div>
                                        <div class="text-sm font-medium text-gray-900">Absent today</div>
                                        <div class="text-xs text-gray-500">All companies</div>
                                    </div>
                                    <span class="badge tabular-nums" :class="$page.props.adminStats.today_absent ? 'badge-red' : 'badge-gray'">
                                        {{ $page.props.adminStats.today_absent }}
                                    </span>
                                </div>
                            </li>
                        </ul>
                    </div>
                </div>
            </template>
        </div>

        <!-- Employee dashboard -->
        <div v-else class="space-y-5">
            <!-- Header row -->
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex min-w-0 items-center gap-3">
                    <span class="avatar h-10 w-10 text-sm">
                        <img
                            v-if="empProfile?.photo_url"
                            :src="empProfile.photo_url"
                            :alt="empProfile.name"
                            class="h-full w-full object-cover"
                        />
                        <template v-else>
                            {{ empProfile?.name?.charAt(0)?.toUpperCase() || $page.props.auth?.user?.name?.charAt(0)?.toUpperCase() || 'E' }}
                        </template>
                    </span>
                    <div class="min-w-0">
                        <h1 class="page-title truncate">
                            {{ greetingText }}, {{ empProfile?.name || $page.props.auth?.user?.name || 'Employee' }}
                        </h1>
                        <p class="page-subtitle truncate">
                            {{ empProfile?.designation || 'Employee' }}
                            <span v-if="empProfile?.department"> · {{ empProfile.department }}</span>
                            <span v-if="empProfile?.company_name"> · {{ empProfile.company_name }}</span>
                        </p>
                    </div>
                </div>
                <div class="flex gap-2">
                    <Link :href="route('leaves.index')" class="btn btn-secondary">Apply leave</Link>
                    <Link :href="route('profile.edit')" class="btn btn-ghost">My profile</Link>
                </div>
            </div>

            <!-- Today -->
            <div class="card">
                <div class="flex flex-col gap-5 p-5 md:flex-row md:items-center md:justify-between">
                    <div class="min-w-0">
                        <div class="text-[13px] text-gray-500">{{ todayDateFormatted }}</div>
                        <div class="mt-0.5 flex flex-wrap items-center gap-3">
                            <span class="text-2xl font-semibold text-gray-900 tabular-nums">{{ currentTime }}</span>
                            <span class="badge" :class="hasCheckedOut ? 'badge-gray' : (isCheckedIn ? 'badge-green' : 'badge-yellow')">
                                <span class="dot"></span>
                                {{ hasCheckedOut ? 'Checked out' : (isCheckedIn ? 'Checked in' : 'Not checked in') }}
                            </span>
                        </div>
                        <p class="mt-1 text-sm text-gray-500">
                            <span v-if="hasCheckedOut">Your shift is complete.</span>
                            <span v-else-if="isCheckedIn">Clocked in since <span class="font-medium text-gray-900 tabular-nums">{{ formatTime12h(todayAttendance.check_in) }}</span>.</span>
                            <span v-else>You haven't checked in yet today.</span>
                        </p>
                    </div>

                    <dl class="grid grid-cols-3 gap-6 text-sm md:gap-8">
                        <div>
                            <dt class="text-[13px] text-gray-500">Check in</dt>
                            <dd class="mt-0.5 font-medium text-gray-900 tabular-nums">{{ formatTime12h(todayAttendance?.check_in) }}</dd>
                        </div>
                        <div>
                            <dt class="text-[13px] text-gray-500">Check out</dt>
                            <dd class="mt-0.5 font-medium text-gray-900 tabular-nums">{{ formatTime12h(todayAttendance?.check_out) }}</dd>
                        </div>
                        <div>
                            <dt class="text-[13px] text-gray-500">Shift</dt>
                            <dd class="mt-0.5 font-medium text-gray-900 capitalize">
                                {{ empProfile?.shift?.name || ((empProfile?.shift_type || 'morning') + ' shift') }}
                            </dd>
                            <dd v-if="empProfile?.shift?.in_time && empProfile?.shift?.out_time" class="text-xs text-gray-500 tabular-nums">
                                {{ formatTime12h(empProfile.shift.in_time) }} – {{ formatTime12h(empProfile.shift.out_time) }}
                            </dd>
                        </div>
                    </dl>

                    <div class="flex items-center gap-3 md:justify-end">
                        <span v-if="empProfile?.emp_id" class="badge badge-gray tabular-nums">{{ empProfile.emp_id }}</span>
                        <button v-if="!todayAttendance" @click="handleCheckIn" class="btn btn-primary">
                            Check in
                        </button>
                        <button v-else-if="!hasCheckedOut" @click="handleCheckOut" class="btn btn-secondary">
                            Check out
                        </button>
                        <span v-else class="badge badge-green">Shift completed</span>
                    </div>
                </div>
            </div>

            <!-- Monthly stats -->
            <div v-if="monthlySummary" class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-5 gap-3">
                <div class="stat">
                    <div class="stat-label">Attendance · {{ monthlySummary.month_name }}</div>
                    <div class="stat-value">{{ monthlySummary.attendance_rate ?? 0 }}%</div>
                    <div class="mt-2 h-1 w-full overflow-hidden rounded-full bg-gray-100">
                        <div class="h-full rounded-full bg-brand-600" :style="{ width: `${Math.min(100, monthlySummary.attendance_rate ?? 0)}%` }"></div>
                    </div>
                </div>
                <div class="stat">
                    <div class="stat-label">Present</div>
                    <div class="stat-value">{{ monthlySummary.present }}</div>
                    <div class="stat-meta">On-time days this month</div>
                </div>
                <div class="stat">
                    <div class="stat-label">Late</div>
                    <div class="stat-value" :class="monthlySummary.late ? 'text-amber-600' : ''">{{ monthlySummary.late }}</div>
                    <div class="stat-meta">
                        {{ monthlySummary.unapproved_late ? `${monthlySummary.unapproved_late} pending approval` : 'All clear' }}
                    </div>
                </div>
                <div class="stat">
                    <div class="stat-label">Absent</div>
                    <div class="stat-value" :class="monthlySummary.absent ? 'text-red-600' : ''">{{ monthlySummary.absent }}</div>
                    <div class="stat-meta">Out of {{ monthlySummary.total_days }} tracked days</div>
                </div>
                <div class="stat col-span-2 md:col-span-1">
                    <div class="stat-label">Leaves</div>
                    <div class="flex items-baseline gap-2">
                        <div class="stat-value">{{ monthlySummary.leave }}</div>
                        <span v-if="empLeaves?.pending_count" class="badge badge-yellow">{{ empLeaves.pending_count }} pending</span>
                    </div>
                    <div class="stat-meta">{{ empLeaves?.approved_days_this_year ?? 0 }} approved days this year</div>
                </div>
            </div>

            <!-- Main grid -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
                <div class="lg:col-span-2 space-y-5">
                    <!-- This month's attendance -->
                    <div class="card overflow-hidden">
                        <div class="card-header">
                            <h2 class="section-title">
                                This month's attendance
                                <span v-if="monthlySummary?.month_name" class="font-normal text-gray-500">· {{ monthlySummary.month_name }}</span>
                            </h2>
                            <Link :href="route('my-attendance')" class="btn btn-ghost btn-sm">Full history</Link>
                        </div>
                        <div class="table-wrap max-h-[420px] overflow-y-auto custom-scrollbar">
                            <table class="data-table">
                                <thead class="sticky top-0 z-10">
                                    <tr>
                                        <th>Date</th>
                                        <th>Check in</th>
                                        <th>Check out</th>
                                        <th>Status</th>
                                        <th>Late reason / note</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="att in monthlyAttendances" :key="att.date">
                                        <td class="whitespace-nowrap">
                                            <span class="cell-primary">{{ formatShortDate(att.date) }}</span>
                                            <span class="ml-1 text-xs text-gray-500">{{ formatWeekday(att.date) }}</span>
                                        </td>
                                        <td class="whitespace-nowrap tabular-nums">{{ formatTime12h(att.check_in) }}</td>
                                        <td class="whitespace-nowrap tabular-nums">{{ formatTime12h(att.check_out) }}</td>
                                        <td>
                                            <span v-if="att.status === 'present'" class="badge badge-green">Present</span>
                                            <span v-else-if="att.status === 'late'" class="badge badge-yellow">Late</span>
                                            <span v-else-if="att.status === 'absent'" class="badge badge-red">Absent</span>
                                            <span v-else-if="att.status === 'leave'" class="badge badge-sky">Leave</span>
                                            <span v-else class="badge badge-gray capitalize">{{ att.status }}</span>
                                        </td>
                                        <td>
                                            <span v-if="att.late_reason" class="inline-flex flex-wrap items-center gap-1.5 text-xs text-gray-700">
                                                {{ att.late_reason }}
                                                <span v-if="att.is_late_approved" class="badge badge-green">Approved</span>
                                                <span v-else class="badge badge-yellow">Pending</span>
                                            </span>
                                            <Link
                                                v-else-if="att.status === 'late' && att.id"
                                                :href="route('my-attendance')"
                                                class="btn btn-secondary btn-xs"
                                            >
                                                Add reason
                                            </Link>
                                            <span v-else class="text-gray-300">—</span>
                                        </td>
                                    </tr>
                                    <tr v-if="monthlyAttendances.length === 0">
                                        <td colspan="5" class="empty">No attendance records for this month yet.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Recent leave requests -->
                    <div class="card">
                        <div class="card-header">
                            <h2 class="section-title">Recent leave requests</h2>
                            <Link :href="route('leaves.index')" class="btn btn-secondary btn-sm">Apply leave</Link>
                        </div>
                        <ul class="divide-y divide-gray-100">
                            <li v-for="leave in (empLeaves?.recent || [])" :key="leave.id" class="flex flex-col gap-2 px-5 py-3.5 sm:flex-row sm:items-center sm:justify-between">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span class="text-sm font-medium text-gray-900">{{ leave.leave_type }}</span>
                                        <span class="text-xs text-gray-500">{{ leave.days }} day{{ leave.days > 1 ? 's' : '' }}</span>
                                    </div>
                                    <p class="mt-0.5 text-xs text-gray-500 tabular-nums">{{ leave.start_date }} – {{ leave.end_date }}</p>
                                    <p v-if="leave.reason" class="mt-1 text-xs text-gray-600">{{ leave.reason }}</p>
                                </div>
                                <span
                                    :class="{
                                        'badge-green': leave.status === 'approved',
                                        'badge-yellow': leave.status === 'pending',
                                        'badge-red': leave.status === 'rejected',
                                        'badge-gray': !['approved', 'pending', 'rejected'].includes(leave.status),
                                    }"
                                    class="badge capitalize self-start sm:self-center"
                                >
                                    {{ leave.status }}
                                </span>
                            </li>
                            <li v-if="!(empLeaves?.recent?.length)" class="empty">No leave requests yet.</li>
                        </ul>
                    </div>
                </div>

                <div class="space-y-5">
                    <!-- Salary -->
                    <div v-if="empPayroll" class="card">
                        <div class="card-body">
                            <div class="text-[13px] text-gray-500">
                                {{ empPayroll.is_current_saved ? 'Finalized payroll' : 'Estimated salary' }} · {{ empPayroll.current_month_label }}
                            </div>
                            <div class="mt-1 text-2xl font-semibold text-gray-900 tabular-nums">৳ {{ formatMoney(empPayroll.current_net) }}</div>
                            <div class="mt-0.5 text-xs text-gray-500">
                                Basic ৳ {{ formatMoney(empPayroll.basic_salary) }} · {{ empPayroll.active_days }} active days
                            </div>
                            <dl class="mt-4 space-y-2 border-t border-gray-100 pt-4 text-sm">
                                <div class="flex items-center justify-between">
                                    <dt class="text-gray-500">Attendance bonus</dt>
                                    <dd class="font-medium text-gray-900 tabular-nums">+ ৳ {{ formatMoney(empPayroll.current_bonus) }}</dd>
                                </div>
                                <div class="flex items-center justify-between">
                                    <dt class="text-gray-500">Unused leave / overtime</dt>
                                    <dd class="font-medium text-gray-900 tabular-nums">+ ৳ {{ formatMoney(empPayroll.current_overtime) }}</dd>
                                </div>
                                <div class="flex items-center justify-between">
                                    <dt class="text-gray-500">Late / absent deduction</dt>
                                    <dd class="font-medium text-red-600 tabular-nums">− ৳ {{ formatMoney(empPayroll.current_fine) }}</dd>
                                </div>
                            </dl>
                            <div v-if="empPayroll.latest_saved" class="mt-4 flex items-center justify-between gap-2 border-t border-gray-100 pt-3 text-xs text-gray-500">
                                <span>Last paid ({{ empPayroll.latest_saved.month_year }})</span>
                                <span class="text-right font-medium text-gray-900 tabular-nums">৳ {{ formatMoney(empPayroll.latest_saved.net_salary) }} ({{ empPayroll.latest_saved.payment_address }})</span>
                            </div>
                        </div>
                    </div>

                    <!-- Profile summary -->
                    <div v-if="empProfile" class="card">
                        <div class="card-header">
                            <h2 class="section-title">Profile</h2>
                            <Link :href="route('profile.edit')" class="btn btn-ghost btn-xs">Edit</Link>
                        </div>
                        <dl class="card-body space-y-2.5 text-sm">
                            <div class="flex justify-between gap-2">
                                <dt class="text-gray-500">Employee ID</dt>
                                <dd class="font-medium text-gray-900 tabular-nums">{{ empProfile.emp_id || 'N/A' }}</dd>
                            </div>
                            <div class="flex justify-between gap-2">
                                <dt class="text-gray-500">Department</dt>
                                <dd class="font-medium text-gray-900">{{ empProfile.department || 'General' }}</dd>
                            </div>
                            <div class="flex justify-between gap-2">
                                <dt class="text-gray-500">Designation</dt>
                                <dd class="font-medium text-gray-900">{{ empProfile.designation || 'Employee' }}</dd>
                            </div>
                            <div class="flex justify-between gap-2">
                                <dt class="text-gray-500">Shift</dt>
                                <dd class="text-right font-medium text-gray-900">
                                    {{ empProfile.shift?.name || empProfile.shift_type || 'Morning' }}
                                    <span v-if="empProfile.shift?.in_time && empProfile.shift?.out_time" class="block text-xs font-normal text-gray-500 tabular-nums">
                                        {{ formatTime12h(empProfile.shift.in_time) }} – {{ formatTime12h(empProfile.shift.out_time) }}
                                    </span>
                                </dd>
                            </div>
                            <div class="flex justify-between gap-2">
                                <dt class="text-gray-500">Phone</dt>
                                <dd class="font-medium text-gray-900">{{ empProfile.phone || 'Not added' }}</dd>
                            </div>
                            <div class="flex justify-between gap-2">
                                <dt class="text-gray-500">Joined</dt>
                                <dd class="font-medium text-gray-900">{{ empProfile.joining_date ? formatShortDate(empProfile.joining_date) : 'N/A' }}</dd>
                            </div>
                        </dl>
                    </div>

                    <!-- Leave summary -->
                    <div v-if="empLeaves" class="card">
                        <div class="card-header">
                            <h2 class="section-title">Leave summary</h2>
                        </div>
                        <div class="card-body">
                            <dl class="grid grid-cols-3 gap-px overflow-hidden rounded-md border border-gray-200 bg-gray-200 text-center">
                                <div class="bg-white px-2 py-2.5">
                                    <dd class="text-lg font-semibold text-gray-900 tabular-nums">{{ empLeaves.approved_count }}</dd>
                                    <dt class="text-xs text-gray-500">Approved</dt>
                                </div>
                                <div class="bg-white px-2 py-2.5">
                                    <dd class="text-lg font-semibold tabular-nums" :class="empLeaves.pending_count ? 'text-amber-600' : 'text-gray-900'">{{ empLeaves.pending_count }}</dd>
                                    <dt class="text-xs text-gray-500">Pending</dt>
                                </div>
                                <div class="bg-white px-2 py-2.5">
                                    <dd class="text-lg font-semibold tabular-nums" :class="empLeaves.rejected_count ? 'text-red-600' : 'text-gray-900'">{{ empLeaves.rejected_count }}</dd>
                                    <dt class="text-xs text-gray-500">Rejected</dt>
                                </div>
                            </dl>
                            <ul v-if="Object.keys(empLeaves.by_type || {}).length" class="mt-4 space-y-1.5 text-sm">
                                <li v-for="(days, type) in empLeaves.by_type" :key="type" class="flex items-center justify-between">
                                    <span class="text-gray-600">{{ type }}</span>
                                    <span class="font-medium text-gray-900 tabular-nums">{{ days }} day{{ days > 1 ? 's' : '' }}</span>
                                </li>
                            </ul>
                        </div>
                    </div>

                    <!-- Documents -->
                    <div v-if="empDocuments.length" class="card">
                        <div class="card-header">
                            <h2 class="section-title">My documents</h2>
                            <span class="text-xs text-gray-500 tabular-nums">{{ uploadedDocumentsCount }} / {{ empDocuments.length }}</span>
                        </div>
                        <ul class="divide-y divide-gray-100">
                            <li v-for="doc in empDocuments" :key="doc.label" class="flex items-center justify-between gap-2 px-5 py-2.5 text-sm">
                                <span class="flex items-center gap-2" :class="doc.url ? 'text-gray-900' : 'text-gray-500'">
                                    <span class="dot" :class="doc.url ? 'text-emerald-500' : 'text-gray-300'"></span>
                                    {{ doc.label }}
                                </span>
                                <a v-if="doc.url" :href="doc.url" target="_blank" class="text-xs font-medium text-brand-700 hover:underline">View</a>
                                <span v-else class="badge badge-gray">Missing</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>

    <!-- Late reason modal (employee only) -->
    <div v-if="showLateModal" class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/40 p-4">
        <div class="w-full max-w-lg rounded-lg bg-white shadow-xl">
            <div class="px-5 pt-5">
                <h3 class="text-base font-semibold text-gray-900">You're checking in late</h3>
                <p class="mt-1 text-sm text-gray-500">Add a short reason so your manager can review it.</p>
            </div>
            <div class="px-5 py-4">
                <label class="label" for="late-reason">Reason</label>
                <textarea
                    id="late-reason"
                    v-model="lateReasonText"
                    rows="3"
                    class="textarea"
                    placeholder="E.g. heavy traffic, personal emergency"
                ></textarea>
            </div>
            <div class="flex justify-end gap-2 border-t border-gray-200 px-5 py-3">
                <button @click="showLateModal = false" class="btn btn-secondary">Cancel</button>
                <button @click="handleCheckIn" class="btn btn-primary">Submit and check in</button>
            </div>
        </div>
    </div>
</template>

<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { usePage, Link, router } from '@inertiajs/vue3';
import { computed, ref, onMounted, onUnmounted } from 'vue';
import { swalSuccess } from '@/utils/swal';
import { formatTime12h } from '@/utils/time';

const page = usePage();

// ==========================================
// Strict role checking (admins first)
// ==========================================
const hasRole = (roleName) => {
    const auth = page.props.auth;
    if (!auth?.user?.roles) return false;
    return auth.user.roles.includes(roleName);
};

const isAdmin = () => {
    return hasRole('Super Admin') || hasRole('Company Admin');
};

const isEmployee = () => {
    return !isAdmin();
};

// ==========================================
// Employee Clock & Live Attendance Auto-Sync
// ==========================================
const currentTime = ref('');
let timer;
let attendanceSyncTimer;
const updateTime = () => {
    currentTime.value = new Date().toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true });
};
onMounted(() => {
    updateTime();
    timer = setInterval(updateTime, 1000);

    attendanceSyncTimer = setInterval(() => {
        if (document.hidden || showLateModal.value) return;
        if (isAdmin()) {
            router.reload({
                only: ['adminStats'],
                preserveScroll: true,
                preserveState: true,
            });
        } else {
            router.reload({
                only: ['todayAttendance', 'monthlyAttendances', 'monthlySummary', 'employeeDashboard'],
                preserveScroll: true,
                preserveState: true,
            });
        }
    }, 5000);
});
onUnmounted(() => {
    clearInterval(timer);
    if (attendanceSyncTimer) clearInterval(attendanceSyncTimer);
});

const showLateModal = ref(false);
const lateReasonText = ref('');

const todayAttendance = computed(() => page.props.todayAttendance);
const monthlyAttendances = computed(() => page.props.monthlyAttendances || []);
const monthlySummary = computed(() => page.props.monthlySummary);
const empProfile = computed(() => page.props.employeeDashboard?.profile || null);
const empLeaves = computed(() => page.props.employeeDashboard?.leaves || null);
const empPayroll = computed(() => page.props.employeeDashboard?.payroll || null);
const empDocuments = computed(() => page.props.employeeDashboard?.documents || []);
const uploadedDocumentsCount = computed(() => empDocuments.value.filter((d) => Boolean(d.url)).length);
const isCheckedIn = computed(() => todayAttendance.value && !todayAttendance.value.check_out);
const hasCheckedOut = computed(() => todayAttendance.value && todayAttendance.value.check_out);

const greetingText = computed(() => {
    const h = new Date().getHours();
    if (h < 12) return 'Good Morning';
    if (h < 17) return 'Good Afternoon';
    return 'Good Evening';
});

const todayDateFormatted = computed(() =>
    new Date().toLocaleDateString('en-US', { weekday: 'long', month: 'short', day: 'numeric', year: 'numeric' })
);

const formatMoney = (val) => {
    const num = Number(val || 0);
    return num.toLocaleString('en-US', { maximumFractionDigits: 0 });
};

const formatShortDate = (dateStr) => {
    if (!dateStr) return 'N/A';
    return new Date(dateStr).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
};

const formatWeekday = (dateStr) => {
    if (!dateStr) return '';
    return new Date(dateStr).toLocaleDateString('en-US', { weekday: 'short' });
};

const handleCheckIn = () => {
    const now = new Date();
    const currentTotalMinutes = now.getHours() * 60 + now.getMinutes();
    const user = typeof page !== 'undefined' ? page.props.auth.user : null;
    const shift = empProfile.value?.shift || user?.shift || null;
    let isLateTime = false;

    if (shift && shift.in_time) {
        const [h, m] = String(shift.in_time).split(':').map((n) => parseInt(n, 10) || 0);
        const grace = Number(shift.grace_minutes ?? 10);
        isLateTime = currentTotalMinutes > (h * 60 + m + grace);
    } else if (user && user.shift_type === 'evening') {
        isLateTime = currentTotalMinutes > (14 * 60 + 10);
    } else {
        isLateTime = currentTotalMinutes > (9 * 60 + 10);
    }

    if (isLateTime && !lateReasonText.value) {
        showLateModal.value = true;
        return;
    }

    router.post(route('attendance.check-in'), {
        late_reason: lateReasonText.value
    }, {
        preserveScroll: true,
        onSuccess: () => {
            showLateModal.value = false;
            lateReasonText.value = '';
            swalSuccess('Checked In Successfully!');
        }
    });
};

const handleCheckOut = () => {
    router.post(route('attendance.check-out'), {}, {
        preserveScroll: true,
        onSuccess: () => swalSuccess('Checked Out Successfully!')
    });
};
</script>

<style scoped>
.custom-scrollbar::-webkit-scrollbar { width: 6px; }
.custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
.custom-scrollbar::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
.custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
</style>
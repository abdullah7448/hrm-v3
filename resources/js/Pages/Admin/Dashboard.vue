<template>
    <AdminLayout>
        <template #header>
            <span v-if="!isAdmin()">Employee Workspace</span>
            <span v-else>
                Dashboard Overview 
                <span v-if="$page.props.active_company_id" class="text-xs bg-indigo-100 text-indigo-800 px-2.5 py-1 rounded-full font-semibold ml-2">Client Workspace Mode</span>
            </span>
        </template>

        <!-- ==========================================
             1. PREMIUM ADMIN DASHBOARD CONTENT
        =========================================== -->
        <div v-if="isAdmin()" class="space-y-6">
            
            <!-- Welcome Banner for Admin -->
            <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 flex flex-col md:flex-row justify-between items-center bg-gradient-to-r from-gray-50 to-white">
                <div>
                    <h1 class="text-2xl font-black text-gray-800 tracking-tight">
                        {{ $page.props.adminStats?.is_global_mode ? 'Global SaaS Overview' : 'Company Workspace Overview' }}
                    </h1>
                    <p class="text-gray-500 text-sm mt-1">
                        {{ $page.props.adminStats?.is_global_mode 
                            ? 'Monitoring all clients, attendances, and total stats combining all companies.' 
                            : 'Managing your specific company resources and workforce today.' 
                        }}
                    </p>
                </div>
                <div class="mt-4 md:mt-0 text-right">
                    <p class="text-sm font-bold text-indigo-600 bg-indigo-50 px-4 py-2 rounded-full inline-block">
                        {{ new Date().toLocaleDateString('en-US', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' }) }}
                    </p>
                </div>
            </div>

            <!-- Stats Grid -->
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4" v-if="$page.props.adminStats">
                
                <!-- Super Admin Only: Total Companies (Shows ONLY in Global Mode) -->
                <Link v-if="$page.props.adminStats.is_global_mode" :href="route('companies.index')" class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow-md hover:border-blue-200 transition block">
                    <div class="w-10 h-10 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center mb-3">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                    </div>
                    <p class="text-xs text-gray-500 font-bold uppercase tracking-wider mb-1">Companies</p>
                    <h3 class="text-3xl font-black text-gray-800">{{ $page.props.adminStats.total_companies }}</h3>
                </Link>

                <!-- Super Admin Only: Web Applications (Shows ONLY in Global Mode) -->
                <Link v-if="$page.props.adminStats.is_global_mode" :href="route('web-applications.index')" class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow-md hover:border-indigo-200 transition block">
                    <div class="w-10 h-10 rounded-full bg-indigo-50 text-indigo-600 flex items-center justify-center mb-3">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"></path></svg>
                    </div>
                    <p class="text-xs text-gray-500 font-bold uppercase tracking-wider mb-1">Web Apps</p>
                    <div class="flex items-baseline gap-2">
                        <h3 class="text-3xl font-black text-indigo-600">{{ $page.props.adminStats.total_web_applications ?? 0 }}</h3>
                        <span class="text-xs font-semibold text-gray-400">{{ $page.props.adminStats.active_web_applications ?? 0 }} active</span>
                    </div>
                </Link>

                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow-md transition">
                    <div class="w-10 h-10 rounded-full bg-gray-50 text-gray-600 flex items-center justify-center mb-3">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                    </div>
                    <p class="text-xs text-gray-500 font-bold uppercase tracking-wider mb-1">Employees</p>
                    <h3 class="text-3xl font-black text-gray-800">{{ $page.props.adminStats.total_employees }}</h3>
                </div>

                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow-md transition">
                    <div class="w-10 h-10 rounded-full bg-green-50 text-green-600 flex items-center justify-center mb-3">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </div>
                    <p class="text-xs text-gray-500 font-bold uppercase tracking-wider mb-1">Present</p>
                    <h3 class="text-3xl font-black text-green-600">{{ $page.props.adminStats.today_present }}</h3>
                </div>

                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow-md transition">
                    <div class="w-10 h-10 rounded-full bg-yellow-50 text-yellow-600 flex items-center justify-center mb-3">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </div>
                    <p class="text-xs text-gray-500 font-bold uppercase tracking-wider mb-1">Late</p>
                    <h3 class="text-3xl font-black text-yellow-500">{{ $page.props.adminStats.today_late }}</h3>
                </div>

                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow-md transition">
                    <div class="w-10 h-10 rounded-full bg-red-50 text-red-600 flex items-center justify-center mb-3">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </div>
                    <p class="text-xs text-gray-500 font-bold uppercase tracking-wider mb-1">Absent</p>
                    <h3 class="text-3xl font-black text-red-600">{{ $page.props.adminStats.today_absent }}</h3>
                </div>

                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow-md transition">
                    <div class="w-10 h-10 rounded-full bg-teal-50 text-teal-600 flex items-center justify-center mb-3">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                    </div>
                    <p class="text-xs text-gray-500 font-bold uppercase tracking-wider mb-1">Leave Req.</p>
                    <h3 class="text-3xl font-black text-teal-600">{{ $page.props.adminStats.pending_leaves }}</h3>
                </div>

                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow-md transition">
                    <div class="w-10 h-10 rounded-full bg-purple-50 text-purple-600 flex items-center justify-center mb-3">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                    </div>
                    <p class="text-xs text-gray-500 font-bold uppercase tracking-wider mb-1">Candidates</p>
                    <h3 class="text-3xl font-black text-purple-600">{{ $page.props.adminStats.pending_candidates }}</h3>
                </div>
            </div>

            <!-- API Token Management Section -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden mt-8">
                <div class="px-6 py-5 border-b border-gray-100 flex justify-between items-center bg-gray-50">
                    <h3 class="font-black text-gray-800 flex items-center gap-2">
                        <svg class="w-5 h-5 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"></path></svg>
                        Developer API & Bot Automation Keys
                    </h3>
                </div>

                <div class="p-6">
                    <!-- New Token Result Alert -->
                    <div v-if="$page.props.flash_token" class="bg-green-50 border-l-4 border-green-500 p-4 mb-6 rounded">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <svg class="h-5 w-5 text-green-400" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm text-green-700 font-bold">Successfully generated new API Token!</p>
                                <p class="text-lg font-mono text-gray-900 mt-2 bg-white p-2 border rounded select-all">{{ $page.props.flash_token }}</p>
                                <p class="text-xs text-red-600 font-bold mt-2">⚠️ Please copy this token now. For your security, it won't be shown again.</p>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                        <!-- Generate Form -->
                        <div class="lg:col-span-1 bg-gray-50 p-5 rounded-lg border border-gray-100">
                            <h4 class="font-bold text-gray-700 mb-4 text-sm">Generate New Token</h4>
                            <form @submit.prevent="generateToken">
                                <div class="mb-4">
                                    <label class="block text-xs font-bold text-gray-600 mb-1">Token Name (e.g. n8n Bot, Telegram)</label>
                                    <input v-model="tokenForm.token_name" type="text" class="w-full text-sm border-gray-300 rounded-md focus:ring-indigo-500 focus:border-indigo-500" required placeholder="My Bot">
                                </div>
                                <div class="mb-4">
                                    <label class="block text-xs font-bold text-gray-600 mb-1">Access Level</label>
                                    <select v-model="tokenForm.access_type" class="w-full text-sm border-gray-300 rounded-md focus:ring-indigo-500 focus:border-indigo-500">
                                        <option value="read-only">Read Only (Safe - Only fetch data)</option>
                                        <option value="full-access">Full Access (Can modify data)</option>
                                    </select>
                                </div>
                                <button type="submit" :disabled="tokenForm.processing" class="w-full bg-indigo-600 text-white font-bold text-sm px-4 py-2 rounded-md hover:bg-indigo-700 transition disabled:opacity-50">
                                    Generate Token
                                </button>
                            </form>
                        </div>

                        <!-- Token List -->
                        <div class="lg:col-span-2">
                            <div class="overflow-x-auto border border-gray-100 rounded-lg">
                                <table class="w-full text-left border-collapse text-sm">
                                    <thead class="bg-gray-50 text-gray-500 text-xs uppercase tracking-wider border-b border-gray-100">
                                        <tr>
                                            <th class="p-3 font-semibold">Name</th>
                                            <th class="p-3 font-semibold">Abilities</th>
                                            <th class="p-3 font-semibold">Created</th>
                                            <th class="p-3 font-semibold text-right">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100">
                                        <tr v-for="token in $page.props.adminStats?.api_tokens" :key="token.id" class="hover:bg-gray-50">
                                            <td class="p-3 font-bold text-gray-800">{{ token.name }}</td>
                                            <td class="p-3">
                                                <span v-if="token.abilities.includes('*')" class="bg-red-100 text-red-700 px-2 py-1 rounded text-xs font-bold">Full Access</span>
                                                <span v-else class="bg-blue-100 text-blue-700 px-2 py-1 rounded text-xs font-bold">Read Only</span>
                                            </td>
                                            <td class="p-3 text-gray-500">{{ token.created_at }}</td>
                                            <td class="p-3 text-right">
                                                <button @click="revokeToken(token.id)" class="text-red-500 hover:text-red-700 font-bold text-xs uppercase tracking-wider bg-red-50 hover:bg-red-100 px-3 py-1 rounded">Revoke</button>
                                            </td>
                                        </tr>
                                        <tr v-if="!$page.props.adminStats?.api_tokens?.length">
                                            <td colspan="4" class="p-6 text-center text-gray-400">No API tokens generated yet.</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ==========================================
             2. PREMIUM EMPLOYEE DASHBOARD CONTENT
        =========================================== -->
        <div v-else class="space-y-6">

            <!-- Hero Profile Banner & Live Attendance Clock -->
            <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-blue-900 p-6 sm:p-8 text-white shadow-xl border border-indigo-800/40">
                <!-- Decorative ambient circles -->
                <div class="pointer-events-none absolute -top-20 -right-16 w-72 h-72 rounded-full bg-blue-500/20 blur-3xl"></div>
                <div class="pointer-events-none absolute -bottom-24 -left-16 w-72 h-72 rounded-full bg-indigo-500/20 blur-3xl"></div>

                <div class="relative z-10 flex flex-col xl:flex-row justify-between items-center xl:items-stretch gap-6">
                    <!-- Left: Employee Photo + Identity + Action Buttons -->
                    <div class="flex flex-col sm:flex-row items-center sm:items-start gap-5 text-center sm:text-left flex-1">
                        <!-- Profile Photo with Live Status Indicator -->
                        <div class="relative shrink-0">
                            <div class="w-24 h-24 sm:w-28 sm:h-28 rounded-2xl bg-gradient-to-tr from-blue-500 to-indigo-400 p-1 shadow-2xl">
                                <div class="w-full h-full rounded-[13px] overflow-hidden bg-slate-800 flex items-center justify-center">
                                    <img
                                        v-if="empProfile?.photo_url"
                                        :src="empProfile.photo_url"
                                        :alt="empProfile.name"
                                        class="w-full h-full object-cover"
                                    />
                                    <span v-else class="text-4xl font-black text-white">
                                        {{ empProfile?.name?.charAt(0)?.toUpperCase() || $page.props.auth?.user?.name?.charAt(0)?.toUpperCase() || 'E' }}
                                    </span>
                                </div>
                            </div>
                            <span
                                class="absolute -bottom-1.5 -right-1.5 w-6 h-6 rounded-full border-4 border-slate-900 flex items-center justify-center"
                                :class="hasCheckedOut ? 'bg-emerald-400' : (isCheckedIn ? 'bg-green-400 animate-pulse' : 'bg-amber-400')"
                                :title="hasCheckedOut ? 'Shift Completed' : (isCheckedIn ? 'Clocked In' : 'Not Clocked In')"
                            ></span>
                        </div>

                        <!-- Greeting & Badges -->
                        <div class="flex-1 min-w-0">
                            <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2 mb-2">
                                <span v-if="empProfile?.company_name" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/10 border border-white/15 text-blue-100 text-xs font-semibold backdrop-blur-sm">
                                    <svg class="w-3.5 h-3.5 text-blue-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                                    {{ empProfile.company_name }}
                                </span>
                                <span v-if="empProfile?.emp_id" class="px-2.5 py-1 rounded-full bg-blue-500/25 border border-blue-400/30 text-blue-200 text-xs font-mono font-bold">
                                    {{ empProfile.emp_id }}
                                </span>
                                <span class="px-2.5 py-1 rounded-full bg-emerald-500/20 border border-emerald-400/30 text-emerald-200 text-xs font-bold">
                                    {{ empProfile?.shift?.name || ((empProfile?.shift_type || 'morning') + ' Shift') }}
                                    <span v-if="empProfile?.shift?.in_time && empProfile?.shift?.out_time" class="font-mono text-emerald-100/90 ml-1">
                                        ({{ formatTime12h(empProfile.shift.in_time) }} – {{ formatTime12h(empProfile.shift.out_time) }})
                                    </span>
                                </span>
                            </div>

                            <h1 class="text-2xl sm:text-3xl font-black tracking-tight text-white">
                                {{ greetingText }}, {{ empProfile?.name || $page.props.auth?.user?.name || 'Employee' }}!
                            </h1>

                            <p class="text-sm text-blue-100/90 font-medium mt-1">
                                {{ empProfile?.designation || 'Employee' }}
                                <span v-if="empProfile?.department" class="text-blue-300"> · {{ empProfile.department }}</span>
                            </p>

                            <p class="text-xs text-slate-300 mt-1.5">
                                <span v-if="hasCheckedOut">Great job today! Your shift is complete.</span>
                                <span v-else-if="isCheckedIn">You are currently clocked in since <strong class="text-white font-mono">{{ formatTime12h(todayAttendance.check_in) }}</strong>.</span>
                                <span v-else>Ready to start your day? Click below to record your check-in.</span>
                            </p>

                            <!-- Action Buttons -->
                            <div class="mt-5 flex flex-wrap items-center justify-center sm:justify-start gap-3">
                                <button
                                    v-if="!todayAttendance"
                                    @click="handleCheckIn"
                                    class="px-6 py-2.5 bg-white text-indigo-900 hover:bg-blue-50 font-extrabold text-sm rounded-xl shadow-lg shadow-black/20 transition transform hover:-translate-y-0.5 inline-flex items-center gap-2"
                                >
                                    <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                    Check In Now
                                </button>
                                <button
                                    v-else-if="!hasCheckedOut"
                                    @click="handleCheckOut"
                                    class="px-6 py-2.5 bg-rose-500 hover:bg-rose-600 text-white font-extrabold text-sm rounded-xl shadow-lg shadow-rose-900/40 transition transform hover:-translate-y-0.5 inline-flex items-center gap-2"
                                >
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                                    Check Out
                                </button>
                                <span
                                    v-else
                                    class="px-5 py-2.5 bg-emerald-500/25 border border-emerald-400/40 text-emerald-200 font-bold text-sm rounded-xl inline-flex items-center gap-2"
                                >
                                    <svg class="w-5 h-5 text-emerald-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                    Shift Completed
                                </span>

                                <Link
                                    :href="route('leaves.index')"
                                    class="px-4 py-2.5 bg-white/10 hover:bg-white/20 border border-white/15 text-white text-sm font-semibold rounded-xl transition backdrop-blur-sm inline-flex items-center gap-1.5"
                                >
                                    <svg class="w-4 h-4 text-blue-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                    Apply Leave
                                </Link>

                                <Link
                                    :href="route('profile.edit')"
                                    class="px-4 py-2.5 bg-white/10 hover:bg-white/20 border border-white/15 text-white text-sm font-semibold rounded-xl transition backdrop-blur-sm inline-flex items-center gap-1.5"
                                >
                                    <svg class="w-4 h-4 text-blue-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                                    My Profile
                                </Link>
                            </div>
                        </div>
                    </div>

                    <!-- Right: Glassmorphic Live Clock & Today's Punch Summary -->
                    <div class="w-full xl:w-72 bg-white/10 backdrop-blur-md border border-white/15 rounded-2xl p-5 flex flex-col justify-between text-center shrink-0">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-widest text-blue-200">{{ todayDateFormatted }}</p>
                            <p class="text-3xl sm:text-4xl font-black font-mono tracking-tight text-white mt-1">{{ currentTime }}</p>
                            <div class="mt-2.5 inline-flex items-center px-3 py-1 rounded-full text-xs font-bold" :class="hasCheckedOut ? 'bg-emerald-400/20 text-emerald-200' : (isCheckedIn ? 'bg-green-400/20 text-green-200' : 'bg-amber-400/20 text-amber-200')">
                                <span class="w-2 h-2 rounded-full mr-2" :class="hasCheckedOut ? 'bg-emerald-400' : (isCheckedIn ? 'bg-green-400 animate-pulse' : 'bg-amber-400')"></span>
                                {{ hasCheckedOut ? 'Checked Out' : (isCheckedIn ? 'Checked In' : 'Not Checked In') }}
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2 mt-4 pt-4 border-t border-white/15 text-xs">
                            <div class="bg-slate-950/30 rounded-xl p-2.5">
                                <p class="text-[10px] uppercase tracking-wider text-blue-200/80 font-semibold">Check In</p>
                                <p class="font-mono font-bold text-white text-sm mt-0.5">{{ formatTime12h(todayAttendance?.check_in) }}</p>
                            </div>
                            <div class="bg-slate-950/30 rounded-xl p-2.5">
                                <p class="text-[10px] uppercase tracking-wider text-blue-200/80 font-semibold">Check Out</p>
                                <p class="font-mono font-bold text-white text-sm mt-0.5">{{ formatTime12h(todayAttendance?.check_out) }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- KPI Summary Cards (5 Cards) -->
            <div v-if="monthlySummary" class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-5 gap-4">
                <!-- Attendance Rate -->
                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow-md transition">
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-xs font-bold text-gray-500 uppercase tracking-wider">Attendance</span>
                        <div class="p-2 bg-indigo-50 text-indigo-600 rounded-xl">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>
                        </div>
                    </div>
                    <div class="flex items-baseline gap-2">
                        <h4 class="text-3xl font-black text-indigo-600">{{ monthlySummary.attendance_rate ?? 0 }}%</h4>
                        <span class="text-xs text-gray-400 font-medium">{{ monthlySummary.month_name }}</span>
                    </div>
                    <div class="w-full h-1.5 bg-gray-100 rounded-full mt-3 overflow-hidden">
                        <div class="h-full bg-indigo-600 rounded-full transition-all duration-500" :style="{ width: `${Math.min(100, monthlySummary.attendance_rate ?? 0)}%` }"></div>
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
                    <h4 class="text-3xl font-black text-emerald-600">{{ monthlySummary.present }}</h4>
                    <p class="text-xs text-gray-400 mt-1">On-time days this month</p>
                </div>

                <!-- Late -->
                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow-md transition">
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-xs font-bold text-gray-500 uppercase tracking-wider">Late</span>
                        <div class="p-2 bg-amber-50 text-amber-600 rounded-xl">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        </div>
                    </div>
                    <h4 class="text-3xl font-black text-amber-500">{{ monthlySummary.late }}</h4>
                    <p class="text-xs text-gray-400 mt-1">
                        {{ monthlySummary.unapproved_late ? `${monthlySummary.unapproved_late} pending approval` : 'All clear' }}
                    </p>
                </div>

                <!-- Absent -->
                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow-md transition">
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-xs font-bold text-gray-500 uppercase tracking-wider">Absent</span>
                        <div class="p-2 bg-rose-50 text-rose-600 rounded-xl">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        </div>
                    </div>
                    <h4 class="text-3xl font-black text-rose-600">{{ monthlySummary.absent }}</h4>
                    <p class="text-xs text-gray-400 mt-1">Out of {{ monthlySummary.total_days }} tracked days</p>
                </div>

                <!-- Leaves -->
                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow-md transition col-span-2 md:col-span-1">
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-xs font-bold text-gray-500 uppercase tracking-wider">Leaves</span>
                        <div class="p-2 bg-sky-50 text-sky-600 rounded-xl">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                        </div>
                    </div>
                    <div class="flex items-baseline gap-2">
                        <h4 class="text-3xl font-black text-sky-600">{{ monthlySummary.leave }}</h4>
                        <span v-if="empLeaves?.pending_count" class="px-2 py-0.5 bg-amber-100 text-amber-700 text-[10px] font-bold rounded-full">
                            {{ empLeaves.pending_count }} pending
                        </span>
                    </div>
                    <p class="text-xs text-gray-400 mt-1">{{ empLeaves?.approved_days_this_year ?? 0 }} approved days this year</p>
                </div>
            </div>

            <!-- Main Content Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

                <!-- Left 2 Columns: Attendance + Recent Leaves -->
                <div class="lg:col-span-2 space-y-6">
                    <!-- This Month's Attendance Table -->
                    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                        <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center bg-gray-50/70">
                            <h3 class="font-bold text-gray-800 flex items-center gap-2">
                                <span class="p-1.5 bg-blue-100 text-blue-600 rounded-lg">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                </span>
                                <span>This Month's Attendance ({{ monthlySummary?.month_name }})</span>
                            </h3>
                            <Link :href="route('my-attendance')" class="text-xs font-bold text-blue-600 hover:text-blue-800 hover:underline">
                                Full History →
                            </Link>
                        </div>
                        <div class="overflow-x-auto max-h-[420px] custom-scrollbar">
                            <table class="w-full text-left border-collapse">
                                <thead class="sticky top-0 z-10 bg-white border-b border-gray-100">
                                    <tr class="text-gray-500 text-xs uppercase tracking-wider">
                                        <th class="px-5 py-3.5 font-semibold">Date</th>
                                        <th class="px-5 py-3.5 font-semibold">Check In</th>
                                        <th class="px-5 py-3.5 font-semibold">Check Out</th>
                                        <th class="px-5 py-3.5 font-semibold text-center">Status</th>
                                        <th class="px-5 py-3.5 font-semibold">Late Reason / Note</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-50 text-sm">
                                    <tr v-for="att in monthlyAttendances" :key="att.date" class="hover:bg-slate-50/80 transition">
                                        <td class="px-5 py-3.5 font-semibold text-gray-900 whitespace-nowrap">
                                            {{ formatShortDate(att.date) }}
                                            <span class="text-xs text-gray-400 font-normal ml-1">{{ formatWeekday(att.date) }}</span>
                                        </td>
                                        <td class="px-5 py-3.5 text-gray-700 font-mono text-xs whitespace-nowrap">{{ formatTime12h(att.check_in) }}</td>
                                        <td class="px-5 py-3.5 text-gray-700 font-mono text-xs whitespace-nowrap">{{ formatTime12h(att.check_out) }}</td>
                                        <td class="px-5 py-3.5 text-center">
                                            <span v-if="att.status === 'present'" class="px-2.5 py-1 bg-emerald-100 text-emerald-700 text-xs font-bold rounded-full">Present</span>
                                            <span v-else-if="att.status === 'late'" class="px-2.5 py-1 bg-amber-100 text-amber-700 text-xs font-bold rounded-full">Late</span>
                                            <span v-else-if="att.status === 'absent'" class="px-2.5 py-1 bg-rose-100 text-rose-700 text-xs font-bold rounded-full">Absent</span>
                                            <span v-else-if="att.status === 'leave'" class="px-2.5 py-1 bg-sky-100 text-sky-700 text-xs font-bold rounded-full">Leave</span>
                                            <span v-else class="px-2.5 py-1 bg-gray-100 text-gray-600 text-xs font-bold rounded-full capitalize">{{ att.status }}</span>
                                        </td>
                                        <td class="px-5 py-3.5 text-gray-600">
                                            <span v-if="att.late_reason" class="text-gray-800 font-medium italic text-xs">
                                                "{{ att.late_reason }}"
                                                <span v-if="att.is_late_approved" class="ml-1.5 text-[10px] bg-emerald-100 text-emerald-700 px-2 py-0.5 rounded-full font-bold not-italic">Approved</span>
                                                <span v-else class="ml-1.5 text-[10px] bg-amber-100 text-amber-700 px-2 py-0.5 rounded-full font-bold not-italic">Pending</span>
                                            </span>
                                            <Link
                                                v-else-if="att.status === 'late' && att.id"
                                                :href="route('my-attendance')"
                                                class="px-3 py-1 bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold rounded-lg shadow-sm transition inline-block"
                                            >
                                                Add Reason
                                            </Link>
                                            <span v-else class="text-gray-300">--</span>
                                        </td>
                                    </tr>
                                    <tr v-if="monthlyAttendances.length === 0">
                                        <td colspan="5" class="p-8 text-center text-gray-500 text-sm">No attendance records found for this month yet.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Recent Leave Requests Card -->
                    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                        <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center bg-gray-50/70">
                            <h3 class="font-bold text-gray-800 flex items-center gap-2">
                                <span class="p-1.5 bg-sky-100 text-sky-600 rounded-lg">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                </span>
                                <span>Recent Leave Requests</span>
                            </h3>
                            <Link :href="route('leaves.index')" class="px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-lg transition">
                                + Apply Leave
                            </Link>
                        </div>
                        <div class="divide-y divide-gray-100">
                            <div v-for="leave in (empLeaves?.recent || [])" :key="leave.id" class="px-6 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2 hover:bg-slate-50/70 transition">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="font-bold text-gray-900 text-sm">{{ leave.leave_type }}</span>
                                        <span class="text-xs text-gray-500 bg-gray-100 px-2 py-0.5 rounded-full font-medium">{{ leave.days }} day{{ leave.days > 1 ? 's' : '' }}</span>
                                    </div>
                                    <p class="text-xs text-gray-500 mt-0.5 font-mono">
                                        {{ leave.start_date }} → {{ leave.end_date }}
                                    </p>
                                    <p v-if="leave.reason" class="text-xs text-gray-600 mt-1 italic">"{{ leave.reason }}"</p>
                                </div>
                                <span
                                    :class="{
                                        'bg-emerald-100 text-emerald-700': leave.status === 'approved',
                                        'bg-amber-100 text-amber-700': leave.status === 'pending',
                                        'bg-rose-100 text-rose-700': leave.status === 'rejected',
                                    }"
                                    class="px-3 py-1 rounded-full text-xs font-bold capitalize self-start sm:self-center"
                                >
                                    {{ leave.status }}
                                </span>
                            </div>
                            <div v-if="!(empLeaves?.recent?.length)" class="p-8 text-center text-gray-400 text-sm">
                                No leave requests submitted yet.
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Salary Summary, Digital ID Profile, Leave Stats, Documents -->
                <div class="space-y-6">

                    <!-- Salary & Payroll Summary -->
                    <div v-if="empPayroll" class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                        <div class="px-6 py-4 bg-gradient-to-r from-emerald-600 to-teal-600 text-white">
                            <p class="text-[11px] uppercase tracking-wider font-bold text-emerald-100">
                                {{ empPayroll.is_current_saved ? 'Finalized Payroll' : 'Estimated Salary' }} · {{ empPayroll.current_month_label }}
                            </p>
                            <h3 class="text-3xl font-black mt-1">৳ {{ formatMoney(empPayroll.current_net) }}</h3>
                            <p class="text-xs text-emerald-100 mt-1">Basic Salary: ৳ {{ formatMoney(empPayroll.basic_salary) }} · {{ empPayroll.active_days }} active days</p>
                        </div>
                        <div class="p-5 space-y-2.5 text-sm">
                            <div class="flex justify-between items-center text-gray-600">
                                <span>Attendance Bonus</span>
                                <span class="font-bold text-emerald-600">+ ৳ {{ formatMoney(empPayroll.current_bonus) }}</span>
                            </div>
                            <div class="flex justify-between items-center text-gray-600">
                                <span>Unused Leave / Overtime</span>
                                <span class="font-bold text-blue-600">+ ৳ {{ formatMoney(empPayroll.current_overtime) }}</span>
                            </div>
                            <div class="flex justify-between items-center text-gray-600">
                                <span>Late / Absent Deduction</span>
                                <span class="font-bold text-rose-600">- ৳ {{ formatMoney(empPayroll.current_fine) }}</span>
                            </div>
                            <div v-if="empPayroll.latest_saved" class="pt-3 mt-3 border-t border-gray-100 flex justify-between items-center text-xs text-gray-500">
                                <span>Last Paid ({{ empPayroll.latest_saved.month_year }})</span>
                                <span class="font-bold text-gray-800">৳ {{ formatMoney(empPayroll.latest_saved.net_salary) }} ({{ empPayroll.latest_saved.payment_address }})</span>
                            </div>
                        </div>
                    </div>

                    <!-- Employee Quick Info Card -->
                    <div v-if="empProfile" class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                        <div class="flex items-center justify-between mb-4 pb-3 border-b border-gray-100">
                            <h3 class="font-bold text-gray-800">My Profile Summary</h3>
                            <Link :href="route('profile.edit')" class="text-xs font-bold text-blue-600 hover:underline">Edit</Link>
                        </div>
                        <div class="space-y-3 text-sm">
                            <div class="flex justify-between gap-2">
                                <span class="text-gray-400">Employee ID</span>
                                <span class="font-mono font-bold text-gray-800">{{ empProfile.emp_id || 'N/A' }}</span>
                            </div>
                            <div class="flex justify-between gap-2">
                                <span class="text-gray-400">Department</span>
                                <span class="font-semibold text-gray-800">{{ empProfile.department || 'General' }}</span>
                            </div>
                            <div class="flex justify-between gap-2">
                                <span class="text-gray-400">Designation</span>
                                <span class="font-semibold text-gray-800">{{ empProfile.designation || 'Employee' }}</span>
                            </div>
                            <div class="flex justify-between gap-2">
                                <span class="text-gray-400">Shift</span>
                                <span class="font-semibold text-indigo-700 text-right">
                                    {{ empProfile.shift?.name || empProfile.shift_type || 'Morning' }}
                                    <span v-if="empProfile.shift?.in_time && empProfile.shift?.out_time" class="block text-[11px] font-mono text-gray-500">
                                        {{ formatTime12h(empProfile.shift.in_time) }} – {{ formatTime12h(empProfile.shift.out_time) }}
                                    </span>
                                </span>
                            </div>
                            <div class="flex justify-between gap-2">
                                <span class="text-gray-400">Phone</span>
                                <span class="font-medium text-gray-800">{{ empProfile.phone || 'Not added' }}</span>
                            </div>
                            <div class="flex justify-between gap-2">
                                <span class="text-gray-400">Joined</span>
                                <span class="font-medium text-gray-800">{{ empProfile.joining_date ? formatShortDate(empProfile.joining_date) : 'N/A' }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Leave Summary Card -->
                    <div v-if="empLeaves" class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                        <h3 class="font-bold text-gray-800 mb-4 pb-3 border-b border-gray-100">Leave Summary</h3>
                        <div class="grid grid-cols-3 gap-2 text-center mb-4">
                            <div class="p-3 rounded-xl bg-emerald-50">
                                <p class="text-xl font-black text-emerald-700">{{ empLeaves.approved_count }}</p>
                                <p class="text-[11px] font-semibold text-emerald-600 mt-0.5">Approved</p>
                            </div>
                            <div class="p-3 rounded-xl bg-amber-50">
                                <p class="text-xl font-black text-amber-600">{{ empLeaves.pending_count }}</p>
                                <p class="text-[11px] font-semibold text-amber-600 mt-0.5">Pending</p>
                            </div>
                            <div class="p-3 rounded-xl bg-rose-50">
                                <p class="text-xl font-black text-rose-600">{{ empLeaves.rejected_count }}</p>
                                <p class="text-[11px] font-semibold text-rose-600 mt-0.5">Rejected</p>
                            </div>
                        </div>
                        <div v-if="Object.keys(empLeaves.by_type || {}).length" class="space-y-2">
                            <div v-for="(days, type) in empLeaves.by_type" :key="type" class="flex justify-between items-center text-xs px-3 py-2 bg-gray-50 rounded-lg">
                                <span class="font-semibold text-gray-700">{{ type }}</span>
                                <span class="font-bold text-indigo-700">{{ days }} day{{ days > 1 ? 's' : '' }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- My Documents Checklist -->
                    <div v-if="empDocuments.length" class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                        <div class="flex items-center justify-between mb-4 pb-3 border-b border-gray-100">
                            <h3 class="font-bold text-gray-800">My Documents</h3>
                            <span class="text-xs font-bold text-indigo-600 bg-indigo-50 px-2.5 py-0.5 rounded-full">
                                {{ uploadedDocumentsCount }} / {{ empDocuments.length }}
                            </span>
                        </div>
                        <div class="space-y-2">
                            <div v-for="doc in empDocuments" :key="doc.label" class="flex items-center justify-between px-3 py-2 rounded-xl border" :class="doc.url ? 'bg-emerald-50/50 border-emerald-100' : 'bg-gray-50 border-gray-100'">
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

            </div>
        </div>
    </AdminLayout>
    
    <!-- Late Reason Modal (Employee Only) -->
    <div v-if="showLateModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm p-4">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl border border-gray-100 animate-fade-in">
            <div class="flex items-center gap-3 mb-4 text-yellow-600">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                <h3 class="text-lg font-bold text-gray-900">You are running late!</h3>
            </div>
            <p class="text-sm text-gray-600 mb-4">Please provide a valid reason for arriving late today so the management can review it.</p>
            
            <textarea 
                v-model="lateReasonText" 
                rows="3" 
                class="w-full border-gray-300 rounded-xl text-sm focus:ring-blue-500 focus:border-blue-500 shadow-sm mb-4" 
                placeholder="E.g., Heavy traffic on the way, personal emergency..."
            ></textarea>

            <div class="flex justify-end gap-3">
                <button @click="showLateModal = false" class="px-4 py-2 bg-gray-100 text-gray-700 text-sm font-bold rounded-lg hover:bg-gray-200 transition">Cancel</button>
                <button @click="handleCheckIn" class="px-5 py-2 bg-blue-600 text-white text-sm font-bold rounded-lg hover:bg-blue-700 transition shadow-sm">Submit & Check In</button>
            </div>
        </div>
    </div>
</template>

<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { usePage, Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref, onMounted, onUnmounted } from 'vue';
import { swalConfirm, swalSuccess } from '@/utils/swal';
import { formatTime12h } from '@/utils/time';

const page = usePage();

// ==========================================
// Admin Token Generation Logic
// ==========================================
const tokenForm = useForm({
    token_name: '',
    access_type: 'read-only'
});

const generateToken = () => {
    tokenForm.post('/api-tokens/generate', {
        preserveScroll: true,
        onSuccess: () => tokenForm.reset(),
    });
};

const revokeToken = async (id) => {
    const confirmed = await swalConfirm({
        title: 'Revoke API Token?',
        text: 'Are you sure you want to revoke this API Token? It will stop working immediately.',
        confirmButtonText: 'Yes, Revoke',
        confirmButtonColor: '#dc2626',
    });
    if (confirmed) {
        router.delete('/api-tokens/' + id + '/revoke', {
            preserveScroll: true
        });
    }
};

// ==========================================
// 🟢 FIXED: Strict Role checking (Admins first)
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
            if (tokenForm.token_name.trim() !== '') return;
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
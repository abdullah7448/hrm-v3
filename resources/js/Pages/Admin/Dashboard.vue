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
             2. EMPLOYEE DASHBOARD CONTENT
        =========================================== -->
        <div v-else class="space-y-6">
            
            <!-- Welcome Banner & Check IN/OUT -->
            <div class="bg-gradient-to-r from-blue-600 to-indigo-700 rounded-2xl p-8 text-white shadow-sm relative overflow-hidden flex flex-col md:flex-row justify-between items-center">
                <div class="relative z-10 mb-6 md:mb-0 text-center md:text-left">
                    <h1 class="text-3xl font-extrabold mb-2">Welcome back, {{ $page.props.auth?.user?.name?.split(' ')[0] || 'User' }}! 👋</h1>
                    <div class="bg-red-500 text-white p-2 font-bold mb-4 rounded inline-block">
                        My Roles: {{ $page.props.auth?.user?.roles }}
                    </div>
                    <p v-if="hasCheckedOut" class="text-blue-100 font-medium">Great job today! Your shift is completed.</p>
                    <p v-else-if="isCheckedIn" class="text-blue-100 font-medium">You are currently clocked in and working.</p>
                    <p v-else class="text-blue-100 font-medium">Ready to start your day? Don't forget to check in.</p>
                    
                    <!-- Action Buttons -->
                    <div v-if="!todayAttendance">
                        <button @click="handleCheckIn" class="mt-6 px-8 py-3 bg-white text-blue-700 hover:bg-gray-50 font-bold rounded-lg shadow transition flex items-center gap-2 mx-auto md:mx-0">
                            <svg class="w-5 h-5 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            Check In Now
                        </button>
                    </div>
                    <div v-else-if="!hasCheckedOut">
                        <button @click="handleCheckOut" class="mt-6 px-8 py-3 bg-red-500 hover:bg-red-600 text-white font-bold rounded-lg shadow transition flex items-center gap-2 mx-auto md:mx-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                            Check Out
                        </button>
                    </div>
                    <div v-else class="mt-6 px-8 py-3 bg-green-500 text-white font-bold rounded-lg shadow mx-auto md:mx-0 inline-flex items-center gap-2 cursor-not-allowed">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                        Shift Completed
                    </div>
                </div>

                <!-- Clock Info -->
                <div class="relative z-10 bg-white/10 backdrop-blur-md border border-white/20 p-5 rounded-xl text-center min-w-[200px]">
                    <p class="text-xs text-blue-100 font-bold uppercase tracking-wider mb-1">Current Time</p>
                    <p class="text-3xl font-black mb-2">{{ currentTime }}</p>
                    <div class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold" :class="isCheckedIn ? 'bg-green-400/20 text-green-100' : 'bg-yellow-400/20 text-yellow-100'">
                        <span class="w-2 h-2 rounded-full mr-2" :class="isCheckedIn ? 'bg-green-400 animate-pulse' : 'bg-yellow-400'"></span>
                        {{ hasCheckedOut ? 'Checked Out' : (isCheckedIn ? 'Checked In' : 'Not Checked In') }}
                    </div>
                </div>
            </div>

            <!-- Monthly Overview Cards -->
            <div v-if="monthlySummary" class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div class="bg-white p-5 rounded-xl border border-gray-100 shadow-sm flex items-center justify-between">
                    <div>
                        <p class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-1">Month</p>
                        <h4 class="text-lg font-black text-gray-800">{{ monthlySummary.month_name }}</h4>
                    </div>
                    <div class="p-3 bg-blue-50 text-blue-600 rounded-lg">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                    </div>
                </div>
                <div class="bg-white p-5 rounded-xl border border-gray-100 shadow-sm flex items-center justify-between">
                    <div>
                        <p class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-1">Total Present</p>
                        <h4 class="text-2xl font-black text-green-600">{{ monthlySummary.present }}</h4>
                    </div>
                    <div class="p-3 bg-green-50 text-green-600 rounded-lg">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </div>
                </div>
                <div class="bg-white p-5 rounded-xl border border-gray-100 shadow-sm flex items-center justify-between">
                    <div>
                        <p class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-1">Total Late</p>
                        <h4 class="text-2xl font-black text-yellow-600">{{ monthlySummary.late }}</h4>
                    </div>
                    <div class="p-3 bg-yellow-50 text-yellow-600 rounded-lg">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </div>
                </div>
                <div class="bg-white p-5 rounded-xl border border-gray-100 shadow-sm flex items-center justify-between">
                    <div>
                        <p class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-1">Total Leaves</p>
                        <h4 class="text-2xl font-black text-red-500">{{ monthlySummary.leave }}</h4>
                    </div>
                    <div class="p-3 bg-red-50 text-red-500 rounded-lg">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </div>
                </div>
            </div>

            <!-- Dashboard Details Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- This Month's Attendance Table -->
                <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center bg-gray-50">
                        <h3 class="font-bold text-gray-800 flex items-center gap-2">
                            <svg class="w-5 h-5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                            This Month's Attendance
                        </h3>
                    </div>
                    <div class="overflow-x-auto max-h-96 custom-scrollbar">
                        <table class="w-full text-left border-collapse">
                            <thead class="sticky top-0 z-10 bg-white">
                                <tr class="border-b border-gray-100 text-gray-500 text-xs uppercase tracking-wider">
                                    <th class="p-4 font-semibold">Date</th>
                                    <th class="p-4 font-semibold">Check In</th>
                                    <th class="p-4 font-semibold">Check Out</th>
                                    <th class="p-4 font-semibold text-center">Status</th>
                                    <th class="p-4 font-semibold">Late Reason / Note</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-50 text-sm">
                                <tr v-for="att in monthlyAttendances" :key="att.date" class="hover:bg-gray-50">
                                    <td class="p-4 font-medium text-gray-900">{{ att.date }}</td>
                                    <td class="p-4 text-gray-600 font-mono">{{ att.check_in || '--:--' }}</td>
                                    <td class="p-4 text-gray-600 font-mono">{{ att.check_out || '--:--' }}</td>
                                    <td class="p-4 text-center">
                                        <span v-if="att.status === 'present'" class="px-2 py-1 bg-green-100 text-green-700 text-xs font-bold rounded capitalize">Present</span>
                                        <span v-else-if="att.status === 'late'" class="px-2 py-1 bg-yellow-100 text-yellow-700 text-xs font-bold rounded capitalize">Late</span>
                                        <span v-else-if="att.status === 'absent'" class="px-2 py-1 bg-red-100 text-red-700 text-xs font-bold rounded capitalize">Absent</span>
                                        <span v-else-if="att.status === 'leave'" class="px-2 py-1 bg-blue-100 text-blue-700 text-xs font-bold rounded capitalize">Leave</span>
                                        <span v-else class="px-2 py-1 bg-gray-100 text-gray-600 text-xs font-bold rounded capitalize">{{ att.status }}</span>
                                    </td>
                                    <td class="p-4 text-gray-600">
                                        <span v-if="att.late_reason" class="text-gray-800 font-medium italic text-xs">
                                            "{{ att.late_reason }}"
                                            <span v-if="att.is_late_approved" class="ml-1 text-[10px] bg-green-100 text-green-700 px-1.5 py-0.5 rounded font-bold">Approved</span>
                                            <span v-else class="ml-1 text-[10px] bg-yellow-100 text-yellow-700 px-1.5 py-0.5 rounded font-bold">Pending</span>
                                        </span>
                                        <Link 
                                            v-else-if="att.status === 'late' && att.id" 
                                            :href="route('my-attendance')"
                                            class="px-2.5 py-1 bg-yellow-500 hover:bg-yellow-600 text-white text-xs font-bold rounded shadow transition inline-block"
                                        >
                                            Add Reason
                                        </Link>
                                        <span v-else class="text-gray-400">--</span>
                                    </td>
                                </tr>
                                <tr v-if="monthlyAttendances.length === 0">
                                    <td colspan="5" class="p-8 text-center text-gray-500 text-sm">No attendance records found for this month yet.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Right Side Widget -->
                <div class="space-y-6">
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                        <h3 class="font-bold text-gray-800 mb-4 pb-2 border-b border-gray-100">Leave Balance</h3>
                        <div class="space-y-3">
                            <div class="flex justify-between items-center p-3 bg-blue-50 rounded-lg">
                                <span class="text-sm font-semibold text-blue-900">Casual Leave</span>
                                <span class="font-black text-blue-700">08 / 10</span>
                            </div>
                            <div class="flex justify-between items-center p-3 bg-red-50 rounded-lg">
                                <span class="text-sm font-semibold text-red-900">Sick Leave</span>
                                <span class="font-black text-red-700">12 / 14</span>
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
// Employee Clock Logic
// ==========================================
const currentTime = ref('');
let timer;
const updateTime = () => {
    currentTime.value = new Date().toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
};
onMounted(() => {
    updateTime();
    timer = setInterval(updateTime, 1000);
});
onUnmounted(() => clearInterval(timer));

const showLateModal = ref(false);
const lateReasonText = ref('');

const todayAttendance = computed(() => page.props.todayAttendance);
const monthlyAttendances = computed(() => page.props.monthlyAttendances || []);
const monthlySummary = computed(() => page.props.monthlySummary);
const isCheckedIn = computed(() => todayAttendance.value && !todayAttendance.value.check_out);
const hasCheckedOut = computed(() => todayAttendance.value && todayAttendance.value.check_out);

const handleCheckIn = () => {
    const now = new Date();
    const currentHour = now.getHours();
    const currentMinute = now.getMinutes();
    const user = typeof page !== 'undefined' ? page.props.auth.user : null;
    let isLateTime = false;

    if (user && user.shift_type === 'evening') {
        isLateTime = (currentHour > 14) || (currentHour === 14 && currentMinute > 10);
    } else {
        isLateTime = (currentHour > 9) || (currentHour === 9 && currentMinute > 10);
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
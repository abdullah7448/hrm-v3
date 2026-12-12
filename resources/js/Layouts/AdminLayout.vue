<template>
    <div class="flex h-screen bg-gray-50 font-sans overflow-hidden">
        
        <!-- Mobile Sidebar Backdrop -->
        <div v-if="sidebarOpen" @click="sidebarOpen = false" class="fixed inset-0 z-[45] bg-black/50 transition-opacity lg:hidden"></div>

        <!-- Sidebar -->
        <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'" class="fixed inset-y-0 left-0 z-50 w-64 bg-gray-900 text-white h-full flex flex-col shadow-2xl transition-transform duration-300 ease-in-out lg:translate-x-0 lg:static lg:inset-auto">
            
            <!-- Logo Area -->
            <div class="flex items-center justify-between h-20 px-5 border-b border-gray-800">
                <Link :href="route('dashboard')" class="flex items-center gap-3 overflow-hidden min-w-0">
                    <template v-if="$page.props.system_settings?.app_logo_url">
                        <img
                            :src="$page.props.system_settings.app_logo_url"
                            :alt="$page.props.system_settings?.app_name || 'Logo'"
                            class="h-12 w-auto max-w-[80px] rounded-lg object-contain shrink-0"
                        />
                        <span class="text-xl font-extrabold tracking-tight text-white truncate">
                            {{ $page.props.system_settings?.app_name || 'BluHRM' }}
                        </span>
                    </template>
                    <span v-else class="text-2xl font-extrabold tracking-wider text-blue-500 truncate">
                        {{ $page.props.system_settings?.app_name && $page.props.system_settings.app_name !== 'BluHRM' ? $page.props.system_settings.app_name : '' }}<template v-if="!$page.props.system_settings?.app_name || $page.props.system_settings.app_name === 'BluHRM'">Blu<span class="text-white">HRM</span></template>
                    </span>
                </Link>
                <!-- Close Button for Mobile -->
                <button @click="sidebarOpen = false" class="lg:hidden text-gray-400 hover:text-white">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>
            <!-- 🟢 সুপার অ্যাডমিন ব্যানার: শুধু তখনই দেখাবে যখন সে কোনো কোম্পানি ম্যানেজ করছে -->
            <div v-if="$page.props.active_company && (hasRole('super_admin') || hasRole('Super Admin'))" class="mx-4 mt-6 p-4 bg-indigo-900 rounded-xl border border-indigo-700 shadow-inner">
                <div class="text-[10px] uppercase tracking-wider text-indigo-300 font-bold mb-1">
                    Currently Managing
                </div>
                <div class="text-white font-bold text-sm truncate mb-3">
                    {{ $page.props.active_company.name }}
                </div>
                
                <!-- Exit Button -->
                <Link :href="route('companies.exit')" method="post" as="button" class="w-full bg-red-500 hover:bg-red-600 text-white text-xs font-bold py-2 px-3 rounded shadow transition-colors text-center flex justify-center items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                    Exit Company
                </Link>
            </div>
            
            <!-- Navigation Links -->
            <div class="overflow-y-auto overflow-x-hidden flex-grow custom-scrollbar">
                <ul class="flex flex-col py-6 space-y-1">
                    <li class="px-6 mb-2 mt-2">
                        <div class="text-xs font-semibold tracking-widest text-gray-400 uppercase">Main Menu</div>
                    </li>
                    
                    <!-- Dashboard -->
                    <li>
                        <Link :href="route('dashboard')" :class="{'bg-gray-800 text-white border-blue-500': route().current('dashboard')}" class="relative flex flex-row items-center h-12 hover:bg-gray-800 text-gray-300 hover:text-white border-l-4 border-transparent hover:border-blue-500 pr-6 pl-4 transition-all">
                            <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                            <span class="ml-3 text-sm font-medium">Dashboard</span>
                        </Link>
                    </li>

                    <!-- =======================================
                         ১. Master Access (Super Admin) Menu 
                    ======================================== -->
                    <template v-if="hasRole('super_admin') || hasRole('Super Admin')">
                        <li class="px-6 mb-2 mt-6"><div class="text-xs font-semibold text-gray-500 uppercase">Master Access</div></li>
                        
                        <!-- Companies -->
                        <li>
                            <Link :href="route('companies.index')" :class="{'bg-gray-800 text-white border-blue-500': route().current('companies.*')}" class="relative flex flex-row items-center h-12 hover:bg-gray-800 text-gray-300 hover:text-white border-l-4 border-transparent hover:border-blue-500 pr-6 pl-4 transition-all">
                                <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                                <span class="ml-3 text-sm font-medium">Companies</span>
                            </Link>
                        </li>

                        <!-- Web Applications -->
                        <li>
                            <Link :href="route('web-applications.index')" :class="{'bg-gray-800 text-white border-blue-500': route().current('web-applications.*')}" class="relative flex flex-row items-center h-12 hover:bg-gray-800 text-gray-300 hover:text-white border-l-4 border-transparent hover:border-blue-500 pr-6 pl-4 transition-all">
                                <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"></path></svg>
                                <span class="ml-3 text-sm font-medium">Web Applications</span>
                            </Link>
                        </li>

                        <!-- Biometric (Global Super Admin Shortcut when not inside a specific company) -->
                        <li v-if="!$page.props.active_company">
                            <Link :href="route('biometric.index')" :class="{'bg-gray-800 text-white border-blue-500': route().current('biometric.*')}" class="relative flex flex-row items-center h-12 hover:bg-gray-800 text-gray-300 hover:text-white border-l-4 border-transparent hover:border-blue-500 pr-6 pl-4 transition-all">
                                <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 11c0 3.517-1.009 6.799-2.753 9.571m-3.44-2.04l.054-.09A13.916 13.916 0 008 11a4 4 0 118 0c0 1.017-.07 2.019-.203 3m-2.118 6.844A21.88 21.88 0 0015.171 17m3.839 1.132c.645-2.266.99-4.659.99-7.132A8 8 0 008 4.07M3 15.364c.64-1.319 1-2.8 1-4.364 0-1.457.39-2.823 1.07-4"></path></svg>
                                <span class="ml-3 text-sm font-medium">Biometric</span>
                            </Link>
                        </li>
                        
                        <!-- Subscriptions -->
                        <li>
                            <a href="#" class="relative flex flex-row items-center h-12 hover:bg-gray-800 text-gray-300 hover:text-white border-l-4 border-transparent hover:border-blue-500 pr-6 pl-4 transition-all">
                                <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path></svg>
                                <span class="ml-3 text-sm font-medium">Subscriptions</span>
                            </a>
                        </li>
                        
                        <!-- System Settings -->
                        <li>
                            <Link :href="route('system-settings.index')" :class="{'bg-gray-800 text-white border-blue-500': route().current('system-settings.*')}" class="relative flex flex-row items-center h-12 hover:bg-gray-800 text-gray-300 hover:text-white border-l-4 border-transparent hover:border-blue-500 pr-6 pl-4 transition-all">
                                <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path></svg>
                                <span class="ml-3 text-sm font-medium">System Settings</span>
                            </Link>
                        </li>
                    </template>

                   <!-- =======================================
                        ২. Company Admin Menu
                    ======================================== -->
                   <template v-if="hasRole('Company Admin') || ((hasRole('super_admin') || hasRole('Super Admin')) && $page.props.active_company)">
                        <li class="px-6 mb-2 mt-6"><div class="text-xs font-semibold text-gray-500 uppercase">Recruitment</div></li>
                        
                        <!-- Applications Link -->
                        <li>
                            <Link :href="route('applications.index')" :class="{'bg-gray-800 text-white border-blue-500': route().current('applications.index')}" class="relative flex flex-row items-center h-12 hover:bg-gray-800 text-gray-300 hover:text-white border-l-4 border-transparent hover:border-blue-500 pr-6 pl-4 transition-all">
                                <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                <span class="ml-3 text-sm font-medium">Job Applications</span>
                            </Link>
                        </li>
                        
                        <li class="px-6 mb-2 mt-4"><div class="text-xs font-semibold text-gray-500 uppercase">HR Management</div></li>
                        
                        <!-- Employees Dropdown Menu -->
                        <li>
                            <button
                                type="button"
                                @click="employeesMenuOpen = !employeesMenuOpen"
                                :class="{'bg-gray-800 text-white border-blue-500': isEmployeesRoute}"
                                class="w-full relative flex flex-row items-center justify-between h-12 hover:bg-gray-800 text-gray-300 hover:text-white border-l-4 border-transparent hover:border-blue-500 pr-4 pl-4 transition-all"
                            >
                                <span class="flex items-center">
                                    <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                                    <span class="ml-3 text-sm font-medium">Employees</span>
                                </span>
                                <svg :class="{'rotate-180': employeesMenuOpen}" class="w-4 h-4 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                </svg>
                            </button>
                            <ul v-show="employeesMenuOpen" class="bg-gray-900/60 border-l-4 border-gray-800">
                                <li>
                                    <Link :href="route('employees.index')" :class="{'text-white bg-gray-800/80 font-semibold': route().current('employees.index')}" class="flex items-center h-10 pl-12 pr-4 text-sm text-gray-300 hover:text-white hover:bg-gray-800 transition-all">
                                        Employee List
                                    </Link>
                                </li>
                                <li>
                                    <Link :href="route('employees.fired')" :class="{'text-white bg-gray-800/80 font-semibold': route().current('employees.fired')}" class="flex items-center h-10 pl-12 pr-4 text-sm text-gray-300 hover:text-white hover:bg-gray-800 transition-all">
                                        Fire Employee
                                    </Link>
                                </li>
                                <li>
                                    <Link :href="route('employees.resigned')" :class="{'text-white bg-gray-800/80 font-semibold': route().current('employees.resigned')}" class="flex items-center h-10 pl-12 pr-4 text-sm text-gray-300 hover:text-white hover:bg-gray-800 transition-all">
                                        Resign Employee
                                    </Link>
                                </li>
                            </ul>
                        </li>
                        <!-- Email Template Link -->
                        <li>
                            <Link :href="route('email-templates.index')" :class="{'bg-gray-800 text-white border-blue-500': route().current('email-templates.index')}" class="relative flex flex-row items-center h-12 hover:bg-gray-800 text-gray-300 hover:text-white border-l-4 border-transparent hover:border-blue-500 pr-6 pl-4 transition-all">
                                <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                                <span class="ml-3 text-sm font-medium">Email Template</span>
                            </Link>
                        </li>
                        <!-- Departments Link -->
                        <li>
                            <Link :href="route('departments.index')" 
                                :class="{'bg-gray-800 text-white border-blue-500': route().current('departments.index')}" 
                                class="relative flex flex-row items-center h-12 hover:bg-gray-800 text-gray-300 hover:text-white border-l-4 border-transparent hover:border-blue-500 pr-6 pl-4 transition-all">
                                <!-- Simple Folder/Hierarchy Icon -->
                                <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 002-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                                </svg>
                                <span class="ml-3 text-sm font-medium">Departments</span>
                            </Link>
                        </li>

                        <!-- Job Positions Link -->
                        <li>
                            <Link :href="route('positions.index')" :class="{'bg-gray-800 text-white border-blue-500': route().current('positions.index')}" class="relative flex flex-row items-center h-12 hover:bg-gray-800 text-gray-300 hover:text-white border-l-4 border-transparent hover:border-blue-500 pr-6 pl-4 transition-all">
                                <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                                <span class="ml-3 text-sm font-medium">Job Positions</span>
                            </Link>
                        </li>

                        <!-- Shifts Management Link -->
                        <li>
                            <Link :href="route('shifts.index')" :class="{'bg-gray-800 text-white border-blue-500': route().current('shifts.*')}" class="relative flex flex-row items-center h-12 hover:bg-gray-800 text-gray-300 hover:text-white border-l-4 border-transparent hover:border-blue-500 pr-6 pl-4 transition-all">
                                <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                <span class="ml-3 text-sm font-medium">Shifts</span>
                            </Link>
                        </li>

                        <!-- Daily Attendance Link -->
                        <li>
                            <Link :href="route('company.attendance.today')" :class="{'bg-gray-800 text-white border-blue-500': route().current('company.attendance.today')}" class="relative flex flex-row items-center h-12 hover:bg-gray-800 text-gray-300 hover:text-white border-l-4 border-transparent hover:border-blue-500 pr-6 pl-4 transition-all">
                                <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                <span class="ml-3 text-sm font-medium">Daily Attendance</span>
                            </Link>
                        </li>

                        <!-- Biometric Attendance Devices & Logs -->
                        <li>
                            <Link :href="route('biometric.index')" :class="{'bg-gray-800 text-white border-blue-500': route().current('biometric.*')}" class="relative flex flex-row items-center h-12 hover:bg-gray-800 text-gray-300 hover:text-white border-l-4 border-transparent hover:border-blue-500 pr-6 pl-4 transition-all">
                                <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 11c0 3.517-1.009 6.799-2.753 9.571m-3.44-2.04l.054-.09A13.916 13.916 0 008 11a4 4 0 118 0c0 1.017-.07 2.019-.203 3m-2.118 6.844A21.88 21.88 0 0015.171 17m3.839 1.132c.645-2.266.99-4.659.99-7.132A8 8 0 008 4.07M3 15.364c.64-1.319 1-2.8 1-4.364 0-1.457.39-2.823 1.07-4"></path></svg>
                                <span class="ml-3 text-sm font-medium">Biometric</span>
                            </Link>
                        </li>

                        <!-- Tasks (Assign & Review) -->
                        <li>
                            <Link :href="route('tasks.index')" :class="{'bg-gray-800 text-white border-blue-500': route().current('tasks.*')}" class="relative flex flex-row items-center h-12 hover:bg-gray-800 text-gray-300 hover:text-white border-l-4 border-transparent hover:border-blue-500 pr-6 pl-4 transition-all">
                                <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path></svg>
                                <span class="ml-3 text-sm font-medium">Tasks</span>
                            </Link>
                        </li>

                        <!-- Employee Performance Scores -->
                        <li>
                            <Link :href="route('performance.index')" :class="{'bg-gray-800 text-white border-blue-500': route().current('performance.*')}" class="relative flex flex-row items-center h-12 hover:bg-gray-800 text-gray-300 hover:text-white border-l-4 border-transparent hover:border-blue-500 pr-6 pl-4 transition-all">
                                <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>
                                <span class="ml-3 text-sm font-medium">Performance</span>
                            </Link>
                        </li>

                        <!-- Monthly KPI Report -->
                        <li>
                            <Link :href="route('kpi.index')" :class="{'bg-gray-800 text-white border-blue-500': route().current('kpi.*')}" class="relative flex flex-row items-center h-12 hover:bg-gray-800 text-gray-300 hover:text-white border-l-4 border-transparent hover:border-blue-500 pr-6 pl-4 transition-all">
                                <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z"></path></svg>
                                <span class="ml-3 text-sm font-medium">KPI Report</span>
                            </Link>
                        </li>

                        <!-- Leave Requests Link (Admin View) -->
                        <li>
                            <Link :href="route('leaves.index')" :class="{'bg-gray-800 text-white border-blue-500': route().current('leaves.index')}" class="relative flex flex-row items-center h-12 hover:bg-gray-800 text-gray-300 hover:text-white border-l-4 border-transparent hover:border-blue-500 pr-6 pl-4 transition-all">
                                <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                <span class="ml-3 text-sm font-medium">Leave Requests</span>
                            </Link>
                        </li>
                    </template>

                    <!-- =======================================
                        ৩. Employee Menu (শুধু এমপ্লয়িরা দেখবে)
                    ======================================== -->
                    <template v-if="hasRole('Employee')">
                        <li class="px-6 mb-2 mt-6"><div class="text-xs font-semibold text-gray-500 uppercase">My Workspace</div></li>
                            
                       <!-- My Attendance -->
                        <li>
                            <Link :href="route('my-attendance')" :class="{'bg-gray-800 text-white border-blue-500': route().current('my-attendance')}" class="relative flex flex-row items-center h-12 hover:bg-gray-800 text-gray-300 hover:text-white border-l-4 border-transparent hover:border-blue-500 pr-6 pl-4 transition-all">
                                <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                <span class="ml-3 text-sm font-medium">My Attendance</span>
                            </Link>
                        </li>

                        <!-- My Tasks & Score -->
                        <li>
                            <Link :href="route('my-tasks')" :class="{'bg-gray-800 text-white border-blue-500': route().current('my-tasks')}" class="relative flex flex-row items-center h-12 hover:bg-gray-800 text-gray-300 hover:text-white border-l-4 border-transparent hover:border-blue-500 pr-6 pl-4 transition-all">
                                <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path></svg>
                                <span class="ml-3 text-sm font-medium">My Tasks & Score</span>
                            </Link>
                        </li>

                        <!-- My KPI -->
                        <li>
                            <Link :href="route('my-kpi')" :class="{'bg-gray-800 text-white border-blue-500': route().current('my-kpi')}" class="relative flex flex-row items-center h-12 hover:bg-gray-800 text-gray-300 hover:text-white border-l-4 border-transparent hover:border-blue-500 pr-6 pl-4 transition-all">
                                <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z"></path></svg>
                                <span class="ml-3 text-sm font-medium">My KPI</span>
                            </Link>
                        </li>

                        <!-- Leave & Holidays (Employee View) -->
                        <li>
                            <Link :href="route('leaves.index')" :class="{'bg-gray-800 text-white border-blue-500': route().current('leaves.index')}" class="relative flex flex-row items-center h-12 hover:bg-gray-800 text-gray-300 hover:text-white border-l-4 border-transparent hover:border-blue-500 pr-6 pl-4 transition-all">
                                <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                <span class="ml-3 text-sm font-medium">Leave & Holidays</span>
                            </Link>
                        </li>
                        
                        <!-- My Documents -->
                        <li>
                            <Link href="#" class="relative flex flex-row items-center h-12 hover:bg-gray-800 text-gray-300 hover:text-white border-l-4 border-transparent hover:border-blue-500 pr-6 pl-4 transition-all">
                                <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                <span class="ml-3 text-sm font-medium">My Documents</span>
                            </Link>
                        </li>
                    </template>

                </ul>
            </div>
            
            <!-- User Profile & Logout (🟢 FIXED: Added safe optional chaining) -->
          <!-- User Profile & Logout -->
            <div class="p-5 border-t border-gray-800 bg-gray-950">
                <div class="flex items-center mb-4">
                    <div class="h-10 w-10 rounded-full bg-blue-600 flex items-center justify-center font-bold text-white uppercase shadow-lg overflow-hidden shrink-0 ring-2 ring-blue-500/40">
                        <img
                            v-if="$page.props.auth?.user?.photo"
                            :src="$page.props.auth.user.photo"
                            :alt="$page.props.auth?.user?.name || 'User'"
                            class="w-full h-full object-cover"
                        />
                        <span v-else>{{ $page.props.auth?.user?.name?.charAt(0) || 'U' }}</span>
                    </div>
                    <div class="ml-3 overflow-hidden">
                        <p class="text-sm font-medium text-white truncate">{{ $page.props.auth?.user?.name || 'Guest User' }}</p>
                        <p class="text-xs text-gray-400 mt-1 truncate">{{ userRoleName }}</p>
                    </div>
                </div>
                
                <!-- Action Buttons (Profile & Logout) -->
                <div class="flex flex-col gap-2">
                    <!-- Profile Button -->
                    <Link :href="route('profile.edit')" class="w-full py-2 flex justify-center items-center gap-2 bg-gray-800 hover:bg-gray-700 text-white text-sm font-medium rounded transition-colors shadow border border-gray-700">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                        Profile
                    </Link>
                    
                    <!-- Logout Button -->
                    <Link :href="route('logout')" method="post" as="button" class="w-full py-2 flex justify-center items-center gap-2 bg-red-600 hover:bg-red-700 text-white text-sm font-medium rounded transition-colors shadow border border-red-700">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                        Logout
                    </Link>
                </div>
            </div>
        </aside>

        <!-- Main Content Area -->
        <main class="flex-1 flex flex-col h-screen overflow-y-auto">
            
            <!-- Header with Mobile Hamburger Toggle Button -->
            <!-- z-40: above page content (heroes use z-10/z-20), below modals (z-50) -->
            <header class="bg-white/95 backdrop-blur shadow-sm sticky top-0 z-40 flex items-center justify-between px-6 lg:px-10 py-5 min-h-[6rem]">
                <div class="flex items-center gap-4 flex-1 min-w-0">
                    <!-- Hamburger Toggle Button (Mobile Only) -->
                    <button @click="sidebarOpen = !sidebarOpen" class="text-gray-500 hover:text-gray-700 lg:hidden focus:outline-none shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path></svg>
                    </button>

                    <div class="text-2xl font-bold text-gray-800 flex-1 min-w-0">
                        <slot name="header">Dashboard</slot>
                    </div>
                </div>
            </header>
            
            <div class="p-6 lg:p-8">
                <slot />
            </div>
        </main>
        
    </div>
</template>

<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { ref, computed, watch } from 'vue';
import { swalSuccess, swalError } from '@/utils/swal';
import { useTipsoiAutoSync } from '@/composables/useTipsoiAutoSync';

// Global throttled Tipsoi Cloud auto-sync across all logged-in pages (every 20s)
useTipsoiAutoSync();

const page = usePage();
const sidebarOpen = ref(false); // Mobile sidebar toggle state
const isEmployeesRoute = computed(() => route().current('employees.*'));
const employeesMenuOpen = ref(route().current('employees.*'));

watch(
    () => page.props.flash,
    (flash) => {
        if (flash?.success) {
            swalSuccess(flash.success);
        } else if (flash?.error) {
            swalError(flash.error);
        }
    },
    { immediate: true }
);

const hasRole = (roleName) => {
    const roles = page.props.auth?.user?.roles;
    
    // রোল না থাকলে সরাসরি false
    if (!roles) return false;
    
    // ব্যাকএন্ড থেকে Object বা Array যেভাবেই আসুক, সেটাকে পিওর Array-তে কনভার্ট করা
    const roleArray = Array.isArray(roles) ? roles : Object.values(roles);
    
    // কেস-ইনসেনসিটিভ চেক (যাতে 'super_admin' আর 'Super Admin' দুটোর জন্যই কাজ করে)
    return roleArray.some(r => String(r).toLowerCase() === String(roleName).toLowerCase());
};

// Profile Role Name (🟢 FIXED: Added safe optional chaining)
const userRoleName = computed(() => {
    const roles = page.props.auth?.user?.roles || [];
    const roleArray = Object.values(roles);
    return roleArray.length > 0 ? roleArray[0] : 'User';
});
</script>

<style scoped>
.custom-scrollbar::-webkit-scrollbar { width: 6px; }
.custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
.custom-scrollbar::-webkit-scrollbar-thumb { background: #374151; border-radius: 10px; }
.custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #4b5563; }
</style>
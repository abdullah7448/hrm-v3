<template>
    <AdminLayout>
        <template #header>
            <div class="flex flex-nowrap justify-between items-center gap-3 w-full">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="truncate">Biometric Attendance</span>
                    <button
                        type="button"
                        @click="isLivePolling = !isLivePolling"
                        :class="isLivePolling
                            ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                            : 'bg-gray-100 text-gray-500 border-gray-200'"
                        class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full text-sm font-bold border transition shrink-0"
                        title="Toggle live 2-second auto-refresh"
                    >
                        <span class="w-2 h-2 rounded-full" :class="isLivePolling ? 'bg-emerald-500 animate-ping' : 'bg-gray-400'"></span>
                        <span>{{ isLivePolling ? 'LIVE' : 'Paused' }}</span>
                    </button>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <button
                        type="button"
                        @click="fetchLiveFeed(true)"
                        class="px-5 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 border border-gray-200 rounded-xl text-sm font-bold transition whitespace-nowrap focus:outline-none"
                    >
                        Refresh
                    </button>
                    <button
                        type="button"
                        @click="openAddModal"
                        class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 rounded-xl text-sm font-bold shadow-sm transition inline-flex items-center gap-2 shrink-0 whitespace-nowrap"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                        Add Biometric Device
                    </button>
                </div>
            </div>
        </template>

        <div class="space-y-6">

            <!-- Instant Live Punch Toast Banner -->
            <div
                v-if="latestPunchBanner"
                class="bg-emerald-600 text-white px-5 py-3.5 rounded-2xl shadow-lg flex flex-wrap items-center justify-between gap-3"
            >
                <div class="flex items-center gap-3">
                    <div class="relative shrink-0">
                        <div class="w-11 h-11 rounded-full bg-white/20 border-2 border-white/70 flex items-center justify-center font-extrabold text-sm overflow-hidden shadow">
                            <img
                                v-if="latestPunchBanner.user?.photo"
                                :src="`/storage/${latestPunchBanner.user.photo}`"
                                :alt="latestPunchBanner.user.name"
                                class="w-full h-full object-cover"
                            />
                            <span v-else>{{ latestPunchBanner.user?.name?.charAt(0) || '?' }}</span>
                        </div>
                        <span class="w-3 h-3 rounded-full bg-white border-2 border-emerald-600 absolute -bottom-0.5 -right-0.5 animate-ping"></span>
                    </div>
                    <div class="text-sm">
                        <div class="font-extrabold">New Live Punch Detected!</div>
                        <div class="text-xs text-emerald-50 mt-0.5">
                            {{ latestPunchBanner.user?.name || `Enroll ID: ${latestPunchBanner.enroll_id}` }}
                            · {{ formatDateTime(latestPunchBanner.punch_time) }}
                            ({{ latestPunchBanner.status.replace('_', ' ') }})
                        </div>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <Link
                        v-if="latestPunchBanner.user?.id"
                        :href="route('employees.show', latestPunchBanner.user.id)"
                        class="px-3 py-1.5 bg-white/15 hover:bg-white/25 text-white text-xs font-bold rounded-lg transition"
                    >
                        View Profile
                    </Link>
                    <button
                        type="button"
                        @click="activeTab = 'logs'; latestPunchBanner = null"
                        class="px-3 py-1.5 bg-white text-emerald-700 text-xs font-extrabold rounded-lg"
                    >
                        View Log
                    </button>
                </div>
            </div>

            <!-- Hero Setup Status Banner -->
            <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-blue-900 p-6 text-white shadow-xl border border-indigo-800/40">
                <div class="pointer-events-none absolute -top-20 -right-16 w-64 h-64 rounded-full bg-blue-500/20 blur-3xl"></div>
                <div class="relative z-10 flex flex-col lg:flex-row items-start lg:items-center justify-between gap-5">
                    <div class="flex items-start gap-4">
                        <div class="w-14 h-14 rounded-2xl bg-blue-500/20 border border-blue-400/30 text-blue-200 flex items-center justify-center shrink-0">
                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 11c0 3.517-1.009 6.799-2.753 9.571m-3.44-2.04l.054-.09A13.916 13.916 0 008 11a4 4 0 118 0c0 1.017-.07 2.019-.203 3m-2.118 6.844A21.88 21.88 0 0015.171 17m3.839 1.132c.645-2.266.99-4.659.99-7.132A8 8 0 008 4.07M3 15.364c.64-1.319 1-2.8 1-4.364 0-1.457.39-2.823 1.07-4"></path></svg>
                        </div>
                        <div>
                            <h2 class="text-xl font-black tracking-tight">Direct WebSocket Fingerprint Attendance</h2>
                            <p class="text-xs text-blue-200 mt-1 max-w-2xl">
                                Connect your fingerprint device directly using <strong class="text-white">Server/Client Mode: WebSocket</strong> and your device's <strong class="text-white">Cloud ID</strong> (e.g. <code class="bg-white/10 px-1.5 py-0.5 rounded font-mono">P4060645</code>). Every punch automatically updates <code class="bg-white/10 px-1.5 py-0.5 rounded font-mono">/company/attendance/today</code>.
                            </p>
                        </div>
                    </div>

                    <div class="bg-white/10 backdrop-blur-md border border-white/15 rounded-2xl px-4 py-3 text-xs shrink-0 w-full lg:w-auto space-y-1.5">
                        <p class="text-[10px] uppercase tracking-wider text-blue-200 font-bold">
                            Device Web Server URL {{ wsConfig.is_live_server ? '(Live VPS)' : '(Local LAN)' }}
                        </p>
                        <div class="flex items-center justify-between gap-2">
                            <code class="font-mono text-sm font-bold text-emerald-300">{{ wsConfig.ws_url }}</code>
                            <button type="button" @click="copyText(wsConfig.ws_url, 'WebSocket URL copied!')" class="px-2 py-1 bg-white/15 hover:bg-white/25 rounded-lg text-[11px] font-bold">Copy</button>
                        </div>
                        <div v-if="wsConfig.wss_url && wsConfig.wss_url !== wsConfig.ws_url" class="flex items-center justify-between gap-2 pt-1 border-t border-white/10 text-[11px] text-blue-200">
                            <span>TLS / SSL Mode: <code class="font-mono text-sky-300 font-semibold">{{ wsConfig.wss_url }}</code></span>
                            <button type="button" @click="copyText(wsConfig.wss_url, 'WSS TLS URL copied!')" class="px-1.5 py-0.5 bg-white/10 hover:bg-white/20 rounded text-[10px] font-bold">Copy</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 4 KPI Cards -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
                    <p class="text-xs font-bold text-gray-500 uppercase tracking-wider">Registered Devices</p>
                    <h4 class="text-3xl font-black text-gray-900 mt-1">{{ liveDevices.length }}</h4>
                    <p class="text-xs text-emerald-600 font-semibold mt-1">{{ onlineDevicesCount }} online now</p>
                </div>
                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
                    <p class="text-xs font-bold text-gray-500 uppercase tracking-wider">Mapped Employees</p>
                    <h4 class="text-3xl font-black text-indigo-600 mt-1">{{ mappedEmployeesCount }} / {{ employees.length }}</h4>
                    <p class="text-xs text-gray-400 mt-1">Have device Enroll ID</p>
                </div>
                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
                    <p class="text-xs font-bold text-gray-500 uppercase tracking-wider">Processed Punches</p>
                    <h4 class="text-3xl font-black text-emerald-600 mt-1">{{ processedLogsCount }}</h4>
                    <p class="text-xs text-gray-400 mt-1">Recent 100 log window</p>
                </div>
                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
                    <p class="text-xs font-bold text-gray-500 uppercase tracking-wider">Unmatched Alerts</p>
                    <h4 class="text-3xl font-black text-amber-500 mt-1">{{ unmatchedLogsCount }}</h4>
                    <p class="text-xs text-gray-400 mt-1">Needs Enroll ID or Device</p>
                </div>
            </div>

            <!-- Section Tabs -->
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
                <div class="px-6 pt-4 border-b border-gray-100 bg-gray-50/70 flex flex-wrap gap-2">
                    <button
                        v-for="tab in tabs"
                        :key="tab.key"
                        type="button"
                        @click="activeTab = tab.key"
                        :class="activeTab === tab.key
                            ? 'border-blue-600 text-blue-700 bg-white font-extrabold'
                            : 'border-transparent text-gray-500 hover:text-gray-800 font-semibold'"
                        class="px-4 py-3 text-sm border-b-2 rounded-t-xl transition flex items-center gap-2"
                    >
                        <span>{{ tab.label }}</span>
                        <span v-if="tab.badge !== undefined" class="px-2 py-0.5 text-[11px] rounded-full bg-gray-100 text-gray-700 font-bold">
                            {{ tab.badge }}
                        </span>
                    </button>
                </div>

                <!-- ==========================================
                     TAB 1: DEVICES
                =========================================== -->
                <div v-if="activeTab === 'devices'" class="p-6">
                    <div v-if="liveDevices.length" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div
                            v-for="device in liveDevices"
                            :key="device.id"
                            class="border border-gray-200 rounded-2xl p-5 hover:border-blue-300 transition bg-white flex flex-col justify-between gap-4"
                        >
                            <div>
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <span
                                                class="w-2.5 h-2.5 rounded-full"
                                                :class="device.is_online ? 'bg-emerald-500 animate-pulse' : 'bg-gray-300'"
                                            ></span>
                                            <h3 class="font-extrabold text-gray-900 text-base">{{ device.name }}</h3>
                                        </div>
                                        <div class="flex flex-wrap items-center gap-2 mt-1.5">
                                            <span class="px-2.5 py-0.5 rounded-lg bg-indigo-50 text-indigo-700 border border-indigo-100 text-xs font-mono font-bold">
                                                Cloud ID: {{ device.cloud_id }}
                                            </span>
                                            <span v-if="device.company" class="px-2.5 py-0.5 rounded-lg bg-slate-100 text-slate-700 text-xs font-semibold">
                                                {{ device.company.name }}
                                            </span>
                                        </div>
                                    </div>
                                    <button
                                        type="button"
                                        @click="toggleDevice(device)"
                                        :class="device.is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-500'"
                                        class="px-3 py-1 rounded-full text-xs font-bold"
                                    >
                                        {{ device.is_active ? 'Active' : 'Inactive' }}
                                    </button>
                                </div>

                                <div class="grid grid-cols-2 gap-2 mt-4 text-xs bg-slate-50 rounded-xl p-3 border border-slate-100">
                                    <div>
                                        <span class="text-gray-400 block">Status</span>
                                        <span class="font-bold" :class="device.is_online ? 'text-emerald-600' : 'text-gray-600'">
                                            {{ device.is_online ? 'Online (Connected)' : 'Offline' }}
                                        </span>
                                    </div>
                                    <div>
                                        <span class="text-gray-400 block">Location</span>
                                        <span class="font-semibold text-gray-800">{{ device.location || 'Not set' }}</span>
                                    </div>
                                    <div>
                                        <span class="text-gray-400 block">Model / Firmware</span>
                                        <span class="font-mono text-gray-700">{{ device.model_name || 'Auto-detect' }} {{ device.firmware_version ? `(${device.firmware_version})` : '' }}</span>
                                    </div>
                                    <div>
                                        <span class="text-gray-400 block">IP / Last Seen</span>
                                        <span class="font-mono text-gray-700">{{ device.ip_address || '--' }}</span>
                                        <span v-if="device.last_seen_at" class="block text-[10px] text-gray-400">{{ formatDateTime(device.last_seen_at) }}</span>
                                    </div>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-gray-100">
                                <span class="text-xs text-gray-400">
                                    Total Punches: <strong class="text-gray-700">{{ device.logs_count || 0 }}</strong>
                                </span>
                                <div class="flex items-center gap-2">
                                    <button
                                        type="button"
                                        @click="prefillSimulator(device)"
                                        class="px-3 py-1.5 bg-cyan-50 hover:bg-cyan-100 text-cyan-700 border border-cyan-200 rounded-lg text-xs font-bold"
                                    >
                                        Test Punch
                                    </button>
                                    <button
                                        type="button"
                                        @click="openEditModal(device)"
                                        class="px-3 py-1.5 bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200 rounded-lg text-xs font-bold"
                                    >
                                        Edit
                                    </button>
                                    <button
                                        type="button"
                                        @click="deleteDevice(device)"
                                        class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 rounded-lg text-xs font-bold"
                                    >
                                        Delete
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div v-else class="p-10 text-center bg-slate-50 rounded-2xl border border-dashed border-gray-300">
                        <p class="font-bold text-gray-800 text-base">No biometric devices registered yet.</p>
                        <p class="text-xs text-gray-500 mt-1">Register your fingerprint machine using its <code class="bg-white px-1.5 py-0.5 rounded border font-mono">Cloud ID</code> (e.g. <code class="bg-white px-1.5 py-0.5 rounded border font-mono">P4060645</code>).</p>
                        <button
                            type="button"
                            @click="openAddModal"
                            class="mt-4 px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold rounded-xl shadow-sm"
                        >
                            + Register First Device
                        </button>
                    </div>
                </div>

                <!-- ==========================================
                     TAB 2: EMPLOYEE ENROLL ID MAPPING
                =========================================== -->
                <div v-if="activeTab === 'mapping'" class="p-6 space-y-4">
                    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
                        <div>
                            <h3 class="font-bold text-gray-900">Employee Device & Telegram Mapping</h3>
                            <p class="text-xs text-gray-500">Enter each employee's machine <strong>Enroll ID</strong> and <strong>Telegram @username / User ID</strong> so biometric punches match and tag them in the Telegram group automatically.</p>
                        </div>
                        <input
                            v-model="employeeSearch"
                            type="text"
                            placeholder="Search employee or @telegram..."
                            class="w-full sm:w-64 px-3.5 py-2 border-gray-300 rounded-xl text-sm focus:ring-blue-500 focus:border-blue-500"
                        />
                    </div>

                    <div class="overflow-x-auto border border-gray-100 rounded-xl">
                        <table class="w-full text-left border-collapse text-sm">
                            <thead class="bg-gray-50 border-b border-gray-100 text-gray-500 text-xs uppercase">
                                <tr>
                                    <th class="p-4 font-semibold">Employee</th>
                                    <th class="p-4 font-semibold">EMP ID / Shift</th>
                                    <th class="p-4 font-semibold">Device Enroll ID</th>
                                    <th class="p-4 font-semibold">RFID Card</th>
                                    <th class="p-4 font-semibold">Telegram ID / @username</th>
                                    <th class="p-4 font-semibold text-right">Save</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <tr v-for="emp in filteredEmployees" :key="emp.id" class="hover:bg-slate-50/70">
                                    <td class="p-4">
                                        <div class="flex items-center gap-3">
                                            <div class="w-9 h-9 rounded-full bg-blue-100 text-blue-700 font-bold text-xs flex items-center justify-center overflow-hidden shrink-0">
                                                <img v-if="emp.photo" :src="`/storage/${emp.photo}`" :alt="emp.name" class="w-full h-full object-cover" />
                                                <span v-else>{{ emp.name?.charAt(0) }}</span>
                                            </div>
                                            <div>
                                                <Link :href="route('employees.show', emp.id)" class="font-bold text-gray-900 hover:text-blue-600 transition">
                                                    {{ emp.name }}
                                                </Link>
                                                <div class="text-xs text-gray-500">{{ emp.designation || emp.email }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="p-4 text-xs">
                                        <div class="font-mono font-bold text-gray-800">{{ emp.emp_id || '--' }}</div>
                                        <div class="text-gray-400 capitalize">{{ emp.shift_type || 'morning' }} shift</div>
                                    </td>
                                    <td class="p-4">
                                        <input
                                            v-model="mappingEdits[emp.id].tipsoi_identifier"
                                            type="text"
                                            placeholder="e.g. 1 or 101"
                                            class="w-32 px-3 py-1.5 border border-gray-300 rounded-lg text-sm font-mono focus:ring-blue-500 focus:border-blue-500"
                                        />
                                    </td>
                                    <td class="p-4">
                                        <input
                                            v-model="mappingEdits[emp.id].rfid"
                                            type="text"
                                            placeholder="Optional RFID"
                                            class="w-32 px-3 py-1.5 border border-gray-300 rounded-lg text-sm font-mono focus:ring-blue-500 focus:border-blue-500"
                                        />
                                    </td>
                                    <td class="p-4">
                                        <input
                                            v-model="mappingEdits[emp.id].telegram_id"
                                            type="text"
                                            placeholder="@username or ID"
                                            class="w-40 px-3 py-1.5 border border-sky-300 rounded-lg text-sm font-mono focus:ring-sky-500 focus:border-sky-500"
                                        />
                                    </td>
                                    <td class="p-4 text-right">
                                        <button
                                            type="button"
                                            @click="saveMapping(emp.id)"
                                            class="px-4 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-lg shadow-sm transition whitespace-nowrap"
                                        >
                                            Save ID
                                        </button>
                                    </td>
                                </tr>
                                <tr v-if="filteredEmployees.length === 0">
                                    <td colspan="6" class="p-8 text-center text-gray-400">No employees found.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- ==========================================
                     TAB 3: LIVE PUNCH LOGS & TEST SIMULATOR
                =========================================== -->
                <div v-if="activeTab === 'logs'" class="p-6 space-y-6">
                    <!-- Test Punch Simulator -->
                    <div class="bg-slate-50 border border-slate-200 rounded-2xl p-5">
                        <h3 class="text-sm font-extrabold text-gray-800 mb-3">Test Punch Simulator (Verify Attendance Sync Anytime)</h3>
                        <form @submit.prevent="submitSimulatePunch" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                            <div>
                                <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Device Cloud ID</label>
                                <select v-if="liveDevices.length" v-model="simForm.cloud_id" required class="w-full rounded-xl border-gray-300 text-sm font-mono">
                                    <option value="" disabled>Select Device</option>
                                    <option v-for="d in liveDevices" :key="d.id" :value="d.cloud_id">{{ d.name }} ({{ d.cloud_id }})</option>
                                </select>
                                <input v-else v-model="simForm.cloud_id" type="text" required placeholder="P4060645" class="w-full rounded-xl border-gray-300 text-sm font-mono" />
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Enroll ID</label>
                                <input v-model="simForm.enroll_id" type="text" required placeholder="e.g. 101" class="w-full rounded-xl border-gray-300 text-sm font-mono" />
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Punch Time</label>
                                <input v-model="simForm.punch_time" type="datetime-local" class="w-full rounded-xl border-gray-300 text-sm" />
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Verify Mode</label>
                                <select v-model="simForm.verify_mode" class="w-full rounded-xl border-gray-300 text-sm">
                                    <option value="fingerprint">Fingerprint</option>
                                    <option value="card">RFID Card</option>
                                    <option value="face">Face</option>
                                </select>
                            </div>
                            <button type="submit" :disabled="simForm.processing" class="px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-extrabold rounded-xl shadow-sm">
                                {{ simForm.processing ? 'Sending...' : 'Send Test Punch' }}
                            </button>
                        </form>
                    </div>

                    <!-- Live Status Strip & Clear All Button -->
                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-gray-500 px-1">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full" :class="isLivePolling ? 'bg-emerald-500 animate-pulse' : 'bg-gray-300'"></span>
                            <span>
                                {{ isLivePolling ? 'Auto-updating every 2 seconds — scan your finger to see it live!' : 'Live auto-refresh paused' }}
                            </span>
                        </div>
                        <div class="flex items-center gap-3">
                            <span v-if="lastSyncedLabel" class="font-mono text-gray-400">Last checked: {{ lastSyncedLabel }}</span>
                            <button
                                v-if="liveLogs.length > 0"
                                type="button"
                                @click="clearAllLogs"
                                class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 rounded-lg text-xs font-bold transition"
                            >
                                Clear All Logs
                            </button>
                        </div>
                    </div>

                    <!-- Logs Table -->
                    <div class="overflow-x-auto border border-gray-100 rounded-xl">
                        <table class="w-full text-left border-collapse text-sm">
                            <thead class="bg-gray-50 border-b border-gray-100 text-gray-500 text-xs uppercase">
                                <tr>
                                    <th class="p-4 font-semibold">Punch Time</th>
                                    <th class="p-4 font-semibold">Device / Cloud ID</th>
                                    <th class="p-4 font-semibold">Enroll ID</th>
                                    <th class="p-4 font-semibold">Employee</th>
                                    <th class="p-4 font-semibold">Status</th>
                                    <th class="p-4 font-semibold text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <tr
                                    v-for="log in liveLogs"
                                    :key="log.id"
                                    :class="highlightedLogIds.includes(log.id) ? 'bg-emerald-50 transition-colors duration-700' : 'hover:bg-slate-50/70'"
                                >
                                    <td class="p-4 font-mono text-xs text-gray-700 whitespace-nowrap">{{ formatDateTime(log.punch_time) }}</td>
                                    <td class="p-4 text-xs">
                                        <div class="font-bold text-gray-800">{{ log.device?.name || 'Unregistered' }}</div>
                                        <div class="font-mono text-gray-400">{{ log.cloud_id }}</div>
                                    </td>
                                    <td class="p-4 font-mono font-bold text-indigo-700 text-xs">{{ log.enroll_id }}</td>
                                    <td class="p-4 text-xs">
                                        <div v-if="log.user" class="flex items-center gap-3">
                                            <Link
                                                :href="route('employees.show', log.user.id)"
                                                class="w-10 h-10 rounded-full bg-blue-100 text-blue-700 font-bold text-xs flex items-center justify-center overflow-hidden shrink-0 border-2 border-white shadow-sm ring-1 ring-blue-100 hover:ring-blue-400 transition"
                                                :title="`View ${log.user.name}'s profile`"
                                            >
                                                <img
                                                    v-if="log.user.photo"
                                                    :src="`/storage/${log.user.photo}`"
                                                    :alt="log.user.name"
                                                    class="w-full h-full object-cover"
                                                />
                                                <span v-else>{{ log.user.name?.charAt(0)?.toUpperCase() || 'U' }}</span>
                                            </Link>
                                            <div class="min-w-0">
                                                <Link
                                                    :href="route('employees.show', log.user.id)"
                                                    class="font-bold text-gray-900 hover:text-blue-600 transition block truncate"
                                                >
                                                    {{ log.user.name }}
                                                </Link>
                                                <div class="flex flex-wrap items-center gap-1.5 mt-0.5 text-[11px] text-gray-500">
                                                    <span v-if="log.user.emp_id" class="font-mono text-gray-500">{{ log.user.emp_id }}</span>
                                                    <span v-if="log.user.designation" class="text-gray-400">· {{ log.user.designation }}</span>
                                                    <span v-if="log.verify_mode" class="px-1.5 py-0.5 bg-slate-100 text-slate-600 rounded capitalize font-semibold">
                                                        {{ log.verify_mode }}
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                        <div v-else class="flex items-center gap-3">
                                            <div class="w-10 h-10 rounded-full bg-amber-100 text-amber-700 font-bold text-xs flex items-center justify-center shrink-0 border border-amber-200">
                                                ?
                                            </div>
                                            <div>
                                                <span class="text-amber-600 font-semibold italic">Not matched</span>
                                                <div v-if="log.verify_mode" class="text-[11px] text-gray-400 capitalize">{{ log.verify_mode }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="p-4">
                                        <span
                                            :class="{
                                                'bg-emerald-100 text-emerald-700': log.status === 'processed',
                                                'bg-amber-100 text-amber-700': log.status === 'unmatched_user',
                                                'bg-rose-100 text-rose-700': log.status === 'unregistered_device',
                                                'bg-gray-100 text-gray-600': log.status === 'ignored_duplicate',
                                            }"
                                            class="px-2.5 py-1 rounded-full text-[11px] font-bold capitalize"
                                        >
                                            {{ log.status.replace('_', ' ') }}
                                        </span>
                                        <div v-if="log.message" class="text-[11px] text-gray-500 mt-1 max-w-xs">{{ formatMessageTimes12h(log.message) }}</div>
                                    </td>
                                    <td class="p-4 text-right whitespace-nowrap space-x-1.5">
                                        <button
                                            v-if="log.status === 'unmatched_user' || log.status === 'unregistered_device'"
                                            type="button"
                                            @click="reprocessLog(log)"
                                            class="px-3 py-1.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 rounded-lg text-xs font-bold"
                                        >
                                            Reprocess
                                        </button>
                                        <button
                                            type="button"
                                            @click="deleteLog(log)"
                                            class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 rounded-lg text-xs font-bold"
                                        >
                                            Remove
                                        </button>
                                    </td>
                                </tr>
                                <tr v-if="liveLogs.length === 0">
                                    <td colspan="6" class="p-10 text-center text-gray-400">No biometric punch logs received yet.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- ==========================================
                     TAB 4: TELEGRAM GROUP AUTO-POST SETTINGS
                =========================================== -->
                <div v-if="activeTab === 'telegram'" class="p-6 space-y-6">
                    <div class="grid grid-cols-1 lg:grid-cols-5 gap-6">
                        <!-- Left 3 cols: Settings Form -->
                        <div class="lg:col-span-3 space-y-5">
                            <div class="bg-sky-50 border border-sky-200 rounded-2xl p-4 flex flex-wrap items-center justify-between gap-3">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-xl bg-sky-500 text-white flex items-center justify-center shrink-0">
                                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M11.944 0A12 12 0 0 0 0 12a12 12 0 0 0 12 12 12 12 0 0 0 12-12A12 12 0 0 0 12 0a12 12 0 0 0-.056 0zm4.962 7.224c.1-.002.321.023.465.14a.506.506 0 0 1 .171.325c.016.093.036.306.02.472-.18 1.898-.962 6.502-1.36 8.627-.168.9-.499 1.201-.82 1.23-.696.065-1.225-.46-1.9-.902-1.056-.693-1.653-1.124-2.678-1.8-1.185-.78-.417-1.21.258-1.91.177-.184 3.247-2.977 3.307-3.23.007-.032.014-.15-.056-.212s-.174-.041-.249-.024c-.106.024-1.793 1.14-5.061 3.345-.48.33-.913.49-1.302.48-.428-.008-1.252-.241-1.865-.44-.752-.245-1.349-.374-1.297-.789.027-.216.325-.437.893-.663 3.498-1.524 5.83-2.529 6.998-3.014 3.332-1.386 4.025-1.627 4.476-1.635z"/></svg>
                                    </div>
                                    <div>
                                        <h3 class="font-extrabold text-sky-950 text-sm">
                                            Telegram Attendance Group<span v-if="selectedTelegramCompany"> — {{ selectedTelegramCompany.company_name }}</span>
                                        </h3>
                                        <p class="text-xs text-sky-800">Only this company's employee punches post here. Other companies' data never goes to this group.</p>
                                    </div>
                                </div>
                                <a
                                    v-if="telegramForm.group_invite_url"
                                    :href="telegramForm.group_invite_url"
                                    target="_blank"
                                    class="px-3.5 py-2 bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold rounded-xl shadow-sm transition whitespace-nowrap"
                                >
                                    Open Telegram Group ↗
                                </a>
                            </div>

                            <div v-if="!telegramCompanies.length" class="bg-amber-50 border border-amber-200 rounded-2xl p-4 text-xs text-amber-900">
                                No company found. Create a company first to set up its Telegram group.
                            </div>

                            <form v-else @submit.prevent="saveTelegramSettings" class="bg-white border border-gray-200 rounded-2xl p-5 space-y-4">
                                <div v-if="telegramCompanies.length > 1">
                                    <label class="block text-xs font-bold text-gray-600 uppercase mb-1">Company</label>
                                    <select
                                        v-model="selectedTelegramCompanyId"
                                        class="w-full rounded-xl border-gray-300 text-sm focus:ring-sky-500 focus:border-sky-500"
                                    >
                                        <option v-for="c in telegramCompanies" :key="c.company_id" :value="c.company_id">
                                            {{ c.company_name }} {{ c.enabled && c.chat_id ? '(ON)' : '(OFF)' }}
                                        </option>
                                    </select>
                                    <p class="text-[11px] text-gray-400 mt-1">Each company has its own separate Telegram group.</p>
                                </div>

                                <label class="flex items-center justify-between gap-3 p-3 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer">
                                    <div>
                                        <span class="font-bold text-gray-900 text-sm block">Enable Telegram Auto-Post on Punch</span>
                                        <span class="text-xs text-gray-500">Automatically post Check-In & Check-Out to Telegram group</span>
                                    </div>
                                    <input
                                        v-model="telegramForm.enabled"
                                        type="checkbox"
                                        class="w-5 h-5 rounded border-gray-300 text-sky-600 focus:ring-sky-500"
                                    />
                                </label>

                                <div>
                                    <label class="block text-xs font-bold text-gray-600 uppercase mb-1">Telegram Group Invite Link</label>
                                    <input
                                        v-model="telegramForm.group_invite_url"
                                        type="text"
                                        placeholder="https://t.me/+xxxxxxxxxxxx"
                                        class="w-full rounded-xl border-gray-300 text-sm font-mono focus:ring-sky-500 focus:border-sky-500"
                                    />
                                </div>

                                <div v-if="!canManageBot" class="p-3 rounded-xl border text-xs" :class="telegramConfig.has_bot_token ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-amber-50 border-amber-200 text-amber-800'">
                                    {{ telegramConfig.has_bot_token
                                        ? 'Shared attendance bot is configured by the Super Admin. Add that bot to your company group, then set the Chat ID below.'
                                        : 'The shared attendance bot is not set up yet. Ask the Super Admin to add the Bot Token.' }}
                                </div>

                                <div v-if="canManageBot">
                                    <label class="block text-xs font-bold text-gray-600 uppercase mb-1">Shared Telegram Bot Token (all companies) *</label>
                                    <input
                                        v-model="telegramForm.bot_token"
                                        type="text"
                                        placeholder="e.g. 7123456789:AAHxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
                                        class="w-full rounded-xl border-gray-300 text-sm font-mono focus:ring-sky-500 focus:border-sky-500"
                                    />
                                    <p class="text-[11px] text-gray-400 mt-1">Create a free bot via <strong>@BotFather</strong> in Telegram and paste the HTTP API token here.</p>
                                </div>

                                <div>
                                    <div class="flex flex-wrap items-center justify-between gap-2 mb-1">
                                        <label class="block text-xs font-bold text-gray-600 uppercase">Telegram Group Chat ID *</label>
                                        <button
                                            type="button"
                                            @click="detectTelegramChats"
                                            :disabled="detectingChats"
                                            class="px-3 py-1 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 rounded-lg text-xs font-bold transition disabled:opacity-50"
                                        >
                                            {{ detectingChats ? 'Detecting...' : 'Auto-Detect Group Chat ID' }}
                                        </button>
                                    </div>
                                    <input
                                        v-model="telegramForm.chat_id"
                                        type="text"
                                        placeholder="e.g. -1001234567890"
                                        class="w-full rounded-xl border-gray-300 text-sm font-mono focus:ring-sky-500 focus:border-sky-500"
                                    />
                                    <p v-if="telegramForm.errors.chat_id" class="text-xs text-rose-600 font-semibold mt-1">{{ telegramForm.errors.chat_id }}</p>
                                    <p v-if="chatDetectMessage" class="text-xs mt-1.5" :class="detectedChats.length ? 'text-emerald-700 font-semibold' : 'text-amber-700'">
                                        {{ chatDetectMessage }}
                                    </p>

                                    <div v-if="detectedChats.length" class="mt-2 space-y-1.5">
                                        <button
                                            v-for="chat in detectedChats"
                                            :key="chat.id"
                                            type="button"
                                            @click="telegramForm.chat_id = chat.id"
                                            :class="telegramForm.chat_id === chat.id ? 'bg-emerald-50 border-emerald-400 text-emerald-900' : 'bg-slate-50 border-slate-200 text-gray-800 hover:border-sky-400'"
                                            class="w-full text-left px-3 py-2 rounded-xl border text-xs flex items-center justify-between gap-2 transition"
                                        >
                                            <span>
                                                <strong class="font-bold">{{ chat.title }}</strong>
                                                <span class="ml-1.5 px-1.5 py-0.5 rounded bg-white border text-[10px] uppercase text-gray-500">{{ chat.type }}</span>
                                            </span>
                                            <code class="font-mono font-bold text-indigo-700">{{ chat.id }}</code>
                                        </button>
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center justify-end gap-2.5 pt-3 border-t border-gray-100">
                                    <button
                                        type="button"
                                        @click="sendTelegramTest"
                                        :disabled="testingTelegram"
                                        class="px-4 py-2.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 rounded-xl text-xs font-extrabold transition disabled:opacity-50"
                                    >
                                        {{ testingTelegram ? 'Sending Test...' : 'Send Test Message' }}
                                    </button>
                                    <button
                                        type="submit"
                                        :disabled="telegramForm.processing"
                                        class="px-6 py-2.5 bg-sky-600 hover:bg-sky-700 text-white rounded-xl text-xs font-extrabold shadow-sm transition disabled:opacity-50"
                                    >
                                        {{ telegramForm.processing ? 'Saving...' : 'Save Telegram Settings' }}
                                    </button>
                                </div>
                            </form>
                        </div>

                        <!-- Right 2 cols: Preview & 3-Step Setup -->
                        <div class="lg:col-span-2 space-y-4">
                            <div class="bg-slate-900 text-slate-100 rounded-2xl p-5 space-y-3 shadow-md">
                                <p class="text-[11px] uppercase tracking-wider font-bold text-sky-300">Live Telegram Post Preview</p>
                                <div class="bg-slate-800/90 border border-slate-700 rounded-xl p-3.5 text-xs space-y-1 font-sans leading-relaxed">
                                    <div class="font-bold text-emerald-400">🟢 In Time</div>
                                    <div>👤 <strong>John Doe</strong> (<span class="text-sky-300">@john_doe</span>)</div>
                                    <div class="text-slate-300">🏢 Your Company Name</div>
                                    <div>⏰ <strong>In Time:</strong> 09:05 AM</div>
                                    <div>📌 <strong>Status:</strong> Present</div>
                                    <div>📅 <strong>Date:</strong> 10 Dec 2026</div>
                                </div>
                                <div class="bg-slate-800/90 border border-slate-700 rounded-xl p-3.5 text-xs space-y-1 font-sans leading-relaxed">
                                    <div class="font-bold text-rose-400">🔴 Out Time</div>
                                    <div>👤 <strong>John Doe</strong> (<span class="text-sky-300">@john_doe</span>)</div>
                                    <div class="text-slate-300">🏢 Your Company Name</div>
                                    <div>⏰ <strong>Out Time:</strong> 06:15 PM</div>
                                    <div>⏱ <strong>Working:</strong> 9h 10m</div>
                                    <div>📅 <strong>Date:</strong> 10 Dec 2026</div>
                                </div>
                            </div>

                            <div class="bg-blue-50 border border-blue-100 rounded-2xl p-4 text-xs text-blue-950 space-y-2">
                                <h4 class="font-extrabold text-blue-900 text-sm">3-Step Quick Setup</h4>
                                <ol class="list-decimal list-inside space-y-1.5 leading-relaxed">
                                    <li>Super Admin: create one bot via <strong>@BotFather</strong> → <code class="bg-white px-1 py-0.5 rounded font-mono">/newbot</code> and save its <strong>Bot Token</strong> here (shared by all companies).</li>
                                    <li>Create a <strong>separate Telegram group for each company</strong>, add the bot as a member/admin, and send <code class="bg-white px-1 py-0.5 rounded font-mono">/start</code> in that group.</li>
                                    <li>Pick the company above → <strong>Auto-Detect Group Chat ID</strong> → select that company's group → <strong>Save</strong> & <strong>Send Test Message</strong>. A group can be linked to only one company.</li>
                                </ol>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ==========================================
                     TAB 5: DEVICE SETUP GUIDE
                =========================================== -->
                <div v-if="activeTab === 'guide'" class="p-6 space-y-5 text-sm">
                    <div class="bg-blue-50 border border-blue-100 rounded-2xl p-5">
                        <h3 class="font-extrabold text-blue-900 text-base mb-2">Step-by-Step Setup (Tipsoi / Fingerprint Machine → Live VPS or Local PC)</h3>
                        <ol class="list-decimal list-inside space-y-3 text-blue-950/90 text-sm">
                            <li>
                                <strong>Register your machine here:</strong> Go to the <strong>Devices</strong> tab, click <strong>+ Add Biometric Device</strong>, and enter your machine's <strong>Cloud ID / Serial No</strong> (e.g. <code class="bg-white px-1.5 py-0.5 rounded font-mono">P4060645</code>).
                            </li>
                            <li>
                                <strong>Map your employees:</strong> Go to the <strong>Employee Mapping</strong> tab and enter each employee's machine <strong>Enroll ID</strong> (the user ID number stored inside the fingerprint machine).
                            </li>
                            <li>
                                <strong>Keep the Biometric WebSocket Server running (Port {{ wsConfig.port || 7788 }}):</strong>
                                <div class="mt-2 space-y-2">
                                    <div>
                                        <span class="text-xs font-bold text-blue-900 block mb-1">On Live Ubuntu / Linux VPS (Recommended with PM2 + Firewall open):</span>
                                        <div class="bg-gray-900 text-emerald-300 p-3 rounded-xl font-mono text-xs flex items-center justify-between gap-2">
                                            <span class="break-all">sudo ufw allow {{ wsConfig.port || 7788 }}/tcp && {{ wsConfig.pm2_command || 'pm2 start scripts/biometric-ws-server.mjs --name bluhrm-biometric && pm2 save' }}</span>
                                            <button type="button" @click="copyText(`sudo ufw allow ${wsConfig.port || 7788}/tcp && ${wsConfig.pm2_command || 'pm2 start scripts/biometric-ws-server.mjs --name bluhrm-biometric && pm2 save'}`, 'VPS PM2 command copied!')" class="px-2.5 py-1 bg-white/10 hover:bg-white/20 text-white rounded-lg text-xs font-sans font-bold shrink-0">Copy</button>
                                        </div>
                                        <p class="text-[11px] text-blue-800 mt-1">
                                            Note: Also allow inbound TCP port <code class="bg-white px-1 rounded font-mono font-bold">{{ wsConfig.port || 7788 }}</code> in your VPS provider panel (AWS / DigitalOcean / Hostinger / Contabo Security Group). Use your <strong>VPS Public IP</strong> directly instead of a Cloudflare-proxied domain, because Cloudflare blocks port {{ wsConfig.port || 7788 }}.
                                        </p>
                                    </div>
                                    <div>
                                        <span class="text-xs font-bold text-blue-900 block mb-1">On Local PC / Manual Test:</span>
                                        <div class="bg-gray-900 text-emerald-300 p-3 rounded-xl font-mono text-xs flex items-center justify-between gap-2">
                                            <span>{{ wsConfig.command }}</span>
                                            <button type="button" @click="copyText(wsConfig.command, 'Command copied!')" class="px-2.5 py-1 bg-white/10 hover:bg-white/20 text-white rounded-lg text-xs font-sans font-bold">Copy</button>
                                        </div>
                                    </div>
                                </div>
                            </li>
                            <li>
                                <strong>Configure the Tipsoi / Fingerprint Device Menu:</strong>
                                <ul class="list-disc list-inside ml-5 mt-1.5 space-y-1 text-xs text-blue-900">
                                    <li>Connect the machine to WiFi or Ethernet with internet access (make sure DNS &amp; Gateway are valid).</li>
                                    <li>Set <strong>Server / Client Mode</strong> = <code class="bg-white px-1.5 py-0.5 rounded font-mono font-bold">WebSocket</code></li>
                                    <li>Set <strong>Web Server URL</strong> = <code class="bg-white px-1.5 py-0.5 rounded font-mono font-bold">{{ wsConfig.ws_url }}</code> (or <code class="bg-white px-1.5 py-0.5 rounded font-mono">{{ wsConfig.wss_url }}</code> if SSL/TLS is enabled on the device, or Server IP <code class="bg-white px-1.5 py-0.5 rounded font-mono font-bold">{{ wsConfig.host }}</code> &amp; Port <code class="bg-white px-1.5 py-0.5 rounded font-mono font-bold">{{ wsConfig.port || 7788 }}</code>).</li>
                                    <li>Save &amp; reboot the machine. Within seconds it will connect and show <strong>Online</strong> here!</li>
                                </ul>
                            </li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <!-- Add / Edit Device Modal -->
        <div v-if="showDeviceModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4" @click.self="showDeviceModal = false">
            <div class="bg-white rounded-2xl shadow-2xl border border-gray-100 w-full max-w-lg overflow-hidden">
                <div class="px-6 py-4 bg-gray-50 border-b border-gray-100 flex justify-between items-center">
                    <h3 class="font-extrabold text-gray-900 text-base">
                        {{ editingDevice ? 'Edit Biometric Device' : 'Add Biometric Device' }}
                    </h3>
                    <button @click="showDeviceModal = false" class="text-gray-400 hover:text-gray-700 p-1">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>

                <form @submit.prevent="submitDevice" class="p-6 space-y-4">
                    <div v-if="isGlobalMode && !editingDevice">
                        <label class="block text-xs font-bold text-gray-600 uppercase mb-1">Company *</label>
                        <select v-model="deviceForm.company_id" required class="w-full rounded-xl border-gray-300 text-sm">
                            <option value="" disabled>Select Company</option>
                            <option v-for="c in companies" :key="c.id" :value="c.id">{{ c.name }}</option>
                        </select>
                        <p v-if="deviceForm.errors.company_id" class="text-rose-500 text-xs mt-1">{{ deviceForm.errors.company_id }}</p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-600 uppercase mb-1">Device Name *</label>
                        <input v-model="deviceForm.name" type="text" required placeholder="e.g. Main Gate Fingerprint" class="w-full rounded-xl border-gray-300 text-sm" />
                        <p v-if="deviceForm.errors.name" class="text-rose-500 text-xs mt-1">{{ deviceForm.errors.name }}</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-600 uppercase mb-1">Cloud ID *</label>
                            <input v-model="deviceForm.cloud_id" type="text" required placeholder="e.g. P4060645" class="w-full rounded-xl border-gray-300 text-sm font-mono" />
                            <p v-if="deviceForm.errors.cloud_id" class="text-rose-500 text-xs mt-1">{{ deviceForm.errors.cloud_id }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 uppercase mb-1">Device ID (Optional)</label>
                            <input v-model="deviceForm.device_id_number" type="text" placeholder="e.g. 1" class="w-full rounded-xl border-gray-300 text-sm font-mono" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-600 uppercase mb-1">Location</label>
                            <input v-model="deviceForm.location" type="text" placeholder="e.g. Reception Desk" class="w-full rounded-xl border-gray-300 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 uppercase mb-1">Device IP (Optional)</label>
                            <input v-model="deviceForm.ip_address" type="text" placeholder="e.g. 192.168.1.201" class="w-full rounded-xl border-gray-300 text-sm font-mono" />
                        </div>
                    </div>

                    <label class="inline-flex items-center gap-2 text-sm text-gray-700 font-semibold cursor-pointer">
                        <input v-model="deviceForm.is_active" type="checkbox" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500" />
                        <span>Active (Accept live punches)</span>
                    </label>

                    <div class="flex justify-end gap-2 pt-3 border-t border-gray-100">
                        <button type="button" @click="showDeviceModal = false" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-bold rounded-xl">Cancel</button>
                        <button type="submit" :disabled="deviceForm.processing" class="px-6 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold rounded-xl shadow-sm disabled:opacity-50">
                            {{ deviceForm.processing ? 'Saving...' : (editingDevice ? 'Update Device' : 'Save Device') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AdminLayout>
</template>

<script setup>
import { computed, onMounted, onUnmounted, reactive, ref, watch } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import axios from 'axios';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { swalConfirm, swalSuccess } from '@/utils/swal';
import { formatDateTime12h, formatMessageTimes12h } from '@/utils/time';

const props = defineProps({
    devices: { type: Array, default: () => [] },
    logs: { type: Array, default: () => [] },
    employees: { type: Array, default: () => [] },
    companies: { type: Array, default: () => [] },
    activeCompanyId: { type: Number, default: null },
    isGlobalMode: { type: Boolean, default: false },
    wsConfig: { type: Object, default: () => ({}) },
    telegramConfig: { type: Object, default: () => ({}) },
});

const activeTab = ref('logs');
const employeeSearch = ref('');

// Live Reactive State (auto-updates every 2 seconds)
const liveDevices = ref([...props.devices]);
const liveLogs = ref([...props.logs]);
const isLivePolling = ref(true);
const lastSyncedLabel = ref('');
const highlightedLogIds = ref([]);
const latestPunchBanner = ref(null);
let lastKnownMaxLogId = props.logs.length ? Math.max(...props.logs.map((l) => l.id)) : 0;
let pollTimer = null;
let bannerTimer = null;

watch(() => props.devices, (val) => {
    liveDevices.value = [...(val || [])];
}, { deep: true });

watch(() => props.logs, (val) => {
    liveLogs.value = [...(val || [])];
    if (val && val.length) {
        lastKnownMaxLogId = Math.max(lastKnownMaxLogId, ...val.map((l) => l.id));
    }
}, { deep: true });

const fetchLiveFeed = async (manual = false) => {
    if (!manual && (!isLivePolling.value || document.hidden)) return;
    try {
        const res = await axios.get(route('biometric.live-feed'));
        if (res.data?.devices) {
            liveDevices.value = res.data.devices;
        }
        if (Array.isArray(res.data?.logs)) {
            const incoming = res.data.logs;
            const newItems = incoming.filter((l) => l.id > lastKnownMaxLogId);
            if (newItems.length > 0) {
                lastKnownMaxLogId = Math.max(...incoming.map((l) => l.id));
                highlightedLogIds.value = newItems.map((l) => l.id);
                latestPunchBanner.value = newItems[0];

                clearTimeout(bannerTimer);
                bannerTimer = setTimeout(() => {
                    highlightedLogIds.value = [];
                    latestPunchBanner.value = null;
                }, 6000);
            }
            liveLogs.value = incoming;
        }
        lastSyncedLabel.value = res.data?.server_time || new Date().toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true });
    } catch {
        // Ignore transient network poll errors
    }
};

const handleTipsoiSynced = () => fetchLiveFeed(true);

onMounted(() => {
    window.addEventListener('tipsoi:synced', handleTipsoiSynced);
    pollTimer = setInterval(() => fetchLiveFeed(false), 2000);
});

onUnmounted(() => {
    window.removeEventListener('tipsoi:synced', handleTipsoiSynced);
    if (pollTimer) clearInterval(pollTimer);
    if (bannerTimer) clearTimeout(bannerTimer);
});

const onlineDevicesCount = computed(() => liveDevices.value.filter((d) => d.is_online).length);
const mappedEmployeesCount = computed(() => props.employees.filter((e) => Boolean(e.tipsoi_identifier)).length);
const processedLogsCount = computed(() => liveLogs.value.filter((l) => l.status === 'processed').length);
const unmatchedLogsCount = computed(() => liveLogs.value.filter((l) => l.status === 'unmatched_user' || l.status === 'unregistered_device').length);

// Telegram Group Auto-Post: one group per company (shared bot)
const detectingChats = ref(false);
const testingTelegram = ref(false);
const detectedChats = ref([]);
const chatDetectMessage = ref('');
const canManageBot = computed(() => Boolean(props.telegramConfig?.can_manage_bot));
const telegramCompanies = computed(() => props.telegramConfig?.companies || []);
const selectedTelegramCompanyId = ref(props.activeCompanyId || telegramCompanies.value[0]?.company_id || null);
const selectedTelegramCompany = computed(() =>
    telegramCompanies.value.find((c) => c.company_id === selectedTelegramCompanyId.value) || null
);

const telegramForm = useForm({
    company_id: null,
    enabled: false,
    bot_token: props.telegramConfig?.bot_token || '',
    chat_id: '',
    group_invite_url: '',
});

const loadTelegramCompany = () => {
    const c = selectedTelegramCompany.value;
    telegramForm.company_id = c?.company_id ?? null;
    telegramForm.enabled = Boolean(c?.enabled);
    telegramForm.chat_id = c?.chat_id || '';
    telegramForm.group_invite_url = c?.group_invite_url || '';
    telegramForm.clearErrors();
};
loadTelegramCompany();

watch(selectedTelegramCompanyId, () => {
    detectedChats.value = [];
    chatDetectMessage.value = '';
    loadTelegramCompany();
});

watch(() => props.telegramConfig, () => {
    loadTelegramCompany();
}, { deep: true });

const tabs = computed(() => [
    { key: 'logs', label: 'Live Punch Logs', badge: liveLogs.value.length },
    { key: 'devices', label: 'Devices', badge: liveDevices.value.length },
    { key: 'mapping', label: 'Employee Mapping', badge: `${mappedEmployeesCount.value}/${props.employees.length}` },
    { key: 'telegram', label: 'Telegram Group', badge: telegramForm.enabled && telegramForm.chat_id ? 'ON' : 'OFF' },
    { key: 'guide', label: 'Device Setup Guide' },
]);

const saveTelegramSettings = () => {
    telegramForm
        .transform((data) => {
            const payload = { ...data };
            if (!canManageBot.value) delete payload.bot_token;
            return payload;
        })
        .post(route('biometric.telegram.settings'), {
            preserveScroll: true,
        });
};

const detectTelegramChats = async () => {
    detectingChats.value = true;
    chatDetectMessage.value = '';
    detectedChats.value = [];
    try {
        const res = await axios.post(route('biometric.telegram.detect-chats'), {
            company_id: telegramForm.company_id,
            bot_token: canManageBot.value ? telegramForm.bot_token : null,
        });
        detectedChats.value = res.data?.chats || [];
        chatDetectMessage.value = res.data?.message || '';
        if (detectedChats.value.length === 1 && !telegramForm.chat_id) {
            telegramForm.chat_id = detectedChats.value[0].id;
        }
    } catch (err) {
        chatDetectMessage.value = err?.response?.data?.message || 'Failed to detect Telegram group chats.';
    } finally {
        detectingChats.value = false;
    }
};

const sendTelegramTest = () => {
    testingTelegram.value = true;
    router.post(route('biometric.telegram.test'), {
        company_id: telegramForm.company_id,
        bot_token: canManageBot.value ? telegramForm.bot_token : null,
        chat_id: telegramForm.chat_id,
    }, {
        preserveScroll: true,
        onFinish: () => {
            testingTelegram.value = false;
        },
    });
};

// Inline mapping reactive state
const mappingEdits = reactive({});
const syncMappingState = () => {
    for (const emp of props.employees) {
        if (!mappingEdits[emp.id]) {
            mappingEdits[emp.id] = {
                tipsoi_identifier: emp.tipsoi_identifier || '',
                rfid: emp.rfid || '',
                telegram_id: emp.telegram_id || '',
            };
        }
    }
};
syncMappingState();
watch(() => props.employees, syncMappingState, { deep: true });

const filteredEmployees = computed(() => {
    const q = employeeSearch.value.trim().toLowerCase();
    if (!q) return props.employees;
    return props.employees.filter((e) =>
        (e.name || '').toLowerCase().includes(q) ||
        (e.emp_id || '').toLowerCase().includes(q) ||
        (e.tipsoi_identifier || '').toLowerCase().includes(q) ||
        (e.telegram_id || '').toLowerCase().includes(q) ||
        (e.email || '').toLowerCase().includes(q)
    );
});

const saveMapping = (empId) => {
    router.post(route('biometric.employees.map', empId), mappingEdits[empId], {
        preserveScroll: true,
    });
};

// Device Modal
const showDeviceModal = ref(false);
const editingDevice = ref(null);

const deviceForm = useForm({
    company_id: props.activeCompanyId || (props.companies[0]?.id ?? ''),
    name: '',
    cloud_id: '',
    device_id_number: '',
    location: '',
    ip_address: '',
    is_active: true,
});

const openAddModal = () => {
    editingDevice.value = null;
    deviceForm.reset();
    deviceForm.clearErrors();
    deviceForm.company_id = props.activeCompanyId || (props.companies[0]?.id ?? '');
    deviceForm.is_active = true;
    showDeviceModal.value = true;
};

const openEditModal = (device) => {
    editingDevice.value = device;
    deviceForm.clearErrors();
    deviceForm.company_id = device.company_id;
    deviceForm.name = device.name;
    deviceForm.cloud_id = device.cloud_id;
    deviceForm.device_id_number = device.device_id_number || '';
    deviceForm.location = device.location || '';
    deviceForm.ip_address = device.ip_address || '';
    deviceForm.is_active = Boolean(device.is_active);
    showDeviceModal.value = true;
};

const submitDevice = () => {
    if (editingDevice.value) {
        deviceForm.put(route('biometric.devices.update', editingDevice.value.id), {
            preserveScroll: true,
            onSuccess: () => (showDeviceModal.value = false),
        });
    } else {
        deviceForm.post(route('biometric.devices.store'), {
            preserveScroll: true,
            onSuccess: () => (showDeviceModal.value = false),
        });
    }
};

const toggleDevice = (device) => {
    router.post(route('biometric.devices.toggle', device.id), {}, { preserveScroll: true });
};

const deleteDevice = async (device) => {
    const confirmed = await swalConfirm({
        title: 'Delete Biometric Device?',
        text: `Remove "${device.name}" (Cloud ID: ${device.cloud_id})?`,
        confirmButtonText: 'Yes, Delete',
        confirmButtonColor: '#dc2626',
    });
    if (confirmed) {
        router.delete(route('biometric.devices.destroy', device.id), { preserveScroll: true });
    }
};

// Test Punch Simulator
const simForm = useForm({
    cloud_id: props.devices[0]?.cloud_id || '',
    enroll_id: '',
    punch_time: '',
    verify_mode: 'fingerprint',
});

const prefillSimulator = (device) => {
    simForm.cloud_id = device.cloud_id;
    activeTab.value = 'logs';
};

const submitSimulatePunch = () => {
    simForm.post(route('biometric.simulate'), {
        preserveScroll: true,
    });
};

const reprocessLog = (log) => {
    router.post(route('biometric.logs.reprocess', log.id), {}, { preserveScroll: true });
};

const deleteLog = async (log) => {
    const confirmed = await swalConfirm({
        title: 'Remove Punch Log?',
        text: `Remove log for Enroll ID ${log.enroll_id} (${formatDateTime(log.punch_time)})? Attendance records will not be deleted.`,
        confirmButtonText: 'Yes, Remove',
        confirmButtonColor: '#dc2626',
    });
    if (confirmed) {
        router.delete(route('biometric.logs.destroy', log.id), {
            preserveScroll: true,
            onSuccess: () => {
                liveLogs.value = liveLogs.value.filter((l) => l.id !== log.id);
            },
        });
    }
};

const clearAllLogs = async () => {
    const confirmed = await swalConfirm({
        title: 'Clear All Biometric Logs?',
        text: 'This will remove all biometric punch logs shown here. Already recorded employee attendance will remain safe.',
        confirmButtonText: 'Yes, Clear All',
        confirmButtonColor: '#dc2626',
    });
    if (confirmed) {
        router.delete(route('biometric.logs.clear'), {
            preserveScroll: true,
            onSuccess: () => {
                liveLogs.value = [];
                lastKnownMaxLogId = 0;
            },
        });
    }
};

const formatDateTime = (val) => formatDateTime12h(val, true);

const copyText = async (text, message = 'Copied!') => {
    try {
        await navigator.clipboard.writeText(text);
        swalSuccess(message, 'Copied');
    } catch {
        const el = document.createElement('textarea');
        el.value = text;
        document.body.appendChild(el);
        el.select();
        document.execCommand('copy');
        document.body.removeChild(el);
        swalSuccess(message, 'Copied');
    }
};
</script>

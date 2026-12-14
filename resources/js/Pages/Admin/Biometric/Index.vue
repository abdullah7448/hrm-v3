<template>
    <AdminLayout>
        <template #header>
            Biometric Attendance
        </template>

        <div class="space-y-5">

            <!-- Header row -->
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="page-title">Biometric devices</h1>
                    <p class="page-subtitle">Fingerprint devices connect over WebSocket; every punch updates today's attendance.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        @click="isLivePolling = !isLivePolling"
                        class="btn btn-secondary"
                        title="Toggle live 2-second auto-refresh"
                    >
                        <span class="dot" :class="isLivePolling ? 'text-emerald-500' : 'text-gray-400'"></span>
                        <span>{{ isLivePolling ? 'Live' : 'Paused' }}</span>
                    </button>
                    <button
                        type="button"
                        @click="fetchLiveFeed(true)"
                        class="btn btn-secondary"
                    >
                        Refresh
                    </button>
                    <button
                        type="button"
                        @click="openAddModal"
                        class="btn btn-primary"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"></path></svg>
                        Add device
                    </button>
                </div>
            </div>

            <!-- Latest live punch -->
            <div
                v-if="latestPunchBanner"
                class="notice border-emerald-200 bg-emerald-50 text-emerald-900 flex flex-wrap items-center justify-between gap-3"
            >
                <div class="flex items-center gap-3 min-w-0">
                    <div class="avatar">
                        <img
                            v-if="latestPunchBanner.user?.photo"
                            :src="`/storage/${latestPunchBanner.user.photo}`"
                            :alt="latestPunchBanner.user.name"
                            class="w-full h-full object-cover"
                        />
                        <span v-else>{{ latestPunchBanner.user?.name?.charAt(0) || '?' }}</span>
                    </div>
                    <div class="min-w-0">
                        <div class="font-medium">New punch received</div>
                        <div class="text-xs text-emerald-800">
                            {{ latestPunchBanner.user?.name || `Enroll ID: ${latestPunchBanner.enroll_id}` }}
                            · <span class="tabular-nums">{{ formatDateTime(latestPunchBanner.punch_time) }}</span>
                            ({{ latestPunchBanner.status.replace('_', ' ') }})
                        </div>
                    </div>
                </div>
                <div class="flex items-center gap-1">
                    <Link
                        v-if="latestPunchBanner.user?.id"
                        :href="route('employees.show', latestPunchBanner.user.id)"
                        class="btn btn-ghost btn-sm"
                    >
                        View profile
                    </Link>
                    <button
                        type="button"
                        @click="activeTab = 'logs'; latestPunchBanner = null"
                        class="btn btn-secondary btn-sm"
                    >
                        View log
                    </button>
                </div>
            </div>

            <!-- Device web server URL -->
            <div class="card">
                <div class="card-body flex flex-col lg:flex-row lg:items-start justify-between gap-4">
                    <div class="min-w-0">
                        <h3 class="section-title">Device web server URL <span class="font-normal text-gray-500">{{ wsConfig.is_live_server ? '(live VPS)' : '(local LAN)' }}</span></h3>
                        <p class="hint max-w-2xl">
                            On the device set Server/Client mode to <span class="font-medium text-gray-700">WebSocket</span> and register it here by its Cloud ID (e.g. <code class="font-mono">P4060645</code>).
                            Every punch updates <code class="font-mono">/company/attendance/today</code>.
                        </p>
                    </div>
                    <div class="space-y-2 w-full lg:w-auto shrink-0">
                        <div class="flex items-center gap-2">
                            <code class="flex-1 min-w-0 truncate rounded-md border border-gray-200 bg-gray-50 px-2.5 py-1.5 font-mono text-[13px] text-gray-900">{{ wsConfig.ws_url }}</code>
                            <button type="button" @click="copyText(wsConfig.ws_url, 'WebSocket URL copied!')" class="btn btn-secondary btn-sm">Copy</button>
                        </div>
                        <div v-if="wsConfig.wss_url && wsConfig.wss_url !== wsConfig.ws_url" class="flex items-center gap-2">
                            <span class="text-xs text-gray-500 shrink-0">TLS</span>
                            <code class="flex-1 min-w-0 truncate rounded-md border border-gray-200 bg-gray-50 px-2.5 py-1.5 font-mono text-[13px] text-gray-700">{{ wsConfig.wss_url }}</code>
                            <button type="button" @click="copyText(wsConfig.wss_url, 'WSS TLS URL copied!')" class="btn btn-secondary btn-sm">Copy</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Stats -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                <div class="stat">
                    <div class="stat-label">Registered devices</div>
                    <div class="stat-value">{{ liveDevices.length }}</div>
                    <div class="stat-meta">{{ onlineDevicesCount }} online now</div>
                </div>
                <div class="stat">
                    <div class="stat-label">Mapped employees</div>
                    <div class="stat-value">{{ mappedEmployeesCount }} <span class="text-base font-normal text-gray-400">/ {{ employees.length }}</span></div>
                    <div class="stat-meta">Have device enroll ID</div>
                </div>
                <div class="stat">
                    <div class="stat-label">Processed punches</div>
                    <div class="stat-value">{{ processedLogsCount }}</div>
                    <div class="stat-meta">Recent 100 log window</div>
                </div>
                <div class="stat">
                    <div class="stat-label">Unmatched</div>
                    <div class="stat-value" :class="unmatchedLogsCount ? 'text-amber-600' : ''">{{ unmatchedLogsCount }}</div>
                    <div class="stat-meta">Needs enroll ID or device</div>
                </div>
            </div>

            <!-- Sections -->
            <div class="card">
                <div class="tabs px-3 overflow-x-auto">
                    <button
                        v-for="tab in tabs"
                        :key="tab.key"
                        type="button"
                        @click="activeTab = tab.key"
                        :class="{ 'tab-active': activeTab === tab.key }"
                        class="tab inline-flex items-center gap-1.5 whitespace-nowrap"
                    >
                        <span>{{ tab.label }}</span>
                        <span v-if="tab.badge !== undefined" class="text-xs text-gray-400 tabular-nums">{{ tab.badge }}</span>
                    </button>
                </div>

                <!-- Devices -->
                <div v-if="activeTab === 'devices'" class="p-5">
                    <div v-if="liveDevices.length" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div
                            v-for="device in liveDevices"
                            :key="device.id"
                            class="border border-gray-200 rounded-lg flex flex-col justify-between"
                        >
                            <div class="p-4">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-2">
                                            <span class="dot" :class="device.is_online ? 'text-emerald-500' : 'text-gray-300'"></span>
                                            <h3 class="text-sm font-semibold text-gray-900 truncate">{{ device.name }}</h3>
                                        </div>
                                        <div class="flex flex-wrap items-center gap-1.5 mt-1.5">
                                            <span class="badge badge-gray font-mono">Cloud ID: {{ device.cloud_id }}</span>
                                            <span v-if="device.company" class="badge badge-gray">{{ device.company.name }}</span>
                                        </div>
                                    </div>
                                    <button
                                        type="button"
                                        @click="toggleDevice(device)"
                                        :class="device.is_active ? 'badge-green' : 'badge-gray'"
                                        class="badge cursor-pointer"
                                        title="Toggle active"
                                    >
                                        {{ device.is_active ? 'Active' : 'Inactive' }}
                                    </button>
                                </div>

                                <dl class="grid grid-cols-2 gap-x-4 gap-y-3 mt-4 text-sm">
                                    <div>
                                        <dt class="text-xs text-gray-500">Status</dt>
                                        <dd :class="device.is_online ? 'text-emerald-700' : 'text-gray-700'">
                                            {{ device.is_online ? 'Online (connected)' : 'Offline' }}
                                        </dd>
                                    </div>
                                    <div>
                                        <dt class="text-xs text-gray-500">Location</dt>
                                        <dd class="text-gray-900">{{ device.location || 'Not set' }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-xs text-gray-500">Model / firmware</dt>
                                        <dd class="text-gray-700">{{ device.model_name || 'Auto-detect' }} {{ device.firmware_version ? `(${device.firmware_version})` : '' }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-xs text-gray-500">IP / last seen</dt>
                                        <dd class="text-gray-700 tabular-nums">{{ device.ip_address || '--' }}</dd>
                                        <dd v-if="device.last_seen_at" class="text-xs text-gray-500 tabular-nums">{{ formatDateTime(device.last_seen_at) }}</dd>
                                    </div>
                                </dl>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-2.5 border-t border-gray-200">
                                <span class="text-xs text-gray-500">
                                    Total punches: <span class="text-gray-900 tabular-nums">{{ device.logs_count || 0 }}</span>
                                </span>
                                <div class="flex items-center gap-1">
                                    <button type="button" @click="prefillSimulator(device)" class="btn btn-ghost btn-sm">Test punch</button>
                                    <button type="button" @click="openEditModal(device)" class="btn btn-ghost btn-sm">Edit</button>
                                    <button type="button" @click="deleteDevice(device)" class="btn btn-danger-ghost btn-sm">Delete</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div v-else class="empty">
                        <p>No biometric devices registered yet. Register a device by its Cloud ID (e.g. <code class="font-mono">P4060645</code>).</p>
                        <button type="button" @click="openAddModal" class="btn btn-primary mt-4">
                            Register first device
                        </button>
                    </div>
                </div>

                <!-- Employee enroll ID mapping -->
                <div v-if="activeTab === 'mapping'">
                    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 px-5 py-4">
                        <div>
                            <h3 class="section-title">Employee device mapping</h3>
                            <p class="hint">Enter each employee's device enroll ID (and optional RFID card) so punches match automatically.</p>
                        </div>
                        <input
                            v-model="employeeSearch"
                            type="text"
                            placeholder="Search employee or enroll ID..."
                            class="input w-full sm:w-64"
                        />
                    </div>

                    <div class="table-wrap border-t border-gray-200">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Employee</th>
                                    <th>Emp ID / shift</th>
                                    <th>Device enroll ID</th>
                                    <th>RFID card</th>
                                    <th class="text-right">Save</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="emp in filteredEmployees" :key="emp.id">
                                    <td>
                                        <div class="flex items-center gap-3">
                                            <div class="avatar">
                                                <img v-if="emp.photo" :src="`/storage/${emp.photo}`" :alt="emp.name" class="w-full h-full object-cover" />
                                                <span v-else>{{ emp.name?.charAt(0) }}</span>
                                            </div>
                                            <div class="min-w-0">
                                                <Link :href="route('employees.show', emp.id)" class="cell-primary hover:text-brand-700">
                                                    {{ emp.name }}
                                                </Link>
                                                <div class="cell-secondary">{{ emp.designation || emp.email }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="text-gray-900 tabular-nums">{{ emp.emp_id || '--' }}</div>
                                        <div class="cell-secondary capitalize">{{ emp.shift_type || 'morning' }} shift</div>
                                    </td>
                                    <td>
                                        <input
                                            v-model="mappingEdits[emp.id].tipsoi_identifier"
                                            type="text"
                                            placeholder="e.g. 1 or 101"
                                            class="input w-32 font-mono"
                                        />
                                    </td>
                                    <td>
                                        <input
                                            v-model="mappingEdits[emp.id].rfid"
                                            type="text"
                                            placeholder="Optional RFID"
                                            class="input w-32 font-mono"
                                        />
                                    </td>
                                    <td class="text-right">
                                        <button
                                            type="button"
                                            @click="saveMapping(emp.id)"
                                            class="btn btn-secondary btn-sm"
                                        >
                                            Save ID
                                        </button>
                                    </td>
                                </tr>
                                <tr v-if="filteredEmployees.length === 0">
                                    <td colspan="5" class="empty">No employees found.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Live punch logs & test simulator -->
                <div v-if="activeTab === 'logs'">
                    <!-- Test punch simulator -->
                    <div class="px-5 py-4 border-b border-gray-200">
                        <h3 class="section-title mb-3">Test punch simulator</h3>
                        <form @submit.prevent="submitSimulatePunch" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                            <div>
                                <label class="label">Device Cloud ID</label>
                                <select v-if="liveDevices.length" v-model="simForm.cloud_id" required class="select font-mono">
                                    <option value="" disabled>Select device</option>
                                    <option v-for="d in liveDevices" :key="d.id" :value="d.cloud_id">{{ d.name }} ({{ d.cloud_id }})</option>
                                </select>
                                <input v-else v-model="simForm.cloud_id" type="text" required placeholder="P4060645" class="input font-mono" />
                            </div>
                            <div>
                                <label class="label">Enroll ID</label>
                                <input v-model="simForm.enroll_id" type="text" required placeholder="e.g. 101" class="input font-mono" />
                            </div>
                            <div>
                                <label class="label">Punch time</label>
                                <input v-model="simForm.punch_time" type="datetime-local" class="input" />
                            </div>
                            <div>
                                <label class="label">Verify mode</label>
                                <select v-model="simForm.verify_mode" class="select">
                                    <option value="fingerprint">Fingerprint</option>
                                    <option value="card">RFID Card</option>
                                    <option value="face">Face</option>
                                </select>
                            </div>
                            <button type="submit" :disabled="simForm.processing" class="btn btn-secondary">
                                {{ simForm.processing ? 'Sending...' : 'Send test punch' }}
                            </button>
                        </form>
                    </div>

                    <!-- Live status + clear all -->
                    <div class="flex flex-wrap items-center justify-between gap-2 px-5 py-2.5 text-xs text-gray-500">
                        <div class="flex items-center gap-2">
                            <span class="dot" :class="isLivePolling ? 'text-emerald-500' : 'text-gray-300'"></span>
                            <span>{{ isLivePolling ? 'Auto-updating every 2 seconds' : 'Live auto-refresh paused' }}</span>
                        </div>
                        <div class="flex items-center gap-3">
                            <span v-if="lastSyncedLabel" class="tabular-nums text-gray-400">Last checked {{ lastSyncedLabel }}</span>
                            <button
                                v-if="liveLogs.length > 0"
                                type="button"
                                @click="clearAllLogs"
                                class="btn btn-danger-ghost btn-xs"
                            >
                                Clear all logs
                            </button>
                        </div>
                    </div>

                    <!-- Logs table -->
                    <div class="table-wrap border-t border-gray-200">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Punch time</th>
                                    <th>Device / Cloud ID</th>
                                    <th>Enroll ID</th>
                                    <th>Employee</th>
                                    <th>Status</th>
                                    <th class="text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr
                                    v-for="log in liveLogs"
                                    :key="log.id"
                                    :class="highlightedLogIds.includes(log.id) ? 'bg-emerald-50 transition-colors duration-700' : ''"
                                >
                                    <td class="whitespace-nowrap tabular-nums text-gray-900">{{ formatDateTime(log.punch_time) }}</td>
                                    <td>
                                        <div class="text-gray-900">{{ log.device?.name || 'Unregistered' }}</div>
                                        <div class="cell-secondary font-mono">{{ log.cloud_id }}</div>
                                    </td>
                                    <td class="font-mono text-gray-900">{{ log.enroll_id }}</td>
                                    <td>
                                        <div v-if="log.user" class="flex items-center gap-3">
                                            <Link
                                                :href="route('employees.show', log.user.id)"
                                                class="avatar hover:ring-2 hover:ring-brand-200"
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
                                                    class="cell-primary hover:text-brand-700 block truncate"
                                                >
                                                    {{ log.user.name }}
                                                </Link>
                                                <div class="cell-secondary flex flex-wrap items-center gap-1">
                                                    <span v-if="log.user.emp_id" class="tabular-nums">{{ log.user.emp_id }}</span>
                                                    <span v-if="log.user.designation">· {{ log.user.designation }}</span>
                                                    <span v-if="log.verify_mode" class="capitalize">· {{ log.verify_mode }}</span>
                                                </div>
                                            </div>
                                        </div>
                                        <div v-else class="flex items-center gap-3">
                                            <div class="avatar">?</div>
                                            <div>
                                                <span class="text-amber-700">Not matched</span>
                                                <div v-if="log.verify_mode" class="cell-secondary capitalize">{{ log.verify_mode }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span
                                            :class="{
                                                'badge-green': log.status === 'processed',
                                                'badge-yellow': log.status === 'unmatched_user',
                                                'badge-red': log.status === 'unregistered_device',
                                                'badge-gray': log.status === 'ignored_duplicate',
                                            }"
                                            class="badge capitalize"
                                        >
                                            {{ log.status.replace('_', ' ') }}
                                        </span>
                                        <div v-if="log.message" class="cell-secondary mt-1 max-w-xs">{{ formatMessageTimes12h(log.message) }}</div>
                                    </td>
                                    <td class="text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1">
                                            <button
                                                v-if="log.status === 'unmatched_user' || log.status === 'unregistered_device'"
                                                type="button"
                                                @click="reprocessLog(log)"
                                                class="btn btn-ghost btn-sm"
                                            >
                                                Reprocess
                                            </button>
                                            <button
                                                type="button"
                                                @click="deleteLog(log)"
                                                class="btn btn-danger-ghost btn-sm"
                                            >
                                                Remove
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <tr v-if="liveLogs.length === 0">
                                    <td colspan="6" class="empty">No biometric punch logs received yet.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Device setup guide -->
                <div v-if="activeTab === 'guide'" class="p-5 text-sm text-gray-700">
                    <h3 class="section-title mb-3">Setup steps (Tipsoi / fingerprint device to live VPS or local PC)</h3>
                    <ol class="list-decimal pl-5 space-y-4 marker:text-gray-400">
                        <li>
                            <span class="font-medium text-gray-900">Register the device.</span>
                            In the Devices tab click Add device and enter the device's Cloud ID / serial no (e.g. <code class="font-mono">P4060645</code>).
                        </li>
                        <li>
                            <span class="font-medium text-gray-900">Map employees.</span>
                            In the Employee mapping tab enter each employee's enroll ID (the user ID stored on the device).
                        </li>
                        <li>
                            <span class="font-medium text-gray-900">Keep the biometric WebSocket server running (port {{ wsConfig.port || 7788 }}).</span>
                            <div class="mt-2 space-y-3">
                                <div>
                                    <div class="text-xs text-gray-500 mb-1">Live Ubuntu / Linux VPS (recommended, with PM2 and the firewall port open)</div>
                                    <div class="flex items-start gap-2">
                                        <code class="flex-1 min-w-0 break-all rounded-md border border-gray-200 bg-gray-50 px-3 py-2 font-mono text-xs text-gray-800">sudo ufw allow {{ wsConfig.port || 7788 }}/tcp && {{ wsConfig.pm2_command || 'pm2 start scripts/biometric-ws-server.mjs --name bluhrm-biometric && pm2 save' }}</code>
                                        <button type="button" @click="copyText(`sudo ufw allow ${wsConfig.port || 7788}/tcp && ${wsConfig.pm2_command || 'pm2 start scripts/biometric-ws-server.mjs --name bluhrm-biometric && pm2 save'}`, 'VPS PM2 command copied!')" class="btn btn-secondary btn-sm">Copy</button>
                                    </div>
                                    <p class="hint">
                                        Also allow inbound TCP port <code class="font-mono">{{ wsConfig.port || 7788 }}</code> in your VPS provider's firewall / security group.
                                        Use the VPS public IP rather than a Cloudflare-proxied domain, because Cloudflare blocks port {{ wsConfig.port || 7788 }}.
                                    </p>
                                </div>
                                <div>
                                    <div class="text-xs text-gray-500 mb-1">Local PC / manual test</div>
                                    <div class="flex items-start gap-2">
                                        <code class="flex-1 min-w-0 break-all rounded-md border border-gray-200 bg-gray-50 px-3 py-2 font-mono text-xs text-gray-800">{{ wsConfig.command }}</code>
                                        <button type="button" @click="copyText(wsConfig.command, 'Command copied!')" class="btn btn-secondary btn-sm">Copy</button>
                                    </div>
                                </div>
                            </div>
                        </li>
                        <li>
                            <span class="font-medium text-gray-900">Configure the device menu.</span>
                            <ul class="list-disc pl-5 mt-1.5 space-y-1 text-gray-600 marker:text-gray-300">
                                <li>Connect it to WiFi or Ethernet with internet access (valid DNS and gateway).</li>
                                <li>Set Server / Client mode to <code class="font-mono text-gray-900">WebSocket</code>.</li>
                                <li>Set Web Server URL to <code class="font-mono text-gray-900">{{ wsConfig.ws_url }}</code> (or <code class="font-mono">{{ wsConfig.wss_url }}</code> if SSL/TLS is enabled on the device, or server IP <code class="font-mono text-gray-900">{{ wsConfig.host }}</code> and port <code class="font-mono text-gray-900">{{ wsConfig.port || 7788 }}</code>).</li>
                                <li>Save and reboot the device. It connects within seconds and shows as Online here.</li>
                            </ul>
                        </li>
                    </ol>
                </div>
            </div>
        </div>

        <!-- Add / edit device modal -->
        <div v-if="showDeviceModal" class="fixed inset-0 z-50 bg-gray-900/40 flex items-center justify-center p-4" @click.self="showDeviceModal = false">
            <div class="bg-white rounded-lg shadow-xl w-full max-w-lg">
                <div class="px-5 py-4 border-b border-gray-200 flex justify-between items-center">
                    <h3 class="text-base font-semibold text-gray-900">
                        {{ editingDevice ? 'Edit biometric device' : 'Add biometric device' }}
                    </h3>
                    <button @click="showDeviceModal = false" class="btn btn-ghost btn-icon -mr-2" title="Close">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>

                <form @submit.prevent="submitDevice">
                    <div class="px-5 py-4 space-y-4">
                        <div v-if="isGlobalMode && !editingDevice">
                            <label class="label">Company *</label>
                            <select v-model="deviceForm.company_id" required class="select">
                                <option value="" disabled>Select company</option>
                                <option v-for="c in companies" :key="c.id" :value="c.id">{{ c.name }}</option>
                            </select>
                            <p v-if="deviceForm.errors.company_id" class="field-error">{{ deviceForm.errors.company_id }}</p>
                        </div>

                        <div>
                            <label class="label">Device name *</label>
                            <input v-model="deviceForm.name" type="text" required placeholder="e.g. Main Gate Fingerprint" class="input" />
                            <p v-if="deviceForm.errors.name" class="field-error">{{ deviceForm.errors.name }}</p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="label">Cloud ID *</label>
                                <input v-model="deviceForm.cloud_id" type="text" required placeholder="e.g. P4060645" class="input font-mono" />
                                <p v-if="deviceForm.errors.cloud_id" class="field-error">{{ deviceForm.errors.cloud_id }}</p>
                            </div>
                            <div>
                                <label class="label">Device ID <span class="font-normal text-gray-400">(optional)</span></label>
                                <input v-model="deviceForm.device_id_number" type="text" placeholder="e.g. 1" class="input font-mono" />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="label">Location</label>
                                <input v-model="deviceForm.location" type="text" placeholder="e.g. Reception Desk" class="input" />
                            </div>
                            <div>
                                <label class="label">Device IP <span class="font-normal text-gray-400">(optional)</span></label>
                                <input v-model="deviceForm.ip_address" type="text" placeholder="e.g. 192.168.1.201" class="input font-mono" />
                            </div>
                        </div>

                        <label class="inline-flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
                            <input v-model="deviceForm.is_active" type="checkbox" class="rounded border-gray-300 text-brand-700 focus:ring-brand-600" />
                            <span>Active (accept live punches)</span>
                        </label>
                    </div>

                    <div class="flex justify-end gap-2 px-5 py-3 border-t border-gray-200 bg-gray-50/60 rounded-b-lg">
                        <button type="button" @click="showDeviceModal = false" class="btn btn-secondary">Cancel</button>
                        <button type="submit" :disabled="deviceForm.processing" class="btn btn-primary">
                            {{ deviceForm.processing ? 'Saving...' : (editingDevice ? 'Update device' : 'Save device') }}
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

const tabs = computed(() => [
    { key: 'logs', label: 'Live Punch Logs', badge: liveLogs.value.length },
    { key: 'devices', label: 'Devices', badge: liveDevices.value.length },
    { key: 'mapping', label: 'Employee Mapping', badge: `${mappedEmployeesCount.value}/${props.employees.length}` },
    { key: 'guide', label: 'Device Setup Guide' },
]);

// Inline mapping reactive state
const mappingEdits = reactive({});
const syncMappingState = () => {
    for (const emp of props.employees) {
        if (!mappingEdits[emp.id]) {
            mappingEdits[emp.id] = {
                tipsoi_identifier: emp.tipsoi_identifier || '',
                rfid: emp.rfid || '',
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
        danger: true,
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
        danger: true,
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
        danger: true,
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

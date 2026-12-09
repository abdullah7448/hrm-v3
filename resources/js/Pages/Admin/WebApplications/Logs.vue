<template>
    <AdminLayout>
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3 w-full">
                <div class="flex items-center space-x-3">
                    <Link :href="route('web-applications.index')" class="text-gray-400 hover:text-gray-600">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                    </Link>
                    <span>Sync Logs: {{ webApplication.name }}</span>
                </div>
                <div class="flex items-center gap-2">
                    <button
                        v-if="webApplication.webhook_url"
                        type="button"
                        @click="testConnection"
                        class="px-3.5 py-2 bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-bold rounded-lg shadow-sm"
                    >
                        Test Connection
                    </button>
                    <Link
                        :href="route('web-applications.edit', webApplication.id)"
                        class="px-3.5 py-2 bg-gray-800 hover:bg-gray-900 text-white text-xs font-bold rounded-lg shadow-sm"
                    >
                        Edit Config
                    </Link>
                </div>
            </div>
        </template>

        <div class="space-y-4">
            <!-- Filters -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 flex flex-wrap items-center gap-3">
                <select v-model="filterStatus" @change="applyFilters" class="rounded-lg border-gray-300 text-sm">
                    <option value="">All Statuses</option>
                    <option value="success">Success</option>
                    <option value="failed">Failed</option>
                </select>

                <select v-model="filterEvent" @change="applyFilters" class="rounded-lg border-gray-300 text-sm">
                    <option value="">All Events</option>
                    <option value="employee.created">employee.created</option>
                    <option value="employee.updated">employee.updated</option>
                    <option value="employee.status_updated">employee.status_updated</option>
                    <option value="employee.deleted">employee.deleted</option>
                    <option value="employees.bulk_sync">employees.bulk_sync</option>
                    <option value="connection.test">connection.test</option>
                </select>

                <select v-model="filterCompanyId" @change="applyFilters" class="rounded-lg border-gray-300 text-sm">
                    <option value="">All Companies</option>
                    <option v-for="c in companies" :key="c.id" :value="String(c.id)">{{ c.name }}</option>
                </select>

                <button
                    v-if="filterStatus || filterEvent || filterCompanyId"
                    type="button"
                    @click="clearFilters"
                    class="text-xs font-bold text-gray-500 hover:text-gray-800 px-3 py-2"
                >
                    Reset Filters
                </button>
            </div>

            <!-- Logs Table -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="bg-gray-50 border-b border-gray-100 text-gray-500 text-xs uppercase tracking-wider">
                                <th class="p-4 font-semibold">Time</th>
                                <th class="p-4 font-semibold">Event</th>
                                <th class="p-4 font-semibold">Company / Employee</th>
                                <th class="p-4 font-semibold">HTTP</th>
                                <th class="p-4 font-semibold">Status</th>
                                <th class="p-4 font-semibold text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="log in logs" :key="log.id" class="hover:bg-gray-50/70">
                                <td class="p-4 text-xs text-gray-600 whitespace-nowrap">
                                    {{ formatDateTime(log.created_at) }}
                                    <div v-if="log.duration_ms !== null" class="text-[11px] text-gray-400">{{ log.duration_ms }} ms</div>
                                </td>
                                <td class="p-4">
                                    <span class="px-2 py-1 rounded bg-slate-100 text-slate-800 font-mono text-xs font-semibold">{{ log.event }}</span>
                                </td>
                                <td class="p-4 text-xs">
                                    <div class="font-bold text-gray-800">{{ log.company?.name || 'System / Global' }}</div>
                                    <div v-if="log.user" class="text-gray-500">{{ log.user.name }} ({{ log.user.emp_id || log.user.email }})</div>
                                    <div v-else-if="log.user_id" class="text-gray-400">Deleted Employee #{{ log.user_id }}</div>
                                </td>
                                <td class="p-4 font-mono text-xs">
                                    <span class="font-bold text-gray-700">{{ log.http_method }}</span>
                                    <span v-if="log.response_status" class="ml-2 px-2 py-0.5 rounded bg-gray-100 text-gray-700">{{ log.response_status }}</span>
                                    <span v-else class="ml-2 text-red-500">N/A</span>
                                </td>
                                <td class="p-4">
                                    <span
                                        v-if="log.status === 'success'"
                                        class="px-2.5 py-1 bg-green-100 text-green-700 rounded-full text-xs font-bold"
                                    >
                                        Success
                                    </span>
                                    <span
                                        v-else
                                        class="px-2.5 py-1 bg-red-100 text-red-700 rounded-full text-xs font-bold"
                                    >
                                        Failed
                                    </span>
                                    <div v-if="log.error_message" class="text-[11px] text-red-600 mt-1 max-w-[240px] truncate" :title="log.error_message">
                                        {{ log.error_message }}
                                    </div>
                                </td>
                                <td class="p-4 text-right space-x-2 whitespace-nowrap">
                                    <button
                                        type="button"
                                        @click="inspectLog = log"
                                        class="px-2.5 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-xs font-bold"
                                    >
                                        Inspect
                                    </button>
                                    <button
                                        type="button"
                                        @click="retryLog(log)"
                                        class="px-2.5 py-1.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 rounded-lg text-xs font-bold"
                                    >
                                        Retry
                                    </button>
                                </td>
                            </tr>
                            <tr v-if="logs.length === 0">
                                <td colspan="6" class="p-10 text-center text-gray-500">No sync logs recorded yet.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Inspect Modal -->
        <div v-if="inspectLog" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm p-4" @click.self="inspectLog = null">
            <div class="bg-white rounded-2xl max-w-3xl w-full max-h-[90vh] overflow-y-auto shadow-2xl border border-gray-100">
                <div class="p-5 border-b border-gray-100 flex justify-between items-center sticky top-0 bg-white">
                    <div>
                        <h3 class="text-lg font-bold text-gray-900">Sync Log #{{ inspectLog.id }} ({{ inspectLog.event }})</h3>
                        <p class="text-xs text-gray-500 font-mono break-all">{{ inspectLog.http_method }} {{ inspectLog.endpoint_url }}</p>
                    </div>
                    <button @click="inspectLog = null" class="text-gray-400 hover:text-gray-700 p-1">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
                <div class="p-6 space-y-4">
                    <div v-if="inspectLog.error_message" class="bg-red-50 border border-red-200 text-red-700 p-3 rounded-lg text-xs font-mono break-all">
                        <strong>Error:</strong> {{ inspectLog.error_message }}
                    </div>
                    <div>
                        <p class="text-xs font-bold text-gray-600 uppercase mb-1">Request Payload</p>
                        <pre class="bg-gray-900 text-indigo-200 text-xs p-4 rounded-lg overflow-x-auto max-h-72 font-mono">{{ prettyJson(inspectLog.request_payload) }}</pre>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-gray-600 uppercase mb-1">Response Body (HTTP {{ inspectLog.response_status ?? 'N/A' }})</p>
                        <pre class="bg-gray-900 text-green-300 text-xs p-4 rounded-lg overflow-x-auto max-h-72 font-mono">{{ prettyJson(inspectLog.response_body) || '(Empty response)' }}</pre>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>

<script setup>
import { ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { formatDateTime12h } from '@/utils/time';

const props = defineProps({
    webApplication: Object,
    logs: Array,
    companies: Array,
    filters: Object,
});

const filterStatus = ref(props.filters?.status || '');
const filterEvent = ref(props.filters?.event || '');
const filterCompanyId = ref(props.filters?.company_id ? String(props.filters.company_id) : '');
const inspectLog = ref(null);

const applyFilters = () => {
    router.get(route('web-applications.logs', props.webApplication.id), {
        status: filterStatus.value || undefined,
        event: filterEvent.value || undefined,
        company_id: filterCompanyId.value || undefined,
    }, {
        preserveState: true,
        replace: true,
    });
};

const clearFilters = () => {
    filterStatus.value = '';
    filterEvent.value = '';
    filterCompanyId.value = '';
    applyFilters();
};

const testConnection = () => {
    router.post(route('web-applications.test', props.webApplication.id), {}, { preserveScroll: true });
};

const retryLog = (log) => {
    router.post(route('web-applications.logs.retry', log.id), {}, { preserveScroll: true });
};

const formatDateTime = (val) => formatDateTime12h(val, true);

const prettyJson = (raw) => {
    if (!raw) return '';
    try {
        return JSON.stringify(JSON.parse(raw), null, 2);
    } catch {
        return raw;
    }
};
</script>

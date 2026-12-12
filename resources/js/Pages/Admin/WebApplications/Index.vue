<template>
    <AdminLayout>
        <template #header>
            <div class="flex flex-wrap justify-between items-center gap-3 w-full">
                <span>Web Applications</span>
                <Link :href="route('web-applications.create')" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-semibold shadow transition-colors inline-flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    Add Web Application
                </Link>
            </div>
        </template>

        <div class="space-y-6">
            <!-- Info Banner -->
            <div v-if="activeCompanyFilter" class="bg-emerald-50 border border-emerald-200 rounded-xl p-4 flex flex-col md:flex-row md:items-center justify-between gap-3">
                <div class="text-sm text-emerald-900">
                    <p class="font-bold">Company-Scoped View: {{ activeCompanyFilter.name }}</p>
                    <p class="text-emerald-700 text-xs mt-1">
                        Showing ONLY Web Applications exclusively connected to <strong>{{ activeCompanyFilter.name }}</strong>. Other companies' applications are hidden. Any new Web Application added here will automatically connect to {{ activeCompanyFilter.name }}.
                    </p>
                </div>
                <Link :href="route('companies.edit', activeCompanyFilter.id)" class="whitespace-nowrap px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-lg shadow-sm transition-colors text-center">
                    Manage {{ activeCompanyFilter.name }} Links →
                </Link>
            </div>
            <div v-else class="bg-indigo-50 border border-indigo-100 rounded-xl p-4 flex flex-col md:flex-row md:items-center justify-between gap-3">
                <div class="text-sm text-indigo-900">
                    <p class="font-bold">External Web Application Integrations (Exclusive Per Company)</p>
                    <p class="text-indigo-700 text-xs mt-1">
                        Register your external web applications with their API keys and webhook endpoints here. When you tick a web application for a company during Create/Edit, it becomes exclusive to that company only and will not show or connect for any other company.
                    </p>
                </div>
                <Link :href="route('companies.create')" class="whitespace-nowrap px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-lg shadow-sm transition-colors text-center">
                    Create Company & Assign Apps →
                </Link>
            </div>

            <!-- Web Applications Table -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50 border-b border-gray-100 text-gray-500 text-xs uppercase tracking-wider">
                                <th class="p-4 font-semibold">Application & Endpoints</th>
                                <th class="p-4 font-semibold">API Key & Auth</th>
                                <th class="p-4 font-semibold">Assigned Company</th>
                                <th class="p-4 font-semibold">Sync Status</th>
                                <th class="p-4 font-semibold">Status</th>
                                <th class="p-4 font-semibold text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-sm">
                            <tr v-for="app in webApplications" :key="app.id" class="hover:bg-gray-50/70 transition-colors align-top">
                                <!-- App Info -->
                                <td class="p-4">
                                    <div class="font-bold text-gray-900 text-base">{{ app.name }}</div>
                                    <div class="text-xs text-gray-400 font-mono mt-0.5">Slug: {{ app.slug }}</div>
                                    <div v-if="app.app_url" class="text-xs text-blue-600 mt-1 break-all">
                                        <a :href="app.app_url" target="_blank" class="hover:underline">{{ app.app_url }}</a>
                                    </div>
                                    <div class="mt-2">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold bg-slate-100 text-slate-700 mr-1">{{ app.http_method || 'POST' }}</span>
                                        <span v-if="app.webhook_url" class="text-xs font-mono text-gray-600 break-all">{{ app.webhook_url }}</span>
                                        <span v-else class="text-xs text-amber-600 italic">Pull API only (No Webhook URL)</span>
                                    </div>
                                    <div class="flex flex-wrap gap-1 mt-2">
                                        <span v-if="app.sync_on_create" class="px-1.5 py-0.5 text-[10px] font-bold rounded bg-emerald-50 text-emerald-700 border border-emerald-200">Create</span>
                                        <span v-if="app.sync_on_update" class="px-1.5 py-0.5 text-[10px] font-bold rounded bg-blue-50 text-blue-700 border border-blue-200">Update</span>
                                        <span v-if="app.sync_on_delete" class="px-1.5 py-0.5 text-[10px] font-bold rounded bg-rose-50 text-rose-700 border border-rose-200">Delete</span>
                                    </div>
                                </td>

                                <!-- API Key & Auth -->
                                <td class="p-4">
                                    <div class="text-xs font-semibold text-gray-500 uppercase mb-1">
                                        {{ authTypeLabel(app.auth_type, app.auth_header_name) }}
                                    </div>
                                    <div class="flex items-center gap-1.5 bg-gray-100 px-2.5 py-1.5 rounded-lg border border-gray-200 max-w-[230px]">
                                        <code class="text-xs font-mono text-gray-800 truncate flex-1">
                                            {{ revealedKeys[app.id] ? app.api_key : maskKey(app.api_key) }}
                                        </code>
                                        <button type="button" @click="toggleReveal(app.id)" class="text-gray-500 hover:text-gray-800 text-xs font-semibold px-1" :title="revealedKeys[app.id] ? 'Hide' : 'Show'">
                                            {{ revealedKeys[app.id] ? 'Hide' : 'Show' }}
                                        </button>
                                        <button type="button" @click="copyText(app.api_key, 'API Key copied!')" class="text-blue-600 hover:text-blue-800 text-xs font-semibold px-1" title="Copy API Key">
                                            Copy
                                        </button>
                                    </div>
                                    <div v-if="app.api_secret" class="text-[11px] text-emerald-700 mt-1 font-medium">
                                        HMAC Secret Configured
                                    </div>
                                </td>

                                <!-- Linked Companies -->
                                <td class="p-4">
                                    <div v-if="app.companies && app.companies.length" class="flex flex-wrap gap-1.5 max-w-[220px]">
                                        <span
                                            v-for="company in app.companies"
                                            :key="company.id"
                                            class="px-2.5 py-1 bg-indigo-50 text-indigo-700 border border-indigo-200 rounded-full text-xs font-semibold"
                                        >
                                            {{ company.name }}
                                        </span>
                                    </div>
                                    <span v-else class="text-xs text-gray-400 italic">Unassigned (Available)</span>
                                </td>

                                <!-- Sync Status -->
                                <td class="p-4">
                                    <div v-if="app.last_synced_at">
                                        <span
                                            v-if="app.last_sync_status === 'success'"
                                            class="px-2.5 py-0.5 bg-green-100 text-green-700 rounded-full text-xs font-bold"
                                        >
                                            Last Sync OK
                                        </span>
                                        <span
                                            v-else
                                            class="px-2.5 py-0.5 bg-red-100 text-red-700 rounded-full text-xs font-bold"
                                        >
                                            Last Sync Failed
                                        </span>
                                        <div class="text-xs text-gray-500 mt-1">{{ formatDateTime(app.last_synced_at) }}</div>
                                        <div v-if="app.last_sync_error" class="text-[11px] text-red-600 mt-1 max-w-[200px] truncate" :title="app.last_sync_error">
                                            {{ app.last_sync_error }}
                                        </div>
                                    </div>
                                    <span v-else class="text-xs text-gray-400">Never synced</span>
                                    <div class="mt-2">
                                        <Link :href="route('web-applications.logs', app.id)" class="text-xs text-indigo-600 hover:text-indigo-800 font-semibold hover:underline">
                                            View Logs ({{ app.sync_logs_count || 0 }})
                                        </Link>
                                    </div>
                                </td>

                                <!-- Active Status -->
                                <td class="p-4">
                                    <button
                                        type="button"
                                        @click="toggleAppStatus(app)"
                                        :class="app.is_active ? 'bg-green-100 text-green-700 hover:bg-green-200' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'"
                                        class="px-3 py-1 rounded-full text-xs font-bold transition-colors"
                                    >
                                        {{ app.is_active ? 'Active' : 'Inactive' }}
                                    </button>
                                </td>

                                <!-- Actions -->
                                <td class="p-4 text-right">
                                    <div class="flex flex-wrap justify-end gap-1.5">
                                        <button
                                            type="button"
                                            @click="openGuideModal(app)"
                                            class="px-2.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-xs font-bold transition-colors"
                                        >
                                            API Info
                                        </button>
                                        <button
                                            v-if="app.webhook_url"
                                            type="button"
                                            @click="testConnection(app)"
                                            class="px-2.5 py-1.5 bg-cyan-50 hover:bg-cyan-100 text-cyan-700 border border-cyan-200 rounded-lg text-xs font-bold transition-colors"
                                        >
                                            Test
                                        </button>
                                        <button
                                            v-if="app.webhook_url && app.is_active && app.companies_count > 0"
                                            type="button"
                                            @click="syncAll(app)"
                                            class="px-2.5 py-1.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 rounded-lg text-xs font-bold transition-colors"
                                        >
                                            Sync All
                                        </button>
                                        <Link
                                            :href="route('web-applications.edit', app.id)"
                                            class="px-2.5 py-1.5 bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200 rounded-lg text-xs font-bold transition-colors"
                                        >
                                            Edit
                                        </Link>
                                        <button
                                            type="button"
                                            @click="deleteApp(app)"
                                            class="px-2.5 py-1.5 bg-red-50 hover:bg-red-100 text-red-600 border border-red-200 rounded-lg text-xs font-bold transition-colors"
                                        >
                                            Delete
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <tr v-if="webApplications.length === 0">
                                <td colspan="6" class="p-10 text-center text-gray-500">
                                    <p class="font-semibold text-gray-700 mb-1">No web applications registered yet.</p>
                                    <p class="text-xs text-gray-500 mb-4">Add your external web applications with their API keys so you can select them when creating companies.</p>
                                    <Link :href="route('web-applications.create')" class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-lg shadow-sm">
                                        + Add Your First Web Application
                                    </Link>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Integration & API Info Modal -->
        <div v-if="guideApp" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm p-4" @click.self="guideApp = null">
            <div class="bg-white rounded-2xl max-w-3xl w-full max-h-[90vh] overflow-y-auto shadow-2xl border border-gray-100">
                <div class="p-5 border-b border-gray-100 flex justify-between items-center sticky top-0 bg-white z-10">
                    <div>
                        <h3 class="text-lg font-bold text-gray-900">Integration Guide: {{ guideApp.name }}</h3>
                        <p class="text-xs text-gray-500">Scoped strictly to companies ticked for this web application.</p>
                    </div>
                    <button @click="guideApp = null" class="text-gray-400 hover:text-gray-700 p-1">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>

                <div class="p-6 space-y-6 text-sm">
                    <!-- Pull API -->
                    <div>
                        <h4 class="font-bold text-gray-800 mb-2">1. Pull Employee Data via API (Scoped to Ticked Companies)</h4>
                        <p class="text-xs text-gray-600 mb-3">
                            Your external web application can fetch ONLY its linked companies' <code class="bg-gray-100 px-1 rounded">/employees</code> using its stored API Key:
                        </p>
                        <div class="space-y-2">
                            <div class="bg-gray-50 border rounded-lg p-3 flex items-center justify-between gap-2">
                                <code class="text-xs font-mono text-gray-800 break-all">GET {{ appBaseUrl }}/api/web-app/employees</code>
                                <button @click="copyText(`${appBaseUrl}/api/web-app/employees`, 'Endpoint copied!')" class="text-xs font-bold text-blue-600 hover:text-blue-800 shrink-0">Copy</button>
                            </div>
                            <div class="bg-gray-50 border rounded-lg p-3 flex items-center justify-between gap-2">
                                <code class="text-xs font-mono text-gray-800 break-all">GET {{ appBaseUrl }}/api/web-app/companies</code>
                                <button @click="copyText(`${appBaseUrl}/api/web-app/companies`, 'Endpoint copied!')" class="text-xs font-bold text-blue-600 hover:text-blue-800 shrink-0">Copy</button>
                            </div>
                        </div>
                        <div class="mt-3">
                            <div class="flex justify-between items-center mb-1">
                                <span class="text-xs font-semibold text-gray-600">Example cURL Request</span>
                                <button @click="copyText(sampleCurl(guideApp), 'cURL command copied!')" class="text-xs font-bold text-blue-600 hover:text-blue-800">Copy cURL</button>
                            </div>
                            <pre class="bg-gray-900 text-green-300 text-xs p-3 rounded-lg overflow-x-auto font-mono">{{ sampleCurl(guideApp) }}</pre>
                        </div>
                    </div>

                    <!-- Outbound Webhook Push -->
                    <div>
                        <h4 class="font-bold text-gray-800 mb-2">2. Automatic Real-Time Push Payload (Create / Update / Status / Delete)</h4>
                        <p class="text-xs text-gray-600 mb-2">
                            Whenever an employee is created, edited, fired/resigned, or deleted in a ticked company, Root HRM sends a <code class="bg-gray-100 px-1 rounded">{{ guideApp.http_method || 'POST' }}</code> JSON request to <code class="bg-gray-100 px-1 rounded break-all">{{ guideApp.webhook_url || '(Configure Webhook URL in Edit)' }}</code>:
                        </p>
                        <pre class="bg-gray-900 text-indigo-200 text-xs p-4 rounded-lg overflow-x-auto font-mono">{{ sampleWebhookPayload(guideApp) }}</pre>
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
import { swalConfirm, swalSuccess } from '@/utils/swal';
import { formatDateTime12h } from '@/utils/time';

const props = defineProps({
    webApplications: Array,
    activeCompanyFilter: {
        type: Object,
        default: null,
    },
    appBaseUrl: String,
});

const revealedKeys = ref({});
const guideApp = ref(null);

const toggleReveal = (id) => {
    revealedKeys.value[id] = !revealedKeys.value[id];
};

const maskKey = (key) => {
    if (!key) return '';
    if (key.length <= 10) return '••••••••';
    return key.slice(0, 6) + '••••••••' + key.slice(-4);
};

const authTypeLabel = (type, headerName) => {
    if (type === 'bearer') return 'Bearer Token';
    if (type === 'x_api_key') return `Header: ${headerName || 'X-API-KEY'}`;
    if (type === 'body_token') return `Body: ${headerName || 'api_key'}`;
    if (type === 'basic') return 'Basic Auth';
    return type || 'Bearer Token';
};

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

const openGuideModal = (app) => {
    guideApp.value = app;
};

const sampleCurl = (app) => {
    return `curl -X GET "${props.appBaseUrl}/api/web-app/employees" \\\n  -H "Authorization: Bearer ${app.api_key}" \\\n  -H "Accept: application/json"`;
};

const sampleWebhookPayload = (app) => {
    return JSON.stringify({
        event: 'employee.updated',
        timestamp: new Date().toISOString(),
        source: 'BluHRM',
        web_application: {
            id: app.id,
            name: app.name,
            slug: app.slug,
        },
        company: {
            id: 1,
            name: 'Example Company Ltd',
            email: 'company@example.com',
            phone: '+8801700000000',
            status: 'active',
        },
        employee: {
            id: 42,
            company_id: 1,
            emp_id: 'EMP-1001',
            name: 'John Doe',
            email: 'john@example.com',
            phone: '+8801711111111',
            designation: 'Software Engineer',
            department: 'Engineering',
            basic_salary: 50000,
            shift_type: 'morning',
            joining_date: '2026-01-15',
            is_active: true,
            employment_status: 'active',
        },
    }, null, 2);
};

const formatDateTime = (value) => formatDateTime12h(value, true);

const toggleAppStatus = (app) => {
    router.post(route('web-applications.toggle-status', app.id), {}, { preserveScroll: true });
};

const testConnection = (app) => {
    router.post(route('web-applications.test', app.id), {}, { preserveScroll: true });
};

const syncAll = async (app) => {
    const confirmed = await swalConfirm({
        title: `Sync all employees to ${app.name}?`,
        text: `This will push all /employees data for the ${app.companies_count} linked company(s) to ${app.name}.`,
        confirmButtonText: 'Yes, Sync Now',
        confirmButtonColor: '#4f46e5',
        icon: 'question',
    });
    if (confirmed) {
        router.post(route('web-applications.sync-all', app.id), {}, { preserveScroll: true });
    }
};

const deleteApp = async (app) => {
    const confirmed = await swalConfirm({
        title: 'Delete Web Application?',
        text: `Are you sure you want to delete "${app.name}"? All linked companies will stop syncing to it and its sync logs will be removed.`,
        confirmButtonText: 'Yes, Delete',
        confirmButtonColor: '#dc2626',
        icon: 'warning',
    });
    if (confirmed) {
        router.delete(route('web-applications.destroy', app.id), { preserveScroll: true });
    }
};
</script>

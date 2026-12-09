<template>
    <AdminLayout>
        <template #header>
            <div class="flex items-center space-x-4">
                <Link :href="route('web-applications.index')" class="text-gray-400 hover:text-gray-600">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                </Link>
                <span>Edit Web Application: {{ webApplication.name }}</span>
            </div>
        </template>

        <div class="max-w-4xl bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mt-4">
            <form @submit.prevent="submit" class="p-8 space-y-8">
                <!-- Linked Companies Summary -->
                <div v-if="webApplication.companies && webApplication.companies.length" class="bg-indigo-50 border border-indigo-100 rounded-xl p-4">
                    <p class="text-xs font-bold text-indigo-800 uppercase tracking-wider mb-2">
                        Currently Linked Companies ({{ webApplication.companies.length }})
                    </p>
                    <div class="flex flex-wrap gap-2">
                        <span
                            v-for="company in webApplication.companies"
                            :key="company.id"
                            class="px-3 py-1 bg-white text-indigo-700 border border-indigo-200 rounded-full text-xs font-bold"
                        >
                            {{ company.name }}
                        </span>
                    </div>
                </div>

                <!-- 1. Basic Information -->
                <div>
                    <h3 class="text-base font-bold text-gray-800 border-b border-gray-100 pb-2 mb-4">1. Application Information</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Application Name <span class="text-red-500">*</span></label>
                            <input v-model="form.name" type="text" required class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 text-sm">
                            <div v-if="form.errors.name" class="text-red-500 text-xs mt-1">{{ form.errors.name }}</div>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Application Website / Base URL</label>
                            <input v-model="form.app_url" type="url" class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 text-sm" placeholder="https://crm.example.com">
                            <div v-if="form.errors.app_url" class="text-red-500 text-xs mt-1">{{ form.errors.app_url }}</div>
                        </div>

                        <div class="md:col-span-2">
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Description / Notes</label>
                            <textarea v-model="form.description" rows="2" class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 text-sm"></textarea>
                            <div v-if="form.errors.description" class="text-red-500 text-xs mt-1">{{ form.errors.description }}</div>
                        </div>
                    </div>
                </div>

                <!-- 2. Webhook / Employee Sync Endpoint -->
                <div>
                    <h3 class="text-base font-bold text-gray-800 border-b border-gray-100 pb-2 mb-4">2. Real-Time Employee Sync Endpoint (Push)</h3>
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                        <div class="md:col-span-2">
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Employee Sync / Webhook URL</label>
                            <input v-model="form.webhook_url" type="url" class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 text-sm font-mono" placeholder="https://crm.example.com/api/hrm/employees/sync">
                            <div v-if="form.errors.webhook_url" class="text-red-500 text-xs mt-1">{{ form.errors.webhook_url }}</div>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">HTTP Method <span class="text-red-500">*</span></label>
                            <select v-model="form.http_method" class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 text-sm">
                                <option value="POST">POST</option>
                                <option value="PUT">PUT</option>
                                <option value="PATCH">PATCH</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Timeout (sec)</label>
                            <input v-model.number="form.timeout_seconds" type="number" min="3" max="60" class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 text-sm">
                        </div>
                    </div>

                    <div class="mt-5 bg-gray-50 p-4 rounded-xl border border-gray-100">
                        <p class="text-xs font-bold text-gray-600 uppercase tracking-wider mb-3">Automatic Sync Triggers</p>
                        <div class="flex flex-wrap gap-6">
                            <label class="inline-flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
                                <input v-model="form.sync_on_create" type="checkbox" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                <span>On Employee Create</span>
                            </label>
                            <label class="inline-flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
                                <input v-model="form.sync_on_update" type="checkbox" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                <span>On Employee Edit / Update / Status Change</span>
                            </label>
                            <label class="inline-flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
                                <input v-model="form.sync_on_delete" type="checkbox" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                <span>On Employee Delete / Terminate</span>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- 3. API Key & Authentication -->
                <div>
                    <h3 class="text-base font-bold text-gray-800 border-b border-gray-100 pb-2 mb-4">3. API Key & Authentication</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Authentication Type <span class="text-red-500">*</span></label>
                            <select v-model="form.auth_type" class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 text-sm">
                                <option value="bearer">Bearer Token (Authorization: Bearer &lt;key&gt;)</option>
                                <option value="x_api_key">Custom Header (e.g. X-API-KEY)</option>
                                <option value="body_token">JSON Request Body Field (e.g. api_key)</option>
                                <option value="basic">Basic Auth (API Key + Secret)</option>
                            </select>
                        </div>

                        <div v-if="form.auth_type === 'x_api_key' || form.auth_type === 'body_token'">
                            <label class="block text-sm font-semibold text-gray-700 mb-2">
                                {{ form.auth_type === 'x_api_key' ? 'Header Name' : 'Body Field Name' }}
                            </label>
                            <input
                                v-model="form.auth_header_name"
                                type="text"
                                class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 text-sm font-mono"
                            >
                        </div>

                        <div class="md:col-span-2">
                            <label class="block text-sm font-semibold text-gray-700 mb-2">API Key <span class="text-red-500">*</span></label>
                            <div class="flex flex-col sm:flex-row gap-2">
                                <input
                                    v-model="form.api_key"
                                    :type="showApiKey ? 'text' : 'password'"
                                    required
                                    class="flex-1 px-4 py-2.5 rounded-lg border border-gray-300 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 text-sm font-mono"
                                >
                                <button type="button" @click="showApiKey = !showApiKey" class="px-3 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold rounded-lg">
                                    {{ showApiKey ? 'Hide' : 'Show' }}
                                </button>
                                <button type="button" @click="regenerateApiKey" class="px-4 py-2.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 text-xs font-bold rounded-lg whitespace-nowrap">
                                    Regenerate Key
                                </button>
                            </div>
                            <p class="text-xs text-gray-500 mt-1">
                                Pull API URL: <code class="bg-gray-100 px-1 rounded">{{ appBaseUrl }}/api/web-app/employees</code>
                            </p>
                            <div v-if="form.errors.api_key" class="text-red-500 text-xs mt-1">{{ form.errors.api_key }}</div>
                        </div>

                        <div class="md:col-span-2">
                            <label class="block text-sm font-semibold text-gray-700 mb-2">API Secret / Webhook Signing Secret (Optional)</label>
                            <div class="flex flex-col sm:flex-row gap-2">
                                <input
                                    v-model="form.api_secret"
                                    :type="showSecret ? 'text' : 'password'"
                                    class="flex-1 px-4 py-2.5 rounded-lg border border-gray-300 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 text-sm font-mono"
                                >
                                <button type="button" @click="showSecret = !showSecret" class="px-3 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold rounded-lg">
                                    {{ showSecret ? 'Hide' : 'Show' }}
                                </button>
                                <button type="button" @click="generateSecret" class="px-4 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold rounded-lg whitespace-nowrap">
                                    Generate Secret
                                </button>
                            </div>
                            <div v-if="form.errors.api_secret" class="text-red-500 text-xs mt-1">{{ form.errors.api_secret }}</div>
                        </div>
                    </div>

                    <!-- Custom Headers -->
                    <div class="mt-6">
                        <div class="flex justify-between items-center mb-2">
                            <label class="block text-sm font-semibold text-gray-700">Custom HTTP Headers (Optional)</label>
                            <button type="button" @click="addHeader" class="text-xs font-bold text-blue-600 hover:text-blue-800">+ Add Header</button>
                        </div>
                        <div v-if="form.custom_headers.length" class="space-y-2">
                            <div v-for="(header, index) in form.custom_headers" :key="index" class="flex gap-2 items-center">
                                <input v-model="header.key" type="text" placeholder="Header Key" class="w-1/2 px-3 py-2 rounded-lg border border-gray-300 text-sm font-mono">
                                <input v-model="header.value" type="text" placeholder="Header Value" class="w-1/2 px-3 py-2 rounded-lg border border-gray-300 text-sm font-mono">
                                <button type="button" @click="removeHeader(index)" class="px-2.5 py-2 bg-red-50 text-red-600 hover:bg-red-100 rounded-lg text-xs font-bold">✕</button>
                            </div>
                        </div>
                        <p v-else class="text-xs text-gray-400 italic">No extra headers configured.</p>
                    </div>
                </div>

                <!-- 4. Status & Submit -->
                <div class="flex flex-col sm:flex-row justify-between items-center pt-5 border-t border-gray-100 gap-4">
                    <label class="inline-flex items-center gap-2 text-sm font-semibold text-gray-700 cursor-pointer">
                        <input v-model="form.is_active" type="checkbox" class="rounded border-gray-300 text-green-600 focus:ring-green-500 w-4 h-4">
                        <span>Active (Enable employee sync for linked companies)</span>
                    </label>

                    <div class="flex items-center gap-3">
                        <Link :href="route('web-applications.index')" class="px-6 py-2.5 text-gray-600 hover:text-gray-800 font-medium text-sm">Cancel</Link>
                        <button type="submit" :disabled="form.processing" class="bg-blue-600 hover:bg-blue-700 text-white px-8 py-2.5 rounded-lg font-semibold text-sm shadow transition-colors disabled:opacity-50">
                            {{ form.processing ? 'Updating...' : 'Update Web Application' }}
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </AdminLayout>
</template>

<script setup>
import { ref } from 'vue';
import { useForm, Link } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const props = defineProps({
    webApplication: Object,
    appBaseUrl: String,
});

const showApiKey = ref(false);
const showSecret = ref(false);

const normalizedHeaders = Array.isArray(props.webApplication.custom_headers)
    ? props.webApplication.custom_headers.map((h) => ({ key: h.key || '', value: h.value || '' }))
    : [];

const form = useForm({
    name: props.webApplication.name || '',
    app_url: props.webApplication.app_url || '',
    webhook_url: props.webApplication.webhook_url || '',
    http_method: props.webApplication.http_method || 'POST',
    api_key: props.webApplication.api_key || '',
    api_secret: props.webApplication.api_secret || '',
    auth_type: props.webApplication.auth_type || 'bearer',
    auth_header_name: props.webApplication.auth_header_name || 'X-API-KEY',
    custom_headers: normalizedHeaders,
    timeout_seconds: props.webApplication.timeout_seconds || 15,
    sync_on_create: Boolean(props.webApplication.sync_on_create),
    sync_on_update: Boolean(props.webApplication.sync_on_update),
    sync_on_delete: Boolean(props.webApplication.sync_on_delete),
    is_active: Boolean(props.webApplication.is_active),
    description: props.webApplication.description || '',
});

const randomToken = (prefix, length = 36) => {
    const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
    let out = prefix;
    for (let i = 0; i < length; i++) {
        out += chars.charAt(Math.floor(Math.random() * chars.length));
    }
    return out;
};

const regenerateApiKey = () => {
    form.api_key = randomToken('hrm_', 40);
    showApiKey.value = true;
};

const generateSecret = () => {
    form.api_secret = randomToken('sec_', 36);
    showSecret.value = true;
};

const addHeader = () => {
    form.custom_headers.push({ key: '', value: '' });
};

const removeHeader = (index) => {
    form.custom_headers.splice(index, 1);
};

const submit = () => {
    form.put(route('web-applications.update', props.webApplication.id));
};
</script>

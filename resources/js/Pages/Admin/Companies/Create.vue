<template>
    <AdminLayout>
        <template #header>
            <div class="flex items-center space-x-4">
                <Link :href="route('companies.index')" class="text-gray-400 hover:text-gray-600">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                </Link>
                <span>Add New Company</span>
            </div>
        </template>

        <div class="max-w-3xl bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mt-4">
            <div class="p-8">
                <form @submit.prevent="submit">
                    <!-- Company Name -->
                    <div class="mb-6">
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Company Name <span class="text-red-500">*</span></label>
                        <input v-model="form.name" type="text" class="w-full px-4 py-3 rounded-lg border border-gray-200 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 transition-colors" placeholder="e.g. Whexsoft Agency">
                        <div v-if="form.errors.name" class="text-red-500 text-xs mt-1">{{ form.errors.name }}</div>
                    </div>

                    <!-- Email & Phone (Grid) -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Email Address <span class="text-red-500">*</span></label>
                            <input v-model="form.email" type="email" class="w-full px-4 py-3 rounded-lg border border-gray-200 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 transition-colors" placeholder="contact@company.com">
                            <div v-if="form.errors.email" class="text-red-500 text-xs mt-1">{{ form.errors.email }}</div>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Phone Number</label>
                            <input v-model="form.phone" type="text" class="w-full px-4 py-3 rounded-lg border border-gray-200 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 transition-colors" placeholder="+880 1XXX XXXXXX">
                            <div v-if="form.errors.phone" class="text-red-500 text-xs mt-1">{{ form.errors.phone }}</div>
                        </div>
                    </div>

                    <!-- Connected Web Applications (Tick / Checkboxes) -->
                    <div class="mb-8 pt-6 border-t border-gray-100">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                            <div>
                                <label class="block text-sm font-bold text-gray-800">Connected Web Applications (Employee Data Sync)</label>
                                <p class="text-xs text-gray-500 mt-0.5">
                                    Tick available (unassigned) web applications for this company. Each web application is <strong>exclusive to one company</strong> and will not appear or connect for any other company.
                                </p>
                            </div>
                            <div v-if="webApplications && webApplications.length" class="flex items-center gap-2 text-xs">
                                <button type="button" @click="selectAllApps" class="text-blue-600 hover:text-blue-800 font-semibold">Select All</button>
                                <span class="text-gray-300">|</span>
                                <button type="button" @click="clearAllApps" class="text-gray-500 hover:text-gray-700 font-semibold">Clear</button>
                            </div>
                        </div>

                        <div v-if="webApplications && webApplications.length" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <label
                                v-for="app in webApplications"
                                :key="app.id"
                                :class="isSelected(app.id) ? 'border-blue-500 bg-blue-50/60 ring-1 ring-blue-200' : 'border-gray-200 hover:border-gray-300 bg-white'"
                                class="flex items-start gap-3 p-4 rounded-xl border cursor-pointer transition-all"
                            >
                                <input
                                    type="checkbox"
                                    :value="app.id"
                                    v-model="form.web_application_ids"
                                    class="mt-0.5 rounded border-gray-300 text-blue-600 focus:ring-blue-500 w-4 h-4"
                                >
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-bold text-sm text-gray-900 truncate">{{ app.name }}</span>
                                        <span
                                            v-if="app.is_active"
                                            class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-green-100 text-green-700 shrink-0"
                                        >
                                            Active
                                        </span>
                                        <span
                                            v-else
                                            class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-gray-100 text-gray-500 shrink-0"
                                        >
                                            Inactive
                                        </span>
                                    </div>
                                    <p v-if="app.webhook_url" class="text-[11px] font-mono text-gray-500 truncate mt-1" :title="app.webhook_url">{{ app.webhook_url }}</p>
                                    <p v-else-if="app.app_url" class="text-[11px] text-gray-500 truncate mt-1">{{ app.app_url }}</p>
                                    <p v-if="app.description" class="text-xs text-gray-500 mt-1 line-clamp-2">{{ app.description }}</p>
                                </div>
                            </label>
                        </div>

                        <div v-else class="bg-gray-50 border border-dashed border-gray-300 rounded-xl p-5 text-center">
                            <p class="text-sm text-gray-600 font-medium">No unassigned web applications available.</p>
                            <p class="text-xs text-gray-500 mt-1">All existing web applications are already assigned to other companies, or none have been created yet.</p>
                            <Link :href="route('web-applications.create')" class="inline-block mt-3 px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-lg">
                                + Add Web Application
                            </Link>
                        </div>
                        <div v-if="form.errors.web_application_ids" class="text-red-500 text-xs mt-2">{{ form.errors.web_application_ids }}</div>
                    </div>

                    <!-- Submit Button -->
                    <div class="flex justify-end pt-4 border-t border-gray-100">
                        <Link :href="route('companies.index')" class="px-6 py-3 text-gray-500 hover:text-gray-700 font-medium mr-4">Cancel</Link>
                        <button type="submit" :disabled="form.processing" class="bg-blue-600 hover:bg-blue-700 text-white px-8 py-3 rounded-lg font-semibold shadow transition-colors disabled:opacity-50">
                            {{ form.processing ? 'Saving...' : 'Save Company' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AdminLayout>
</template>

<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { useForm, Link } from '@inertiajs/vue3';

const props = defineProps({
    webApplications: {
        type: Array,
        default: () => [],
    },
});

const form = useForm({
    name: '',
    email: '',
    phone: '',
    web_application_ids: [],
});

const isSelected = (id) => form.web_application_ids.includes(id);

const selectAllApps = () => {
    form.web_application_ids = props.webApplications.map((app) => app.id);
};

const clearAllApps = () => {
    form.web_application_ids = [];
};

const submit = () => {
    form.post(route('companies.store'));
};
</script>

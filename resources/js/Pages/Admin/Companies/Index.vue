<template>
    <AdminLayout>
        <template #header>
            <div class="flex flex-wrap justify-between items-center gap-3 w-full">
                <span>Companies / Clients</span>
                <div class="flex items-center gap-2">
                    <Link :href="route('web-applications.index')" class="bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 px-4 py-2 rounded-lg text-sm font-semibold transition-colors">
                        Manage Web Apps
                    </Link>
                    <Link :href="route('companies.create')" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-semibold shadow transition-colors">
                        + Add New Company
                    </Link>
                </div>
            </div>
        </template>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50 border-b border-gray-100 text-gray-500 text-xs uppercase tracking-wider">
                            <th class="p-4 font-semibold">Company Name</th>
                            <th class="p-4 font-semibold">Contact Info</th>
                            <th class="p-4 font-semibold">Connected Web Apps</th>
                            <th class="p-4 font-semibold">Joined Date</th>
                            <th class="p-4 font-semibold">Status</th>
                            <th class="p-4 font-semibold text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-for="company in companies" :key="company.id" class="hover:bg-gray-50 transition-colors">
                            <td class="p-4">
                                <div class="font-bold text-gray-900">{{ company.name }}</div>
                                <div class="text-xs text-gray-500 mt-1">ID: #{{ company.id }}</div>
                            </td>
                            <td class="p-4 text-sm text-gray-600">
                                <div>{{ company.email }}</div>
                                <div>{{ company.phone }}</div>
                            </td>
                            <td class="p-4">
                                <div v-if="company.web_applications && company.web_applications.length" class="flex flex-wrap gap-1.5 max-w-[240px]">
                                    <span
                                        v-for="app in company.web_applications"
                                        :key="app.id"
                                        :class="app.is_active ? 'bg-indigo-50 text-indigo-700 border-indigo-200' : 'bg-gray-100 text-gray-500 border-gray-200'"
                                        class="px-2.5 py-0.5 rounded-full text-xs font-semibold border"
                                    >
                                        {{ app.name }}
                                    </span>
                                </div>
                                <span v-else class="text-xs text-gray-400 italic">None</span>
                            </td>
                            <td class="p-4 text-sm text-gray-600">
                                {{ new Date(company.created_at).toLocaleDateString() }}
                            </td>
                            <td class="p-4">
                                <span v-if="company.status === 'active'" class="px-3 py-1 bg-green-100 text-green-700 rounded-full text-xs font-bold">Active</span>
                                <span v-else class="px-3 py-1 bg-red-100 text-red-700 rounded-full text-xs font-bold">Inactive</span>
                            </td>
                            <td class="p-4 text-right space-x-2 whitespace-nowrap">
                                <button
                                    v-if="hasPushableApps(company)"
                                    type="button"
                                    @click="syncCompanyApps(company)"
                                    class="px-3 py-1.5 bg-cyan-50 hover:bg-cyan-100 text-cyan-700 border border-cyan-200 rounded-md text-xs font-bold transition-colors"
                                >
                                    Sync Apps
                                </button>
                                <Link :href="route('companies.edit', company.id)" class="text-blue-600 hover:text-blue-900 text-sm font-semibold">
                                    Edit
                                </Link>
                                <Link :href="route('companies.destroy', company.id)" method="delete" as="button" class="text-red-500 hover:text-red-700 text-sm font-semibold" preserve-scroll>
                                    Delete
                                </Link>
                                <Link
                                    :href="route('companies.manage', company.id)"
                                    class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-md text-sm font-bold transition-colors inline-block"
                                >
                                    Login As / Manage
                                </Link>
                            </td>
                        </tr>

                        <!-- Empty State -->
                        <tr v-if="companies.length === 0">
                            <td colspan="6" class="p-8 text-center text-gray-500">
                                No companies found. Add a new company to get started.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AdminLayout>
</template>

<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Link, router } from '@inertiajs/vue3';
import { swalConfirm } from '@/utils/swal';

defineProps({
    companies: Array
});

const hasPushableApps = (company) => {
    return (company.web_applications || []).some((app) => app.is_active && app.webhook_url);
};

const syncCompanyApps = async (company) => {
    const confirmed = await swalConfirm({
        title: `Sync ${company.name} Employees?`,
        text: `Push all /employees of ${company.name} to its connected active web application(s)?`,
        confirmButtonText: 'Yes, Sync Now',
        confirmButtonColor: '#0891b2',
        icon: 'question',
    });
    if (confirmed) {
        router.post(route('companies.sync-web-apps', company.id), {}, { preserveScroll: true });
    }
};
</script>

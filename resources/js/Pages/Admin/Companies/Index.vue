<template>
    <AdminLayout>
        <template #header>Companies</template>

        <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
            <p class="page-subtitle">Client companies on the platform. Use Manage to work inside a company.</p>
            <Link :href="route('companies.create')" class="btn btn-primary">Add company</Link>
        </div>

        <div class="card">
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Company</th>
                            <th>Contact</th>
                            <th>Joined</th>
                            <th>Status</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="company in companies" :key="company.id">
                            <td>
                                <div class="flex items-center gap-3">
                                    <span class="avatar rounded-md">{{ company.name?.charAt(0)?.toUpperCase() }}</span>
                                    <div>
                                        <div class="cell-primary">{{ company.name }}</div>
                                        <div class="cell-secondary">ID #{{ company.id }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div>{{ company.email }}</div>
                                <div class="cell-secondary">{{ company.phone }}</div>
                            </td>
                            <td class="whitespace-nowrap tabular-nums">
                                {{ new Date(company.created_at).toLocaleDateString() }}
                            </td>
                            <td>
                                <span v-if="company.status === 'active'" class="badge badge-green">Active</span>
                                <span v-else class="badge badge-red">Inactive</span>
                            </td>
                            <td class="text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1">
                                    <Link :href="route('companies.edit', company.id)" class="btn btn-ghost btn-sm">Edit</Link>
                                    <button type="button" class="btn btn-danger-ghost btn-sm" @click="deleteCompany(company)">Delete</button>
                                    <Link :href="route('companies.manage', company.id)" class="btn btn-secondary btn-sm">
                                        Manage
                                    </Link>
                                </div>
                            </td>
                        </tr>

                        <tr v-if="companies.length === 0">
                            <td colspan="5" class="empty">No companies yet. Add a company to get started.</td>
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

// Deleting a company also removes all of its users and their documents.
const deleteCompany = async (company) => {
    const ok = await swalConfirm({
        title: `Delete ${company.name}?`,
        text: 'All employees, attendance and documents of this company will be permanently deleted. This cannot be undone.',
        confirmButtonText: 'Delete company',
        danger: true,
    });
    if (ok) router.delete(route('companies.destroy', company.id), { preserveScroll: true });
};
</script>

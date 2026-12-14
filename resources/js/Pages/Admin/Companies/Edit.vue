<template>
    <AdminLayout>
        <template #header>Edit company</template>

        <div class="max-w-3xl">
            <div class="mb-5">
                <Link :href="route('companies.index')" class="inline-flex items-center gap-1 text-sm text-gray-500 hover:text-gray-900">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"></path></svg>
                    Companies
                </Link>
                <h1 class="page-title mt-1">{{ company.name }}</h1>
            </div>

            <form @submit.prevent="submit" class="card">
                <div class="card-header">
                    <h2 class="section-title">Company details</h2>
                </div>
                <div class="card-body space-y-5">
                    <div>
                        <label class="label">Company name <span class="text-red-500">*</span></label>
                        <input v-model="form.name" type="text" class="input">
                        <div v-if="form.errors.name" class="field-error">{{ form.errors.name }}</div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label class="label">Email <span class="text-red-500">*</span></label>
                            <input v-model="form.email" type="email" class="input">
                            <div v-if="form.errors.email" class="field-error">{{ form.errors.email }}</div>
                        </div>
                        <div>
                            <label class="label">Phone</label>
                            <input v-model="form.phone" type="text" class="input">
                        </div>
                        <div>
                            <label class="label">Status</label>
                            <select v-model="form.status" class="select">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="card-footer">
                    <Link :href="route('companies.index')" class="btn btn-ghost">Cancel</Link>
                    <button type="submit" :disabled="form.processing" class="btn btn-primary">
                        {{ form.processing ? 'Updating...' : 'Update company' }}
                    </button>
                </div>
            </form>
        </div>
    </AdminLayout>
</template>

<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { useForm, Link } from '@inertiajs/vue3';

const props = defineProps({
    company: Object,
});

const form = useForm({
    name: props.company.name,
    email: props.company.email,
    phone: props.company.phone || '',
    status: props.company.status,
});

const submit = () => {
    form.put(route('companies.update', props.company.id));
};
</script>

<template>
    <AdminLayout>
        <template #header>
            Departments
        </template>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-5 items-start">

            <!-- Create / edit form -->
            <div class="col-span-1">
                <form @submit.prevent="submit" class="card">
                    <div class="card-header">
                        <h2 class="section-title">{{ editMode ? 'Edit department' : 'Add department' }}</h2>
                    </div>

                    <div class="card-body space-y-4">
                        <div>
                            <label class="label">Department name <span class="text-red-500">*</span></label>
                            <input
                                type="text"
                                v-model="form.name"
                                class="input"
                                placeholder="e.g. IT, HR, Sales"
                                required
                            />
                            <div v-if="form.errors.name" class="field-error">{{ form.errors.name }}</div>
                        </div>

                        <div>
                            <label class="label">Parent department</label>
                            <select v-model="form.parent_id" class="select">
                                <option :value="null">None (main department)</option>
                                <!-- Only main departments are listed to avoid deep nesting -->
                                <option v-for="dept in departments" :key="dept.id" :value="dept.id">
                                    Under: {{ dept.name }}
                                </option>
                            </select>
                            <p class="hint">Leave empty to create a main department.</p>
                        </div>
                    </div>

                    <div class="card-footer">
                        <button
                            v-if="editMode"
                            @click="resetForm"
                            type="button"
                            class="btn btn-ghost"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="btn btn-primary"
                        >
                            {{ editMode ? 'Update' : 'Save' }}
                        </button>
                    </div>
                </form>
            </div>

            <!-- Department list -->
            <div class="col-span-1 md:col-span-2">
                <div class="card">
                    <div class="card-header">
                        <h2 class="section-title">
                            All departments
                            <span class="ml-1 font-normal text-gray-500">{{ departments.length }}</span>
                        </h2>
                    </div>

                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Main department</th>
                                    <th>Sub-departments</th>
                                    <th class="text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="dept in departments" :key="dept.id">
                                    <td class="cell-primary align-top">
                                        {{ dept.name }}
                                    </td>

                                    <td>
                                        <ul v-if="dept.sub_departments.length > 0" class="divide-y divide-gray-100 rounded-md border border-gray-200">
                                            <li v-for="sub in dept.sub_departments" :key="sub.id" class="flex items-center justify-between gap-2 px-3 py-1.5 text-sm text-gray-700">
                                                <span>{{ sub.name }}</span>
                                                <div class="flex gap-0.5">
                                                    <button @click="editDept(sub)" class="btn btn-ghost btn-xs">Edit</button>
                                                    <button @click="deleteDept(sub.id)" class="btn btn-danger-ghost btn-xs">Delete</button>
                                                </div>
                                            </li>
                                        </ul>
                                        <span v-else class="text-xs text-gray-400">No sub-departments</span>
                                    </td>

                                    <td class="text-right align-top">
                                        <div class="inline-flex items-center gap-1">
                                            <button @click="editDept(dept)" class="btn btn-ghost btn-sm">Edit</button>
                                            <button @click="deleteDept(dept.id)" class="btn btn-danger-ghost btn-sm">Delete</button>
                                        </div>
                                    </td>
                                </tr>

                                <tr v-if="departments.length === 0">
                                    <td colspan="3" class="empty">
                                        No departments yet. Add one using the form.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </AdminLayout>
</template>

<script setup>
import { ref } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { swalConfirm } from '@/utils/swal';

const props = defineProps({
    departments: Array
});

const editMode = ref(false);
const editingId = ref(null);

const form = useForm({
    name: '',
    parent_id: null,
});

const submit = () => {
    if (editMode.value) {
        form.put(route('departments.update', editingId.value), {
            preserveScroll: true,
            onSuccess: () => resetForm(),
        });
    } else {
        form.post(route('departments.store'), {
            preserveScroll: true,
            onSuccess: () => resetForm(),
        });
    }
};

const editDept = (dept) => {
    editMode.value = true;
    editingId.value = dept.id;
    form.name = dept.name;
    form.parent_id = dept.parent_id;
};

const deleteDept = async (id) => {
    const confirmed = await swalConfirm({
        title: 'Delete Department?',
        text: 'Are you sure you want to delete this department? If it is a Main Department, all its Sub-departments will also be deleted!',
        confirmButtonText: 'Yes, Delete',
        danger: true,
    });
    if (confirmed) {
        router.delete(route('departments.destroy', id), {
            preserveScroll: true
        });
    }
};

const resetForm = () => {
    form.reset();
    form.clearErrors();
    editMode.value = false;
    editingId.value = null;
};
</script>

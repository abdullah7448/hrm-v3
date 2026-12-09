<template>
    <AdminLayout>
        <template #header>
            Department Management
        </template>

        <div class="mt-4 grid grid-cols-1 md:grid-cols-3 gap-6">
            
            <!-- Left Side: Create / Edit Form -->
            <div class="col-span-1">
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                    <h3 class="text-lg font-bold text-gray-800 mb-4 border-b pb-2">
                        {{ editMode ? 'Edit Department' : 'Add New Department' }}
                    </h3>
                    
                    <form @submit.prevent="submit">
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Department Name *</label>
                            <input 
                                type="text" 
                                v-model="form.name" 
                                class="w-full border-gray-300 rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500" 
                                placeholder="e.g. IT, HR, Sales"
                                required 
                            />
                        </div>

                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Parent Department</label>
                            <select 
                                v-model="form.parent_id" 
                                class="w-full border-gray-300 rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500"
                            >
                                <option :value="null">-- This is a Main Department --</option>
                                <!-- Only showing main departments in dropdown to avoid deep nesting -->
                                <option v-for="dept in departments" :key="dept.id" :value="dept.id">
                                    Under: {{ dept.name }}
                                </option>
                            </select>
                            <p class="text-xs text-gray-500 mt-1">Leave empty to create a Main Department.</p>
                        </div>

                        <div class="flex gap-2 mt-6">
                            <button 
                                type="submit" 
                                :disabled="form.processing"
                                class="w-full py-2 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-lg transition-colors"
                            >
                                {{ editMode ? 'Update' : 'Save' }}
                            </button>
                            <button 
                                v-if="editMode" 
                                @click="resetForm" 
                                type="button" 
                                class="w-full py-2 bg-gray-500 hover:bg-gray-600 text-white font-bold rounded-lg transition-colors"
                            >
                                Cancel
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Right Side: Department List -->
            <div class="col-span-1 md:col-span-2">
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="p-5 border-b border-gray-100 bg-gray-50">
                        <h3 class="text-lg font-bold text-gray-800">Department List</h3>
                    </div>
                    
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-white border-b border-gray-100 text-gray-500 text-xs uppercase tracking-wider">
                                    <th class="p-4 font-semibold">Main Department</th>
                                    <th class="p-4 font-semibold">Sub-Departments</th>
                                    <th class="p-4 font-semibold text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <tr v-for="dept in departments" :key="dept.id" class="hover:bg-slate-50 transition">
                                    
                                    <!-- Main Dept Name -->
                                    <td class="p-4 font-bold text-gray-900">
                                        {{ dept.name }}
                                    </td>
                                    
                                    <!-- Sub Departments List -->
                                    <td class="p-4">
                                        <div v-if="dept.sub_departments.length > 0" class="flex flex-col gap-2">
                                            <div v-for="sub in dept.sub_departments" :key="sub.id" class="flex items-center justify-between bg-gray-100 px-3 py-1.5 rounded text-sm text-gray-700">
                                                <span>{{ sub.name }}</span>
                                                <div class="flex gap-2">
                                                    <button @click="editDept(sub)" class="text-amber-600 hover:text-amber-800 font-bold text-xs">Edit</button>
                                                    <button @click="deleteDept(sub.id)" class="text-red-600 hover:text-red-800 font-bold text-xs">Del</button>
                                                </div>
                                            </div>
                                        </div>
                                        <span v-else class="text-xs text-gray-400">No Sub-departments</span>
                                    </td>

                                    <!-- Main Dept Actions -->
                                    <td class="p-4 text-right">
                                        <div class="flex items-center justify-end gap-2">
                                            <button @click="editDept(dept)" class="px-3 py-1.5 bg-amber-50 text-amber-600 hover:bg-amber-500 hover:text-white border border-amber-200 text-xs font-bold rounded transition-colors">
                                                Edit
                                            </button>
                                            <button @click="deleteDept(dept.id)" class="px-3 py-1.5 bg-red-50 text-red-600 hover:bg-red-600 hover:text-white border border-red-200 text-xs font-bold rounded transition-colors">
                                                Delete
                                            </button>
                                        </div>
                                    </td>
                                </tr>

                                <tr v-if="departments.length === 0">
                                    <td colspan="3" class="p-8 text-center text-gray-500 font-medium">
                                        No departments found. Create one from the left panel.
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
        confirmButtonColor: '#dc2626',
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
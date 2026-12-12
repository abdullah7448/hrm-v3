<template>
    <AdminLayout>
        <template #header>
            Edit Employee: {{ employee.name }}
        </template>

        <div class="max-w-4xl mx-auto p-6 bg-white rounded-lg shadow-sm mt-4 border border-gray-100">
            <form @submit.prevent="submit" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                
                <!-- Basic Info -->
                <div>
                    <label class="block text-sm font-medium text-gray-700">Name *</label>
                    <input type="text" v-model="form.name" class="mt-1 w-full border border-gray-300 rounded p-2 focus:ring-blue-500 focus:border-blue-500" required />
                    <div v-if="form.errors.name" class="text-red-500 text-xs mt-1">{{ form.errors.name }}</div>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700">Email *</label>
                    <input type="email" v-model="form.email" class="mt-1 w-full border border-gray-300 rounded p-2 focus:ring-blue-500 focus:border-blue-500" required />
                    <div v-if="form.errors.email" class="text-red-500 text-xs mt-1">{{ form.errors.email }}</div>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700">Phone</label>
                    <input type="text" v-model="form.phone" class="mt-1 w-full border border-gray-300 rounded p-2 focus:ring-blue-500 focus:border-blue-500" />
                </div>

                <!-- 🟢 Added Employee ID (EMP ID) -->
                <div>
                    <label class="block text-sm font-medium text-gray-700">Employee ID (EMP ID) *</label>
                    <input type="text" v-model="form.emp_id" class="mt-1 w-full border border-gray-300 rounded p-2 focus:ring-amber-500 focus:border-amber-500" required />
                    <div v-if="form.errors.emp_id" class="text-red-500 text-xs mt-1">{{ form.errors.emp_id }}</div>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700">Basic Salary</label>
                    <input type="number" v-model="form.basic_salary" class="mt-1 w-full border border-gray-300 rounded p-2 focus:ring-blue-500 focus:border-blue-500" />
                </div>

                <!-- Dynamic Designation -->
                <div>
                    <label class="block text-sm font-medium text-gray-700">Designation (Position)</label>
                    <select v-model="form.designation" class="mt-1 w-full border border-gray-300 rounded p-2 focus:ring-blue-500 focus:border-blue-500">
                        <option value="" disabled>-- Select Designation --</option>
                        <option v-for="pos in positions" :key="pos.id" :value="pos.title">
                            {{ pos.title }}
                        </option>
                    </select>
                </div>

                <!-- Dynamic Department -->
                <div>
                    <label class="block text-sm font-medium text-gray-700">Department</label>
                    <select v-model="form.department" class="mt-1 w-full border border-gray-300 rounded p-2 focus:ring-blue-500 focus:border-blue-500">
                        <option value="" disabled>-- Select Department --</option>
                        <optgroup v-for="dept in departments" :key="dept.id" :label="dept.name">
                            <option :value="dept.name">{{ dept.name }} (Main)</option>
                            <option v-for="sub in dept.sub_departments" :key="sub.id" :value="sub.name">
                                ↳ {{ sub.name }}
                            </option>
                        </optgroup>
                    </select>
                </div>
                
                <!-- Shift & Status -->
                <div>
                    <div class="flex items-center justify-between">
                        <label class="block text-sm font-medium text-gray-700">Assigned Shift *</label>
                        <Link :href="route('shifts.index')" class="text-xs font-semibold text-indigo-600 hover:underline">
                            Manage Shifts
                        </Link>
                    </div>
                    <select
                        v-if="shifts && shifts.length > 0"
                        v-model="form.shift_id"
                        class="mt-1 w-full border border-gray-300 rounded p-2 focus:ring-blue-500 focus:border-blue-500"
                        required
                    >
                        <option value="" disabled>-- Select Shift --</option>
                        <option v-for="shift in shifts" :key="shift.id" :value="shift.id">
                            {{ shift.name }} ({{ formatTime12h(shift.in_time) }} – {{ formatTime12h(shift.out_time) }}){{ !shift.is_active ? ' [Inactive]' : '' }}
                        </option>
                    </select>
                    <select
                        v-else
                        v-model="form.shift_type"
                        class="mt-1 w-full border border-gray-300 rounded p-2 focus:ring-blue-500 focus:border-blue-500"
                        required
                    >
                        <option value="morning">Morning (9:00 AM – 6:00 PM)</option>
                        <option value="evening">Evening (2:00 PM – 11:00 PM)</option>
                        <option value="night">Night (10:00 PM – 6:00 AM)</option>
                    </select>
                    <div v-if="form.errors.shift_id" class="text-red-500 text-xs mt-1">{{ form.errors.shift_id }}</div>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700">Status *</label>
                    <select v-model="form.is_active" class="mt-1 w-full border border-gray-300 rounded p-2 focus:ring-blue-500 focus:border-blue-500" required>
                        <option :value="1">Active</option>
                        <option :value="0">Inactive</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">Joining Date</label>
                    <input type="date" v-model="form.joining_date" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                    <div v-if="form.errors.joining_date" class="text-red-500 text-sm">{{ form.errors.joining_date }}</div>
                </div>

            
               <!-- Tipsoi Device Information -->
                <div class="col-span-1 md:col-span-2 grid grid-cols-1 md:grid-cols-3 gap-4 mt-4 border-t pt-4 bg-gray-50 p-4 rounded">
                    <h3 class="col-span-1 md:col-span-3 text-md font-bold text-gray-700">Attendance Device & Telegram Details</h3>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Tipsoi Identifier / Biometric Enroll ID</label>
                        <input type="text" v-model="form.tipsoi_identifier" placeholder="e.g. 1 or 101 (Device Enroll ID)" class="mt-1 w-full border border-gray-300 rounded p-2 bg-white text-gray-900 focus:ring-amber-500 focus:border-amber-500" />
                        <div v-if="form.errors.tipsoi_identifier" class="text-red-500 text-xs mt-1">{{ form.errors.tipsoi_identifier }}</div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">RFID Card Number</label>
                        <input type="text" v-model="form.rfid" class="mt-1 w-full border border-gray-300 rounded p-2 bg-white focus:ring-amber-500 focus:border-amber-500" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Telegram Username / ID</label>
                        <input type="text" v-model="form.telegram_id" placeholder="e.g. @username or 123456789" class="mt-1 w-full border border-gray-300 rounded p-2 bg-white focus:ring-amber-500 focus:border-amber-500" />
                        <div v-if="form.errors.telegram_id" class="text-red-500 text-xs mt-1">{{ form.errors.telegram_id }}</div>
                    </div>
                </div>

                <!-- File Uploads -->
                <div class="col-span-1 md:col-span-2 grid grid-cols-1 md:grid-cols-2 gap-4 mt-4 border-t pt-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Update Resume</label>
                        <input type="file" @input="form.resume = $event.target.files[0]" class="mt-1 w-full p-2 border rounded text-sm" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Update NID</label>
                        <input type="file" @input="form.nid = $event.target.files[0]" class="mt-1 w-full p-2 border rounded text-sm" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Update Certificate</label>
                        <input type="file" @input="form.certificate = $event.target.files[0]" class="mt-1 w-full p-2 border rounded text-sm" />
                    </div>
                    <!-- 🟢 Added Update Employee Photo Field -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Update Photo</label>
                        <input type="file" @input="form.photo = $event.target.files[0]" class="mt-1 w-full p-2 border rounded text-sm" accept="image/*" />
                        <div v-if="form.errors.photo" class="text-red-500 text-xs mt-1">{{ form.errors.photo }}</div>
                    </div>

                    <!-- 🟢 Added Deed Paper Field -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Deed Paper (PDF/Image)</label>
                        <input type="file" @change="e => form.deed_paper = e.target.files[0]" class="mt-1 w-full p-2 border rounded-md text-sm">
                        <div v-if="form.errors.deed_paper" class="text-red-500 text-sm">{{ form.errors.deed_paper }}</div>
                        
                        <!-- Edit page er jonno jodi already deed paper thake -->
                        <a v-if="employee?.deed_paper_path" :href="`/storage/${employee.deed_paper_path}`" target="_blank" class="text-blue-500 text-sm mt-1 block">View Current Deed Paper</a>
                    </div>
                </div>

                <!-- Submit Buttons -->
                <div class="col-span-1 md:col-span-2 mt-6 flex justify-end gap-3">
                    <Link :href="route('employees.index')" class="bg-gray-100 text-gray-700 px-6 py-2 rounded hover:bg-gray-200 font-medium">Cancel</Link>
                    <button type="submit" :disabled="form.processing" class="bg-amber-600 text-white px-6 py-2 rounded hover:bg-amber-700 disabled:opacity-50 font-bold">
                        Update Employee
                    </button>
                </div>
            </form>
        </div>
    </AdminLayout>
</template>

<script setup>
import { useForm, Link } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { formatTime12h } from '@/utils/time';

const props = defineProps({
    employee: Object,
    departments: Array,
    positions: Array,
    shifts: {
        type: Array,
        default: () => [],
    },
});

const form = useForm({
    _method: 'put', 
    name: props.employee.name || '',
    email: props.employee.email || '',
    phone: props.employee.phone || '',
    emp_id: props.employee.emp_id || '',          
    designation: props.employee.designation || '',
    department: props.employee.department || '',
    basic_salary: props.employee.basic_salary || '',
    shift_id: props.employee.shift_id || props.shifts?.[0]?.id || '',
    shift_type: props.employee.shift_type || 'morning',
    is_active: props.employee.is_active === 0 ? 0 : 1,
    joining_date: props.employee.joining_date || '',
    deed_paper: null, // 🟢 Added deed paper upload field
    resume: null,
    nid: null,
    certificate: null,
    photo: null,                        
    tipsoi_identifier: props.employee.tipsoi_identifier || '',
    rfid: props.employee.rfid || '',
    telegram_id: props.employee.telegram_id || '',
});

const submit = () => {
    form.post(route('employees.update', props.employee.id), {
        preserveScroll: true,
    });
};
</script>
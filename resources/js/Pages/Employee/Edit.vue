<template>
    <AdminLayout>
        <template #header>
            Edit employee: {{ employee.name }}
        </template>

        <form @submit.prevent="submit" class="max-w-4xl mx-auto space-y-5">
            <!-- Basic info -->
            <div class="card">
                <div class="card-header">
                    <h3 class="section-title">Basic information</h3>
                </div>
                <div class="card-body grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="label">Name *</label>
                        <input type="text" v-model="form.name" class="input" required />
                        <div v-if="form.errors.name" class="field-error">{{ form.errors.name }}</div>
                    </div>

                    <div>
                        <label class="label">Email *</label>
                        <input type="email" v-model="form.email" class="input" required />
                        <div v-if="form.errors.email" class="field-error">{{ form.errors.email }}</div>
                    </div>

                    <div>
                        <label class="label">Phone</label>
                        <input type="text" v-model="form.phone" class="input" />
                    </div>

                    <div>
                        <label class="label">Employee ID *</label>
                        <input type="text" v-model="form.emp_id" class="input" required />
                        <div v-if="form.errors.emp_id" class="field-error">{{ form.errors.emp_id }}</div>
                    </div>
                </div>
            </div>

            <!-- Job -->
            <div class="card">
                <div class="card-header">
                    <h3 class="section-title">Job details</h3>
                </div>
                <div class="card-body grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="label">Designation</label>
                        <select v-model="form.designation" class="select">
                            <option value="" disabled>Select designation</option>
                            <option v-for="pos in positions" :key="pos.id" :value="pos.title">
                                {{ pos.title }}
                            </option>
                        </select>
                    </div>

                    <div>
                        <label class="label">Department</label>
                        <select v-model="form.department" class="select">
                            <option value="" disabled>Select department</option>
                            <optgroup v-for="dept in departments" :key="dept.id" :label="dept.name">
                                <option :value="dept.name">{{ dept.name }} (Main)</option>
                                <option v-for="sub in dept.sub_departments" :key="sub.id" :value="sub.name">
                                    ↳ {{ sub.name }}
                                </option>
                            </optgroup>
                        </select>
                    </div>

                    <div>
                        <label class="label">Basic salary</label>
                        <input type="number" v-model="form.basic_salary" class="input" />
                    </div>

                    <div>
                        <label class="label">Joining date</label>
                        <input type="date" v-model="form.joining_date" class="input">
                        <div v-if="form.errors.joining_date" class="field-error">{{ form.errors.joining_date }}</div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between">
                            <label class="label">Assigned shift *</label>
                            <Link :href="route('shifts.index')" class="mb-1.5 text-xs font-medium text-brand-700 hover:underline">
                                Manage shifts
                            </Link>
                        </div>
                        <select
                            v-if="shifts && shifts.length > 0"
                            v-model="form.shift_id"
                            class="select"
                            required
                        >
                            <option value="" disabled>Select shift</option>
                            <option v-for="shift in shifts" :key="shift.id" :value="shift.id">
                                {{ shift.name }} ({{ formatTime12h(shift.in_time) }} – {{ formatTime12h(shift.out_time) }}){{ !shift.is_active ? ' [Inactive]' : '' }}
                            </option>
                        </select>
                        <select
                            v-else
                            v-model="form.shift_type"
                            class="select"
                            required
                        >
                            <option value="morning">Morning (9:00 AM – 6:00 PM)</option>
                            <option value="evening">Evening (2:00 PM – 11:00 PM)</option>
                            <option value="night">Night (10:00 PM – 6:00 AM)</option>
                        </select>
                        <div v-if="form.errors.shift_id" class="field-error">{{ form.errors.shift_id }}</div>
                    </div>

                    <div>
                        <label class="label">Status *</label>
                        <select v-model="form.is_active" class="select" required>
                            <option :value="1">Active</option>
                            <option :value="0">Inactive</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Attendance device -->
            <div class="card">
                <div class="card-header">
                    <h3 class="section-title">Attendance device</h3>
                </div>
                <div class="card-body grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="label">Tipsoi identifier / biometric enroll ID</label>
                        <input type="text" v-model="form.tipsoi_identifier" placeholder="e.g. 1 or 101 (device enroll ID)" class="input" />
                        <div v-if="form.errors.tipsoi_identifier" class="field-error">{{ form.errors.tipsoi_identifier }}</div>
                    </div>
                    <div>
                        <label class="label">RFID card number</label>
                        <input type="text" v-model="form.rfid" class="input" />
                    </div>
                </div>
            </div>

            <!-- Documents -->
            <div class="card">
                <div class="card-header">
                    <h3 class="section-title">Documents</h3>
                </div>
                <div class="card-body grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="label">Update resume</label>
                        <input type="file" @input="form.resume = $event.target.files[0]" class="block w-full text-sm text-gray-600 file:mr-3 file:h-9 file:rounded-md file:border file:border-gray-300 file:bg-white file:px-3 file:text-sm file:font-medium file:text-gray-700 hover:file:bg-gray-50" />
                    </div>
                    <div>
                        <label class="label">Update NID</label>
                        <input type="file" @input="form.nid = $event.target.files[0]" class="block w-full text-sm text-gray-600 file:mr-3 file:h-9 file:rounded-md file:border file:border-gray-300 file:bg-white file:px-3 file:text-sm file:font-medium file:text-gray-700 hover:file:bg-gray-50" />
                    </div>
                    <div>
                        <label class="label">Update certificate</label>
                        <input type="file" @input="form.certificate = $event.target.files[0]" class="block w-full text-sm text-gray-600 file:mr-3 file:h-9 file:rounded-md file:border file:border-gray-300 file:bg-white file:px-3 file:text-sm file:font-medium file:text-gray-700 hover:file:bg-gray-50" />
                    </div>
                    <div>
                        <label class="label">Update photo</label>
                        <input type="file" @input="form.photo = $event.target.files[0]" class="block w-full text-sm text-gray-600 file:mr-3 file:h-9 file:rounded-md file:border file:border-gray-300 file:bg-white file:px-3 file:text-sm file:font-medium file:text-gray-700 hover:file:bg-gray-50" accept="image/*" />
                        <div v-if="form.errors.photo" class="field-error">{{ form.errors.photo }}</div>
                    </div>
                    <div>
                        <label class="label">Deed paper (PDF/image)</label>
                        <input type="file" @change="e => form.deed_paper = e.target.files[0]" class="block w-full text-sm text-gray-600 file:mr-3 file:h-9 file:rounded-md file:border file:border-gray-300 file:bg-white file:px-3 file:text-sm file:font-medium file:text-gray-700 hover:file:bg-gray-50" />
                        <div v-if="form.errors.deed_paper" class="field-error">{{ form.errors.deed_paper }}</div>
                        <a v-if="employee?.deed_paper_path" :href="route('documents.employee', [employee.id, 'deed_paper'])" target="_blank" class="mt-1 inline-block text-xs font-medium text-brand-700 hover:underline">View current deed paper</a>
                    </div>
                </div>
                <div class="card-footer">
                    <Link :href="route('employees.index')" class="btn btn-secondary">Cancel</Link>
                    <button type="submit" :disabled="form.processing" class="btn btn-primary">
                        Update employee
                    </button>
                </div>
            </div>
        </form>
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
    deed_paper: null,
    resume: null,
    nid: null,
    certificate: null,
    photo: null,                        
    tipsoi_identifier: props.employee.tipsoi_identifier || '',
    rfid: props.employee.rfid || '',
});

const submit = () => {
    form.post(route('employees.update', props.employee.id), {
        preserveScroll: true,
    });
};
</script>
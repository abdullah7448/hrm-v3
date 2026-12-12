<template>
    <AdminLayout>
        <template #header>
            <div class="flex items-center justify-between gap-3 w-full">
                <span>Shift Management</span>
                <button
                    type="button"
                    @click="openCreateModal"
                    class="inline-flex items-center gap-2 px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold rounded-xl shadow-sm transition"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                    </svg>
                    Add New Shift
                </button>
            </div>
        </template>

        <div class="space-y-6">
            <!-- Summary Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm flex items-center justify-between">
                    <div>
                        <p class="text-xs font-bold text-gray-500 uppercase tracking-wider">Total Shifts</p>
                        <h3 class="text-2xl font-black text-slate-900 mt-1">{{ shifts.length }}</h3>
                    </div>
                    <div class="p-3 rounded-xl bg-indigo-50 text-indigo-600">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                </div>
                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm flex items-center justify-between">
                    <div>
                        <p class="text-xs font-bold text-gray-500 uppercase tracking-wider">Active Shifts</p>
                        <h3 class="text-2xl font-black text-emerald-600 mt-1">{{ activeShiftsCount }}</h3>
                    </div>
                    <div class="p-3 rounded-xl bg-emerald-50 text-emerald-600">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                </div>
                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm flex items-center justify-between">
                    <div>
                        <p class="text-xs font-bold text-gray-500 uppercase tracking-wider">Assigned Employees</p>
                        <h3 class="text-2xl font-black text-blue-600 mt-1">{{ totalAssignedEmployees }}</h3>
                    </div>
                    <div class="p-3 rounded-xl bg-blue-50 text-blue-600">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"></path>
                        </svg>
                    </div>
                </div>
            </div>

            <!-- Info Banner -->
            <div class="bg-indigo-50/70 border border-indigo-100 rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-start gap-3">
                    <div class="p-2 rounded-xl bg-indigo-100 text-indigo-700 shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <div class="text-xs sm:text-sm text-indigo-900">
                        <p class="font-bold">How Company Shifts Work</p>
                        <p class="text-indigo-700/90 mt-0.5">
                            Assign a shift to each employee in <strong>Employees → Create / Edit</strong>. Attendance automatically checks <strong>In Time + Grace Period</strong> for Present/Late, and compares <strong>Out Time</strong> for Early Out / Overtime badges.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Shifts Table -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead class="bg-gray-50 border-b border-gray-100 text-gray-500 text-xs uppercase tracking-wider">
                            <tr>
                                <th class="p-4 font-bold">Shift Name</th>
                                <th class="p-4 font-bold">In Time</th>
                                <th class="p-4 font-bold">Out Time</th>
                                <th class="p-4 font-bold">Duration</th>
                                <th class="p-4 font-bold">Grace Period</th>
                                <th class="p-4 font-bold text-center">Employees</th>
                                <th class="p-4 font-bold text-center">Status</th>
                                <th class="p-4 font-bold text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="shift in shifts" :key="shift.id" class="hover:bg-slate-50/70 transition">
                                <td class="p-4">
                                    <div class="flex items-center gap-2">
                                        <span class="font-bold text-gray-900 text-sm">{{ shift.name }}</span>
                                        <span
                                            v-if="isOvernight(shift.in_time, shift.out_time)"
                                            class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-purple-100 text-purple-700"
                                        >
                                            Overnight
                                        </span>
                                    </div>
                                    <p v-if="shift.description" class="text-xs text-gray-500 mt-0.5">{{ shift.description }}</p>
                                </td>
                                <td class="p-4 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 font-mono text-xs font-bold border border-emerald-100">
                                        {{ formatTime12h(shift.in_time) }}
                                    </span>
                                </td>
                                <td class="p-4 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 font-mono text-xs font-bold border border-slate-200">
                                        {{ formatTime12h(shift.out_time) }}
                                    </span>
                                </td>
                                <td class="p-4 whitespace-nowrap">
                                    <span class="text-xs font-bold text-indigo-700 bg-indigo-50 px-2.5 py-1 rounded-lg">
                                        {{ computeDurationLabel(shift.in_time, shift.out_time) }}
                                    </span>
                                </td>
                                <td class="p-4 whitespace-nowrap">
                                    <span class="text-xs font-semibold text-amber-700 bg-amber-50 border border-amber-100 px-2.5 py-1 rounded-lg">
                                        {{ shift.grace_minutes }} min
                                    </span>
                                    <span class="block text-[11px] text-gray-400 mt-0.5">
                                        Late after {{ formatGraceCutoff(shift.in_time, shift.grace_minutes) }}
                                    </span>
                                </td>
                                <td class="p-4 text-center whitespace-nowrap">
                                    <span class="inline-flex items-center justify-center min-w-[2rem] px-2.5 py-1 rounded-full bg-blue-50 text-blue-700 text-xs font-extrabold">
                                        {{ shift.employees_count || 0 }}
                                    </span>
                                </td>
                                <td class="p-4 text-center whitespace-nowrap">
                                    <button
                                        type="button"
                                        @click="toggleShift(shift)"
                                        :class="shift.is_active
                                            ? 'bg-emerald-100 text-emerald-700 hover:bg-emerald-200'
                                            : 'bg-gray-100 text-gray-500 hover:bg-gray-200'"
                                        class="px-3 py-1 rounded-full text-xs font-bold transition"
                                    >
                                        {{ shift.is_active ? 'Active' : 'Inactive' }}
                                    </button>
                                </td>
                                <td class="p-4 text-right whitespace-nowrap space-x-2">
                                    <button
                                        type="button"
                                        @click="openEditModal(shift)"
                                        class="px-3 py-1.5 bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200 text-xs font-bold rounded-lg transition"
                                    >
                                        Edit
                                    </button>
                                    <button
                                        type="button"
                                        @click="deleteShift(shift)"
                                        class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-bold rounded-lg transition"
                                    >
                                        Delete
                                    </button>
                                </td>
                            </tr>
                            <tr v-if="shifts.length === 0">
                                <td colspan="8" class="p-10 text-center text-gray-500 text-sm">
                                    No shifts created for this company yet. Click <strong>Add New Shift</strong> to get started.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Create / Edit Shift Modal -->
        <div
            v-if="showModal"
            class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4"
            @click.self="closeModal"
        >
            <div class="bg-white rounded-2xl shadow-2xl border border-gray-100 w-full max-w-lg overflow-hidden">
                <div class="px-6 py-4 bg-slate-900 text-white flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-extrabold">
                            {{ editingShift ? 'Edit Shift' : 'Create New Shift' }}
                        </h3>
                        <p class="text-xs text-slate-300 mt-0.5">Configure shift name, In/Out schedule, and late grace minutes.</p>
                    </div>
                    <button type="button" @click="closeModal" class="text-slate-400 hover:text-white p-1">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>

                <form @submit.prevent="submitShift" class="p-6 space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">Shift Name *</label>
                        <input
                            v-model="form.name"
                            type="text"
                            required
                            placeholder="e.g. Morning Shift, Evening Shift, Night Shift"
                            class="w-full border-gray-300 rounded-xl text-sm focus:ring-indigo-500 focus:border-indigo-500 shadow-sm"
                        />
                        <p v-if="form.errors.name" class="text-xs text-rose-600 mt-1">{{ form.errors.name }}</p>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">In Time *</label>
                            <input
                                v-model="form.in_time"
                                type="time"
                                required
                                class="w-full border-gray-300 rounded-xl text-sm font-mono focus:ring-indigo-500 focus:border-indigo-500 shadow-sm"
                            />
                            <p class="text-[11px] text-emerald-700 font-semibold mt-1">
                                {{ form.in_time ? formatTime12h(form.in_time) : '--' }}
                            </p>
                            <p v-if="form.errors.in_time" class="text-xs text-rose-600 mt-1">{{ form.errors.in_time }}</p>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">Out Time *</label>
                            <input
                                v-model="form.out_time"
                                type="time"
                                required
                                class="w-full border-gray-300 rounded-xl text-sm font-mono focus:ring-indigo-500 focus:border-indigo-500 shadow-sm"
                            />
                            <p class="text-[11px] text-slate-600 font-semibold mt-1">
                                {{ form.out_time ? formatTime12h(form.out_time) : '--' }}
                                <span v-if="form.in_time && form.out_time && isOvernight(form.in_time, form.out_time)" class="text-purple-600 ml-1">(Next Day)</span>
                            </p>
                            <p v-if="form.errors.out_time" class="text-xs text-rose-600 mt-1">{{ form.errors.out_time }}</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">Grace Period (Minutes) *</label>
                            <input
                                v-model.number="form.grace_minutes"
                                type="number"
                                min="0"
                                max="180"
                                required
                                class="w-full border-gray-300 rounded-xl text-sm font-mono focus:ring-indigo-500 focus:border-indigo-500 shadow-sm"
                            />
                            <p class="text-[11px] text-amber-700 mt-1">
                                Late after {{ formatGraceCutoff(form.in_time, form.grace_minutes) }}
                            </p>
                            <p v-if="form.errors.grace_minutes" class="text-xs text-rose-600 mt-1">{{ form.errors.grace_minutes }}</p>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">Status</label>
                            <select
                                v-model="form.is_active"
                                class="w-full border-gray-300 rounded-xl text-sm focus:ring-indigo-500 focus:border-indigo-500 shadow-sm"
                            >
                                <option :value="true">Active</option>
                                <option :value="false">Inactive</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">Description (Optional)</label>
                        <input
                            v-model="form.description"
                            type="text"
                            placeholder="Short note about this shift"
                            class="w-full border-gray-300 rounded-xl text-sm focus:ring-indigo-500 focus:border-indigo-500 shadow-sm"
                        />
                    </div>

                    <div class="pt-3 border-t border-gray-100 flex justify-end gap-2.5">
                        <button
                            type="button"
                            @click="closeModal"
                            class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-bold rounded-xl transition"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 text-white text-sm font-bold rounded-xl shadow-sm transition"
                        >
                            {{ editingShift ? 'Update Shift' : 'Create Shift' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AdminLayout>
</template>

<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { formatTime12h } from '@/utils/time';
import { swalConfirm } from '@/utils/swal';

const props = defineProps({
    shifts: {
        type: Array,
        default: () => [],
    },
});

const showModal = ref(false);
const editingShift = ref(null);

const form = useForm({
    name: '',
    in_time: '09:00',
    out_time: '18:00',
    grace_minutes: 10,
    description: '',
    is_active: true,
});

const activeShiftsCount = computed(() => props.shifts.filter((s) => s.is_active).length);
const totalAssignedEmployees = computed(() => props.shifts.reduce((sum, s) => sum + Number(s.employees_count || 0), 0));

const toHHMM = (timeStr) => {
    if (!timeStr) return '09:00';
    return String(timeStr).slice(0, 5);
};

const toMinutes = (timeStr) => {
    if (!timeStr) return 0;
    const parts = String(timeStr).split(':');
    return (parseInt(parts[0], 10) || 0) * 60 + (parseInt(parts[1], 10) || 0);
};

const isOvernight = (inTime, outTime) => {
    return toMinutes(outTime) <= toMinutes(inTime);
};

const computeDurationLabel = (inTime, outTime) => {
    let diff = toMinutes(outTime) - toMinutes(inTime);
    if (diff <= 0) diff += 24 * 60;
    const hrs = Math.floor(diff / 60);
    const mins = diff % 60;
    return mins > 0 ? `${hrs}h ${mins}m` : `${hrs}h`;
};

const formatGraceCutoff = (inTime, graceMins) => {
    if (!inTime) return '--';
    const total = (toMinutes(inTime) + (parseInt(graceMins, 10) || 0)) % (24 * 60);
    const h = String(Math.floor(total / 60)).padStart(2, '0');
    const m = String(total % 60).padStart(2, '0');
    return formatTime12h(`${h}:${m}:00`);
};

const openCreateModal = () => {
    editingShift.value = null;
    form.reset();
    form.clearErrors();
    form.in_time = '09:00';
    form.out_time = '18:00';
    form.grace_minutes = 10;
    form.is_active = true;
    showModal.value = true;
};

const openEditModal = (shift) => {
    editingShift.value = shift;
    form.clearErrors();
    form.name = shift.name || '';
    form.in_time = toHHMM(shift.in_time);
    form.out_time = toHHMM(shift.out_time);
    form.grace_minutes = Number(shift.grace_minutes ?? 10);
    form.description = shift.description || '';
    form.is_active = Boolean(shift.is_active);
    showModal.value = true;
};

const closeModal = () => {
    showModal.value = false;
    editingShift.value = null;
};

const submitShift = () => {
    if (editingShift.value) {
        form.put(route('shifts.update', editingShift.value.id), {
            preserveScroll: true,
            onSuccess: () => closeModal(),
        });
    } else {
        form.post(route('shifts.store'), {
            preserveScroll: true,
            onSuccess: () => closeModal(),
        });
    }
};

const toggleShift = (shift) => {
    router.patch(route('shifts.toggle', shift.id), {}, { preserveScroll: true });
};

const deleteShift = async (shift) => {
    const confirmed = await swalConfirm({
        title: `Delete "${shift.name}"?`,
        text: shift.employees_count > 0
            ? `${shift.employees_count} employee(s) currently use this shift. They will fall back to their default shift timing until reassigned.`
            : 'This shift will be permanently removed.',
        confirmButtonText: 'Yes, Delete',
        confirmButtonColor: '#dc2626',
    });
    if (confirmed) {
        router.delete(route('shifts.destroy', shift.id), { preserveScroll: true });
    }
};
</script>

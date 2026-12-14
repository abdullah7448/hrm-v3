<template>
    <AdminLayout>
        <template #header>Shifts</template>

        <div class="space-y-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <p class="page-subtitle max-w-2xl">
                    Assign a shift to each employee in Employees → Create / Edit. Attendance uses in time + grace period for Present/Late,
                    and out time for Early out / Overtime.
                </p>
                <button type="button" @click="openCreateModal" class="btn btn-primary">
                    Add shift
                </button>
            </div>

            <!-- Summary -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                <div class="stat">
                    <div class="stat-label">Total shifts</div>
                    <div class="stat-value">{{ shifts.length }}</div>
                </div>
                <div class="stat">
                    <div class="stat-label">Active shifts</div>
                    <div class="stat-value">{{ activeShiftsCount }}</div>
                </div>
                <div class="stat">
                    <div class="stat-label">Assigned employees</div>
                    <div class="stat-value">{{ totalAssignedEmployees }}</div>
                </div>
            </div>

            <!-- Shifts table -->
            <div class="card">
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Shift</th>
                                <th>In time</th>
                                <th>Out time</th>
                                <th>Duration</th>
                                <th>Grace period</th>
                                <th>Employees</th>
                                <th>Status</th>
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="shift in shifts" :key="shift.id">
                                <td>
                                    <div class="flex items-center gap-2">
                                        <span class="cell-primary">{{ shift.name }}</span>
                                        <span v-if="isOvernight(shift.in_time, shift.out_time)" class="badge badge-sky">Overnight</span>
                                    </div>
                                    <p v-if="shift.description" class="cell-secondary mt-0.5">{{ shift.description }}</p>
                                </td>
                                <td class="whitespace-nowrap tabular-nums">{{ formatTime12h(shift.in_time) }}</td>
                                <td class="whitespace-nowrap tabular-nums">{{ formatTime12h(shift.out_time) }}</td>
                                <td class="whitespace-nowrap tabular-nums">{{ computeDurationLabel(shift.in_time, shift.out_time) }}</td>
                                <td class="whitespace-nowrap">
                                    <div class="tabular-nums">{{ shift.grace_minutes }} min</div>
                                    <div class="cell-secondary">Late after {{ formatGraceCutoff(shift.in_time, shift.grace_minutes) }}</div>
                                </td>
                                <td class="whitespace-nowrap tabular-nums">{{ shift.employees_count || 0 }}</td>
                                <td class="whitespace-nowrap">
                                    <button
                                        type="button"
                                        @click="toggleShift(shift)"
                                        :class="shift.is_active ? 'badge-green' : 'badge-gray'"
                                        class="badge hover:opacity-80"
                                        title="Click to toggle"
                                    >
                                        {{ shift.is_active ? 'Active' : 'Inactive' }}
                                    </button>
                                </td>
                                <td class="text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1">
                                        <button type="button" @click="openEditModal(shift)" class="btn btn-ghost btn-sm">Edit</button>
                                        <button type="button" @click="deleteShift(shift)" class="btn btn-danger-ghost btn-sm">Delete</button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="shifts.length === 0">
                                <td colspan="8" class="empty">
                                    No shifts yet. Click Add shift to create one.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Create / edit shift modal -->
        <div
            v-if="showModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/40 p-4"
            @click.self="closeModal"
        >
            <div class="w-full max-w-lg overflow-hidden rounded-lg bg-white shadow-xl">
                <div class="flex items-start justify-between gap-4 px-5 pt-5">
                    <div>
                        <h3 class="text-base font-semibold text-gray-900">
                            {{ editingShift ? 'Edit shift' : 'New shift' }}
                        </h3>
                        <p class="mt-0.5 text-sm text-gray-500">Name, in/out schedule and late grace minutes.</p>
                    </div>
                    <button type="button" @click="closeModal" class="btn btn-ghost btn-icon -mr-2 -mt-1 text-gray-400" aria-label="Close">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>

                <form @submit.prevent="submitShift">
                    <div class="space-y-4 px-5 py-4">
                        <div>
                            <label class="label">Shift name <span class="text-red-500">*</span></label>
                            <input
                                v-model="form.name"
                                type="text"
                                required
                                placeholder="e.g. Morning, Evening, Night"
                                class="input"
                            />
                            <p v-if="form.errors.name" class="field-error">{{ form.errors.name }}</p>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="label">In time <span class="text-red-500">*</span></label>
                                <input
                                    v-model="form.in_time"
                                    type="time"
                                    required
                                    class="input tabular-nums"
                                />
                                <p class="hint tabular-nums">
                                    {{ form.in_time ? formatTime12h(form.in_time) : '--' }}
                                </p>
                                <p v-if="form.errors.in_time" class="field-error">{{ form.errors.in_time }}</p>
                            </div>

                            <div>
                                <label class="label">Out time <span class="text-red-500">*</span></label>
                                <input
                                    v-model="form.out_time"
                                    type="time"
                                    required
                                    class="input tabular-nums"
                                />
                                <p class="hint tabular-nums">
                                    {{ form.out_time ? formatTime12h(form.out_time) : '--' }}
                                    <span v-if="form.in_time && form.out_time && isOvernight(form.in_time, form.out_time)" class="ml-1 text-sky-700">(next day)</span>
                                </p>
                                <p v-if="form.errors.out_time" class="field-error">{{ form.errors.out_time }}</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="label">Grace period (minutes) <span class="text-red-500">*</span></label>
                                <input
                                    v-model.number="form.grace_minutes"
                                    type="number"
                                    min="0"
                                    max="180"
                                    required
                                    class="input tabular-nums"
                                />
                                <p class="hint">
                                    Late after {{ formatGraceCutoff(form.in_time, form.grace_minutes) }}
                                </p>
                                <p v-if="form.errors.grace_minutes" class="field-error">{{ form.errors.grace_minutes }}</p>
                            </div>

                            <div>
                                <label class="label">Status</label>
                                <select v-model="form.is_active" class="select">
                                    <option :value="true">Active</option>
                                    <option :value="false">Inactive</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="label">Description <span class="font-normal text-gray-400">(optional)</span></label>
                            <input
                                v-model="form.description"
                                type="text"
                                placeholder="Short note about this shift"
                                class="input"
                            />
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 border-t border-gray-200 px-5 py-3">
                        <button type="button" @click="closeModal" class="btn btn-secondary">
                            Cancel
                        </button>
                        <button type="submit" :disabled="form.processing" class="btn btn-primary">
                            {{ editingShift ? 'Update shift' : 'Create shift' }}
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
        danger: true,
    });
    if (confirmed) {
        router.delete(route('shifts.destroy', shift.id), { preserveScroll: true });
    }
};
</script>

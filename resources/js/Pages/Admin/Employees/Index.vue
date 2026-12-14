<template>
    <AdminLayout>
        <template #header>
            {{ pageHeader }}
        </template>

        <div class="card">
            <!-- Header & search -->
            <div class="card-header flex-col items-stretch sm:flex-row sm:items-center">
                <div class="flex items-center gap-2 min-w-0">
                    <h3 class="section-title">{{ listTitle }}</h3>
                    <span class="badge badge-gray tabular-nums">{{ employees.length }}</span>
                    <span
                        v-if="status === 'active'"
                        class="hidden sm:inline-flex items-center gap-1.5 text-xs text-gray-500"
                        title="Today's attendance updates automatically every 5 seconds"
                    >
                        <span class="dot text-emerald-500"></span>
                        Live attendance
                    </span>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center gap-2 w-full sm:w-auto">
                    <div class="relative w-full sm:w-72">
                        <svg class="h-4 w-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                        <input
                            v-model="searchQuery"
                            @input="performSearch"
                            type="text"
                            placeholder="Search name, email or phone"
                            class="input pl-9"
                        >
                    </div>

                    <Link :href="route('employees.create')" class="btn btn-primary">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"></path></svg>
                        Add employee
                    </Link>
                </div>
            </div>

            <!-- Employee table -->
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th>Contact</th>
                            <th v-if="status === 'active'">Today</th>
                            <th>Status</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="employee in employees" :key="employee.id">
                            <!-- Person -->
                            <td>
                                <div class="flex items-center gap-3">
                                    <span class="avatar">
                                        <img
                                            v-if="employee.photo"
                                            :src="`/storage/${employee.photo}`"
                                            :alt="employee.name"
                                            class="h-full w-full object-cover"
                                        />
                                        <span v-else>{{ employee.name.charAt(0) }}</span>
                                    </span>
                                    <div class="min-w-0">
                                        <Link :href="route('employees.show', employee.id)" class="cell-primary hover:text-brand-700 block truncate">{{ employee.name }}</Link>
                                        <div class="cell-secondary truncate">{{ employee.email }}</div>
                                    </div>
                                </div>
                            </td>

                            <!-- Contact -->
                            <td class="whitespace-nowrap">
                                <div class="text-gray-700">{{ employee.phone || 'N/A' }}</div>
                                <div class="cell-secondary">Joined {{ formatDate(employee.joining_date) }}</div>
                            </td>

                            <!-- Today's attendance (active list only) -->
                            <td v-if="status === 'active'" class="whitespace-nowrap">
                                <div v-if="employee.today_attendance" class="space-y-1">
                                    <div class="flex items-center gap-2">
                                        <span v-if="employee.today_attendance.status === 'present'" class="badge badge-green">Present</span>
                                        <span v-else-if="employee.today_attendance.status === 'late'" class="badge badge-yellow">Late</span>
                                        <span v-else-if="employee.today_attendance.status === 'leave'" class="badge badge-sky">On leave</span>
                                        <span v-else class="badge badge-red">Absent</span>

                                        <span v-if="employee.today_attendance.check_in" class="text-xs text-gray-500 tabular-nums">
                                            In <span class="text-gray-800">{{ formatTime12h(employee.today_attendance.check_in) }}</span>
                                            <template v-if="employee.today_attendance.check_out">
                                                · Out <span class="text-gray-800">{{ formatTime12h(employee.today_attendance.check_out) }}</span>
                                            </template>
                                        </span>
                                    </div>
                                    <div v-if="employee.shift_schedule" class="cell-secondary tabular-nums">
                                        {{ employee.shift_schedule.name }} ({{ formatTime12h(employee.shift_schedule.in_time) }}–{{ formatTime12h(employee.shift_schedule.out_time) }})
                                    </div>
                                    <div v-if="employee.today_attendance.out_status === 'early_out' && employee.today_attendance.early_out_minutes > 0" class="text-xs text-red-600">
                                        Early out (-{{ formatMinutesShort(employee.today_attendance.early_out_minutes) }})
                                    </div>
                                    <div v-else-if="employee.today_attendance.out_status === 'overtime' && employee.today_attendance.overtime_minutes > 0" class="text-xs text-brand-700">
                                        Overtime (+{{ formatMinutesShort(employee.today_attendance.overtime_minutes) }})
                                    </div>
                                </div>
                                <span v-else class="text-gray-400">—</span>
                            </td>

                            <!-- Status -->
                            <td class="whitespace-nowrap">
                                <span v-if="employee.employment_status === 'fired'" class="badge badge-red">Fired · Frozen</span>
                                <span v-else-if="employee.employment_status === 'resigned'" class="badge badge-yellow">Resigned · Frozen</span>
                                <span v-else-if="!employee.is_active" class="badge badge-gray">Frozen</span>
                                <span v-else class="badge badge-green">Active</span>
                            </td>

                            <!-- Actions -->
                            <td class="text-right whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-0.5">
                                    <button type="button" @click="sendMail(employee)" class="btn btn-ghost btn-sm">Mail</button>
                                    <Link :href="route('employees.edit', employee.id)" class="btn btn-ghost btn-sm">Edit</Link>
                                    <Link :href="route('employees.show', employee.id)" class="btn btn-ghost btn-sm">View</Link>

                                    <!-- Fire / resign / delete menu (hidden for company admins) -->
                                    <button
                                        v-if="!employee.is_admin"
                                        type="button"
                                        @click.stop="toggleDropdown(employee, $event)"
                                        class="btn btn-ghost btn-sm btn-icon"
                                        title="More actions"
                                        aria-label="More actions"
                                    >
                                        <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20"><path d="M10 6a1.5 1.5 0 110-3 1.5 1.5 0 010 3zm0 5.5a1.5 1.5 0 110-3 1.5 1.5 0 010 3zm0 5.5a1.5 1.5 0 110-3 1.5 1.5 0 010 3z"/></svg>
                                    </button>
                                    <span v-else class="inline-block w-8"></span>
                                </div>
                            </td>
                        </tr>

                        <!-- Empty state -->
                        <tr v-if="employees.length === 0">
                            <td :colspan="status === 'active' ? 5 : 4" class="empty">
                                {{ emptyMessage }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Floating action menu -->
        <div
            v-if="activeDropdownEmployee"
            :style="{ top: dropdownPos.top + 'px', left: dropdownPos.left + 'px' }"
            @click.stop
            class="fixed z-50 w-44 rounded-md bg-white shadow-lg border border-gray-200 py-1 text-left"
        >
            <button
                v-if="status !== 'fired'"
                type="button"
                @click="updateEmployeeStatus(activeDropdownEmployee, 'fired')"
                class="w-full px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-50 text-left"
            >
                Fire
            </button>
            <button
                v-if="status !== 'resigned'"
                type="button"
                @click="updateEmployeeStatus(activeDropdownEmployee, 'resigned')"
                class="w-full px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-50 text-left"
            >
                Mark as resigned
            </button>
            <button
                v-if="status !== 'active'"
                type="button"
                @click="updateEmployeeStatus(activeDropdownEmployee, 'active')"
                class="w-full px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-50 text-left"
            >
                Restore to active
            </button>
            <div class="my-1 border-t border-gray-100"></div>
            <button
                type="button"
                @click="confirmTerminate(activeDropdownEmployee)"
                class="w-full px-3 py-1.5 text-sm text-red-600 hover:bg-red-50 text-left"
            >
                Delete
            </button>
        </div>
    </AdminLayout>
</template>

<script setup>
import { ref, computed, onMounted, onBeforeUnmount } from 'vue';
import { router, Link } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import debounce from 'lodash/debounce';
import { swalConfirm } from '@/utils/swal';
import { formatTime12h, formatMinutesShort } from '@/utils/time';

const props = defineProps({
    employees: Array,
    filters: Object,
    status: {
        type: String,
        default: 'active',
    },
});

const pageHeader = computed(() => {
    if (props.status === 'fired') return 'Fired Employees';
    if (props.status === 'resigned') return 'Resigned Employees';
    return 'Employee Management';
});

const listTitle = computed(() => {
    if (props.status === 'fired') return 'Fired Employees';
    if (props.status === 'resigned') return 'Resigned Employees';
    return 'Active Employees';
});

const emptyMessage = computed(() => {
    if (props.status === 'fired') return 'No fired employees found.';
    if (props.status === 'resigned') return 'No resigned employees found.';
    return 'No active employees found.';
});

const currentRouteName = computed(() => {
    if (props.status === 'fired') return 'employees.fired';
    if (props.status === 'resigned') return 'employees.resigned';
    return 'employees.index';
});

// Search Logic (Debounced for performance)
const searchQuery = ref(props.filters?.search || '');

const performSearch = debounce(() => {
    router.get(route(currentRouteName.value), { search: searchQuery.value }, {
        preserveState: true,
        preserveScroll: true,
        replace: true
    });
}, 300);

// Action Dropdown State
const activeDropdownEmployee = ref(null);
const dropdownPos = ref({ top: 0, left: 0 });

const toggleDropdown = (employee, event) => {
    if (activeDropdownEmployee.value && activeDropdownEmployee.value.id === employee.id) {
        activeDropdownEmployee.value = null;
        return;
    }
    const rect = event.currentTarget.getBoundingClientRect();
    const menuWidth = 176;
    dropdownPos.value = {
        top: rect.bottom + 6,
        left: Math.max(8, rect.right - menuWidth),
    };
    activeDropdownEmployee.value = employee;
};

const closeDropdown = () => {
    activeDropdownEmployee.value = null;
};

let liveAttendanceTimer = null;

onMounted(() => {
    window.addEventListener('click', closeDropdown);
    window.addEventListener('scroll', closeDropdown, true);

    if (props.status === 'active') {
        liveAttendanceTimer = setInterval(() => {
            if (document.hidden || activeDropdownEmployee.value) return;
            router.reload({
                only: ['employees'],
                preserveScroll: true,
                preserveState: true,
            });
        }, 5000);
    }
});

onBeforeUnmount(() => {
    window.removeEventListener('click', closeDropdown);
    window.removeEventListener('scroll', closeDropdown, true);
    if (liveAttendanceTimer) clearInterval(liveAttendanceTimer);
});

// Send Mail Logic
const sendMail = async (employee) => {
    const confirmed = await swalConfirm({
        title: 'Send Email?',
        text: `Send email to ${employee.name} (${employee.email})?`,
        confirmButtonText: 'Yes, Send Mail',
        icon: 'question',
    });
    if (confirmed) {
        router.post(route('employees.send-mail', employee.id), {}, {
            preserveScroll: true,
        });
    }
};

// Fire / Resign / Restore Status Logic
const updateEmployeeStatus = async (employee, newStatus) => {
    closeDropdown();
    const configs = {
        fired: {
            title: 'Fire Employee?',
            text: `Move ${employee.name} to Fired Employees and freeze their account?`,
            confirmButtonText: 'Yes, Fire & Freeze',
            icon: 'warning',
        },
        resigned: {
            title: 'Mark as Resigned?',
            text: `Move ${employee.name} to Resigned Employees and freeze their account?`,
            confirmButtonText: 'Yes, Resign & Freeze',
            icon: 'warning',
        },
        active: {
            title: 'Restore Employee?',
            text: `Restore ${employee.name} back to Active Employees and unfreeze their account?`,
            confirmButtonText: 'Yes, Restore',
            icon: 'question',
        },
    };
    const confirmed = await swalConfirm(configs[newStatus]);
    if (confirmed) {
        router.post(route('employees.update-status', employee.id), { status: newStatus }, {
            preserveScroll: true,
        });
    }
};

// Permanent Delete Logic
const confirmTerminate = async (employee) => {
    closeDropdown();
    const confirmed = await swalConfirm({
        title: 'Delete Permanently?',
        text: `Are you absolutely sure you want to permanently DELETE ${employee.name}? This will delete their record, files, and remove them from Tipsoi.`,
        confirmButtonText: 'Yes, Delete',
        icon: 'error',
        danger: true,
    });
    if (confirmed) {
        router.delete(route('employees.terminate', employee.id), {
            preserveScroll: true
        });
    }
};

// Date Formatter
const formatDate = (dateString) => {
    const options = { year: 'numeric', month: 'short', day: 'numeric' };
    return new Date(dateString).toLocaleDateString('en-US', options);
};
</script>
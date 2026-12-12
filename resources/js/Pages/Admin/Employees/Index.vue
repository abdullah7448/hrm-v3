<template>
    <AdminLayout>
        <template #header>
            {{ pageHeader }}
        </template>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mt-4">

            <!-- Connected Web Apps Auto-Sync Bar -->
            <div v-if="connectedWebApps && connectedWebApps.length" class="px-5 py-3 bg-indigo-50/70 border-b border-indigo-100 flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap items-center gap-2 text-xs text-indigo-900">
                    <span class="font-bold flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        Auto-Syncing Employees to:
                    </span>
                    <span
                        v-for="app in connectedWebApps"
                        :key="app.id"
                        class="px-2.5 py-0.5 bg-white text-indigo-700 border border-indigo-200 rounded-full font-semibold"
                    >
                        {{ app.name }}
                    </span>
                </div>
                <button
                    v-if="hasPushableWebApps"
                    type="button"
                    @click="syncAllEmployeesToWebApps"
                    class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-lg shadow-sm transition-colors"
                >
                    Sync Employees Now
                </button>
            </div>

            <!-- Header & Search -->
            <div class="p-5 border-b border-gray-100 flex flex-col sm:flex-row justify-between items-center bg-gray-50 gap-4">
                <h3 class="text-lg font-bold text-gray-800 flex items-center gap-2">
                    <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                    <span>{{ listTitle }} ({{ employees.length }})</span>
                    <span
                        v-if="status === 'active'"
                        class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200"
                        title="Today's attendance updates automatically every 5 seconds"
                    >
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping"></span>
                        Live Attendance
                    </span>
                </h3>
                
                <div class="flex flex-col sm:flex-row items-center gap-3 w-full sm:w-auto">
                    <!-- Live Search Bar -->
                    <div class="relative w-full sm:w-72">
                        <input 
                            v-model="searchQuery" 
                            @input="performSearch"
                            type="text" 
                            placeholder="Search by name, email or phone..." 
                            class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg text-sm focus:ring-blue-500 focus:border-blue-500 shadow-sm"
                        >
                        <svg class="w-4 h-4 text-gray-400 absolute left-3 top-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    </div>

                    <!-- Add New Employee Button -->
                    <Link :href="route('employees.create')" class="w-full sm:w-auto whitespace-nowrap px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold rounded-lg shadow-sm transition-colors flex items-center justify-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                        Add Employee
                    </Link>
                </div>
            </div>

            <!-- Employee Table -->
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-white border-b border-gray-100 text-gray-500 text-xs uppercase tracking-wider">
                            <th class="p-4 font-semibold">Employee Details</th>
                            <th class="p-4 font-semibold">Contact Info</th>
                            <th v-if="status === 'active'" class="p-4 font-semibold">Today's Attendance</th>
                            <th class="p-4 font-semibold text-center">Status</th>
                            <th class="p-4 font-semibold text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-for="employee in employees" :key="employee.id" class="hover:bg-slate-50 transition">
                            
                            <!-- Profile Info -->
                            <td class="p-4">
                                <div class="flex items-center gap-3">
                                    <!-- 🟢 Avatar (Photo thakle photo dekhabe, na thakle namer prothom okkhor) -->
                                    <div class="w-10 h-10 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center font-bold text-lg border border-blue-200 overflow-hidden shrink-0">
                                        <img 
                                            v-if="employee.photo" 
                                            :src="`/storage/${employee.photo}`" 
                                            :alt="employee.name" 
                                            class="w-full h-full object-cover"
                                        />
                                        <span v-else>{{ employee.name.charAt(0) }}</span>
                                    </div>
                                    <div>
                                        <div class="font-bold text-gray-900 text-sm">{{ employee.name }}</div>
                                        <div class="text-xs text-gray-500 mt-0.5">Joined: {{ formatDate(employee.joining_date) }}</div>
                                    </div>
                                </div>
                            </td>

                            <!-- Contact -->
                            <td class="p-4">
                                <div class="text-sm font-medium text-gray-800">{{ employee.email }}</div>
                                <div class="text-xs text-gray-500 mt-1">{{ employee.phone || 'N/A' }}</div>
                            </td>

                            <!-- Today's Live Attendance (Active List Only) -->
                            <td v-if="status === 'active'" class="p-4 whitespace-nowrap">
                                <div v-if="employee.today_attendance" class="space-y-1">
                                    <span
                                        v-if="employee.today_attendance.status === 'present'"
                                        class="inline-flex items-center gap-1.5 px-2.5 py-0.5 bg-emerald-100 text-emerald-700 text-xs font-bold rounded-full"
                                    >
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        Present
                                    </span>
                                    <span
                                        v-else-if="employee.today_attendance.status === 'late'"
                                        class="inline-flex items-center gap-1.5 px-2.5 py-0.5 bg-amber-100 text-amber-700 text-xs font-bold rounded-full"
                                    >
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                        Late
                                    </span>
                                    <span
                                        v-else-if="employee.today_attendance.status === 'leave'"
                                        class="inline-flex items-center gap-1.5 px-2.5 py-0.5 bg-sky-100 text-sky-700 text-xs font-bold rounded-full"
                                    >
                                        On Leave
                                    </span>
                                    <span
                                        v-else
                                        class="inline-flex items-center gap-1.5 px-2.5 py-0.5 bg-rose-50 text-rose-600 text-xs font-bold rounded-full"
                                    >
                                        Absent
                                    </span>
                                    <div v-if="employee.today_attendance.check_in" class="text-[11px] font-mono text-gray-500">
                                        In: <span class="text-gray-800 font-semibold">{{ formatTime12h(employee.today_attendance.check_in) }}</span>
                                        <span v-if="employee.today_attendance.check_out">
                                            · Out: <span class="text-gray-800 font-semibold">{{ formatTime12h(employee.today_attendance.check_out) }}</span>
                                        </span>
                                    </div>
                                    <div v-if="employee.shift_schedule" class="text-[10px] text-indigo-600 font-semibold">
                                        {{ employee.shift_schedule.name }} ({{ formatTime12h(employee.shift_schedule.in_time) }}–{{ formatTime12h(employee.shift_schedule.out_time) }})
                                    </div>
                                    <div v-if="employee.today_attendance.out_status === 'early_out' && employee.today_attendance.early_out_minutes > 0" class="text-[10px] font-bold text-rose-600">
                                        Early Out (-{{ formatMinutesShort(employee.today_attendance.early_out_minutes) }})
                                    </div>
                                    <div v-else-if="employee.today_attendance.out_status === 'overtime' && employee.today_attendance.overtime_minutes > 0" class="text-[10px] font-bold text-indigo-600">
                                        Overtime (+{{ formatMinutesShort(employee.today_attendance.overtime_minutes) }})
                                    </div>
                                </div>
                                <span v-else class="text-xs text-gray-400">--</span>
                            </td>

                            <!-- Status -->
                            <td class="p-4 text-center">
                                <span
                                    v-if="employee.employment_status === 'fired'"
                                    class="px-3 py-1 bg-red-100 text-red-700 text-xs font-bold rounded-full"
                                >
                                    Fired · Frozen
                                </span>
                                <span
                                    v-else-if="employee.employment_status === 'resigned'"
                                    class="px-3 py-1 bg-amber-100 text-amber-700 text-xs font-bold rounded-full"
                                >
                                    Resigned · Frozen
                                </span>
                                <span
                                    v-else-if="!employee.is_active"
                                    class="px-3 py-1 bg-gray-100 text-gray-700 text-xs font-bold rounded-full"
                                >
                                    Frozen
                                </span>
                                <span
                                    v-else
                                    class="px-3 py-1 bg-green-100 text-green-700 text-xs font-bold rounded-full"
                                >
                                    Active
                                </span>
                            </td>

                            <!-- Actions (Edit, View & Terminate) -->
                            <td class="p-4 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    
                                    <!-- Mail Button -->
                                    <button
                                        @click="sendMail(employee)"
                                        class="px-3 py-2 bg-emerald-50 text-emerald-600 hover:bg-emerald-600 hover:text-white border border-emerald-200 hover:border-emerald-600 text-sm font-bold rounded shadow-sm transition-colors flex items-center gap-1"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                                        Mail
                                    </button>

                                    <!-- Edit Button -->
                                    <Link :href="route('employees.edit', employee.id)" class="px-3 py-2 bg-amber-50 text-amber-600 hover:bg-amber-500 hover:text-white border border-amber-200 hover:border-amber-500 text-sm font-bold rounded shadow-sm transition-colors flex items-center gap-1">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                        Edit
                                    </Link>

                                    <!-- View Profile Button -->
                                    <Link :href="route('employees.show', employee.id)" class="px-3 py-2 bg-blue-50 text-blue-600 hover:bg-blue-600 hover:text-white border border-blue-200 hover:border-blue-600 text-sm font-bold rounded shadow-sm transition-colors flex items-center gap-1">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                        Profile
                                    </Link>
                                    
                                    <!-- Fire / Resign / Delete Dropdown (Hidden for Company Admins) -->
                                    <div v-if="!employee.is_admin" class="relative inline-block text-left">
                                        <button
                                            type="button"
                                            @click.stop="toggleDropdown(employee, $event)"
                                            class="px-3 py-2 bg-red-50 text-red-600 hover:bg-red-600 hover:text-white border border-red-200 hover:border-red-600 text-sm font-bold rounded shadow-sm transition-colors flex items-center gap-1"
                                        >
                                            <span>Action</span>
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                            </svg>
                                        </button>
                                    </div>
                                </div>
                            </td>

                        </tr>

                        <!-- Empty State -->
                        <tr v-if="employees.length === 0">
                            <td :colspan="status === 'active' ? 5 : 4" class="p-10 text-center text-gray-500 font-medium">
                                <svg class="w-12 h-12 text-gray-300 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                                {{ emptyMessage }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Floating Action Dropdown Menu -->
        <div
            v-if="activeDropdownEmployee"
            :style="{ top: dropdownPos.top + 'px', left: dropdownPos.left + 'px' }"
            @click.stop
            class="fixed z-50 w-44 rounded-lg bg-white shadow-lg border border-gray-200 py-1 text-left"
        >
            <button
                v-if="status !== 'fired'"
                type="button"
                @click="updateEmployeeStatus(activeDropdownEmployee, 'fired')"
                class="w-full px-4 py-2 text-sm font-medium text-orange-600 hover:bg-orange-50 flex items-center gap-2"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 18.657A8 8 0 016.343 7.343S7 9 9 10c0-2 .5-5 2.986-7C14 5 16.09 5.777 17.656 7.343A7.975 7.975 0 0120 13a7.975 7.975 0 01-2.343 5.657z"></path></svg>
                Fire
            </button>
            <button
                v-if="status !== 'resigned'"
                type="button"
                @click="updateEmployeeStatus(activeDropdownEmployee, 'resigned')"
                class="w-full px-4 py-2 text-sm font-medium text-amber-600 hover:bg-amber-50 flex items-center gap-2"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                Resign
            </button>
            <button
                v-if="status !== 'active'"
                type="button"
                @click="updateEmployeeStatus(activeDropdownEmployee, 'active')"
                class="w-full px-4 py-2 text-sm font-medium text-emerald-600 hover:bg-emerald-50 flex items-center gap-2"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                Restore Active
            </button>
            <div class="my-1 border-t border-gray-100"></div>
            <button
                type="button"
                @click="confirmTerminate(activeDropdownEmployee)"
                class="w-full px-4 py-2 text-sm font-medium text-red-600 hover:bg-red-50 flex items-center gap-2"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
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
    connectedWebApps: {
        type: Array,
        default: () => [],
    },
});

const hasPushableWebApps = computed(() =>
    (props.connectedWebApps || []).some((app) => Boolean(app.webhook_url))
);

const syncAllEmployeesToWebApps = async () => {
    const confirmed = await swalConfirm({
        title: 'Sync Employees to Web Apps?',
        text: 'Push all employees of this company to its connected web application(s) now?',
        confirmButtonText: 'Yes, Sync Now',
        confirmButtonColor: '#4f46e5',
        icon: 'question',
    });
    if (confirmed) {
        router.post(route('employees.sync-web-apps'), {}, { preserveScroll: true });
    }
};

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
        confirmButtonColor: '#059669',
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
            confirmButtonColor: '#ea580c',
            icon: 'warning',
        },
        resigned: {
            title: 'Mark as Resigned?',
            text: `Move ${employee.name} to Resigned Employees and freeze their account?`,
            confirmButtonText: 'Yes, Resign & Freeze',
            confirmButtonColor: '#d97706',
            icon: 'warning',
        },
        active: {
            title: 'Restore Employee?',
            text: `Restore ${employee.name} back to Active Employees and unfreeze their account?`,
            confirmButtonText: 'Yes, Restore',
            confirmButtonColor: '#059669',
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
        confirmButtonColor: '#dc2626',
        icon: 'error',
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
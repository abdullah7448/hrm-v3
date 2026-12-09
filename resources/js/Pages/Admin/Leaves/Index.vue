<template>
    <AdminLayout>
        <template #header>
            Manage Leave Requests
        </template>

        <div class="space-y-6">
            <!-- Summary Cards -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
                    <p class="text-xs font-bold text-gray-500 uppercase tracking-wider">Total Requests</p>
                    <h4 class="text-3xl font-black text-gray-900 mt-1">{{ leaves.length }}</h4>
                </div>
                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
                    <p class="text-xs font-bold text-amber-600 uppercase tracking-wider">Pending Review</p>
                    <h4 class="text-3xl font-black text-amber-500 mt-1">{{ pendingCount }}</h4>
                </div>
                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
                    <p class="text-xs font-bold text-emerald-600 uppercase tracking-wider">Approved</p>
                    <h4 class="text-3xl font-black text-emerald-600 mt-1">{{ approvedCount }}</h4>
                </div>
                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
                    <p class="text-xs font-bold text-rose-600 uppercase tracking-wider">Rejected</p>
                    <h4 class="text-3xl font-black text-rose-600 mt-1">{{ rejectedCount }}</h4>
                </div>
            </div>

            <!-- Table Card -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="px-6 py-4 bg-gray-50/80 border-b border-gray-100 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                    <h3 class="text-base font-extrabold text-gray-900">All Employee Leave Requests</h3>

                    <div class="flex flex-wrap items-center gap-2 w-full md:w-auto">
                        <input
                            v-model="searchQuery"
                            type="text"
                            placeholder="Search employee or reason..."
                            class="w-full sm:w-56 px-3.5 py-1.5 border border-gray-200 rounded-xl text-xs focus:ring-blue-500 focus:border-blue-500"
                        />
                        <div class="flex flex-wrap gap-1">
                            <button
                                v-for="tab in statusTabs"
                                :key="tab.value"
                                type="button"
                                @click="activeFilter = tab.value"
                                :class="activeFilter === tab.value
                                    ? 'bg-slate-900 text-white'
                                    : 'bg-white text-gray-600 hover:bg-gray-100 border border-gray-200'"
                                class="px-3 py-1.5 rounded-xl text-xs font-bold transition"
                            >
                                {{ tab.label }} ({{ tab.count }})
                            </button>
                        </div>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead class="bg-white border-b border-gray-100 text-gray-500 text-xs uppercase tracking-wider">
                            <tr>
                                <th class="px-6 py-4 font-semibold">Employee</th>
                                <th class="px-6 py-4 font-semibold">Leave Type</th>
                                <th class="px-6 py-4 font-semibold">Duration</th>
                                <th class="px-6 py-4 font-semibold">Reason</th>
                                <th class="px-6 py-4 font-semibold text-center">Status</th>
                                <th class="px-6 py-4 font-semibold text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-sm">
                            <tr v-for="leave in filteredLeaves" :key="leave.id" class="hover:bg-slate-50/80 transition">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-10 h-10 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center font-bold text-sm border border-blue-200 overflow-hidden shrink-0">
                                            <img
                                                v-if="leave.user?.photo"
                                                :src="`/storage/${leave.user.photo}`"
                                                :alt="leave.user?.name"
                                                class="w-full h-full object-cover"
                                            />
                                            <span v-else>{{ leave.user?.name ? leave.user.name.charAt(0).toUpperCase() : 'U' }}</span>
                                        </div>
                                        <div>
                                            <p class="font-bold text-gray-900">{{ leave.user?.name }}</p>
                                            <p class="text-xs text-gray-500">{{ leave.user?.email }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="px-2.5 py-1 bg-indigo-50 text-indigo-700 font-bold text-xs rounded-lg border border-indigo-100">
                                        {{ leave.leave_type }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="font-mono text-xs font-semibold text-gray-700">{{ leave.start_date }} → {{ leave.end_date }}</div>
                                    <div class="text-[11px] text-gray-400 mt-0.5">{{ getDaysBetween(leave.start_date, leave.end_date) }} day(s)</div>
                                </td>
                                <td class="px-6 py-4 text-gray-600 text-xs max-w-xs">{{ leave.reason }}</td>
                                <td class="px-6 py-4 text-center">
                                    <span v-if="leave.status === 'approved'" class="px-3 py-1 bg-emerald-100 text-emerald-700 text-xs font-bold rounded-full">Approved</span>
                                    <span v-else-if="leave.status === 'rejected'" class="px-3 py-1 bg-rose-100 text-rose-700 text-xs font-bold rounded-full">Rejected</span>
                                    <span v-else class="px-3 py-1 bg-amber-100 text-amber-700 text-xs font-bold rounded-full">Pending</span>
                                </td>
                                <td class="px-6 py-4 text-right space-x-2 whitespace-nowrap">
                                    <button
                                        v-if="leave.status === 'pending'"
                                        @click="updateStatus(leave.id, 'approved')"
                                        class="px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-sm transition"
                                    >
                                        Approve
                                    </button>
                                    <button
                                        v-if="leave.status === 'pending'"
                                        @click="updateStatus(leave.id, 'rejected')"
                                        class="px-3.5 py-1.5 bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold rounded-xl shadow-sm transition"
                                    >
                                        Reject
                                    </button>
                                    <span v-if="leave.status !== 'pending'" class="text-xs text-gray-400 italic">Completed</span>
                                </td>
                            </tr>
                            <tr v-if="filteredLeaves.length === 0">
                                <td colspan="6" class="p-10 text-center text-gray-400">No leave requests found.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>

<script setup>
import { computed, ref } from 'vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { router } from '@inertiajs/vue3';
import { swalConfirm, swalSuccess } from '@/utils/swal';

const props = defineProps({
    leaves: {
        type: Array,
        default: () => [],
    },
});

const activeFilter = ref('all');
const searchQuery = ref('');

const pendingCount = computed(() => props.leaves.filter((l) => l.status === 'pending').length);
const approvedCount = computed(() => props.leaves.filter((l) => l.status === 'approved').length);
const rejectedCount = computed(() => props.leaves.filter((l) => l.status === 'rejected').length);

const statusTabs = computed(() => [
    { label: 'All', value: 'all', count: props.leaves.length },
    { label: 'Pending', value: 'pending', count: pendingCount.value },
    { label: 'Approved', value: 'approved', count: approvedCount.value },
    { label: 'Rejected', value: 'rejected', count: rejectedCount.value },
]);

const filteredLeaves = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    return props.leaves.filter((l) => {
        if (activeFilter.value !== 'all' && l.status !== activeFilter.value) return false;
        if (!q) return true;
        return (
            (l.user?.name || '').toLowerCase().includes(q) ||
            (l.user?.email || '').toLowerCase().includes(q) ||
            (l.leave_type || '').toLowerCase().includes(q) ||
            (l.reason || '').toLowerCase().includes(q)
        );
    });
});

const getDaysBetween = (start, end) => {
    if (!start || !end) return 0;
    const s = new Date(start + 'T00:00:00');
    const e = new Date(end + 'T00:00:00');
    const diff = Math.round((e - s) / (1000 * 60 * 60 * 24)) + 1;
    return diff > 0 ? diff : 0;
};

const updateStatus = async (id, status) => {
    const confirmed = await swalConfirm({
        title: `${status === 'approved' ? 'Approve' : 'Reject'} Leave Request?`,
        text: `Are you sure you want to ${status} this leave request?`,
        confirmButtonText: `Yes, ${status}`,
        confirmButtonColor: status === 'approved' ? '#059669' : '#dc2626',
    });
    if (confirmed) {
        router.patch(route('leaves.update-status', id), {
            status: status,
        }, {
            preserveScroll: true,
            onSuccess: () => swalSuccess(`Leave request ${status} successfully!`),
        });
    }
};
</script>

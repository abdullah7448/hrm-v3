<template>
    <AdminLayout>
        <template #header>
            Manage Leave Requests
        </template>

        <div class="space-y-5">
            <!-- Summary -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                <div class="stat">
                    <div class="stat-label">Total requests</div>
                    <div class="stat-value">{{ leaves.length }}</div>
                </div>
                <div class="stat">
                    <div class="stat-label">Pending review</div>
                    <div class="stat-value text-amber-600">{{ pendingCount }}</div>
                </div>
                <div class="stat">
                    <div class="stat-label">Approved</div>
                    <div class="stat-value">{{ approvedCount }}</div>
                </div>
                <div class="stat">
                    <div class="stat-label">Rejected</div>
                    <div class="stat-value">{{ rejectedCount }}</div>
                </div>
            </div>

            <!-- Requests table -->
            <div class="card">
                <div class="card-header flex-col md:flex-row items-start md:items-center">
                    <h3 class="section-title">All leave requests</h3>

                    <div class="flex flex-wrap items-center gap-2 w-full md:w-auto">
                        <div class="segmented">
                            <button
                                v-for="tab in statusTabs"
                                :key="tab.value"
                                type="button"
                                @click="activeFilter = tab.value"
                                :class="{ 'is-active': activeFilter === tab.value }"
                            >
                                {{ tab.label }}<span class="ml-1 text-gray-400 tabular-nums">{{ tab.count }}</span>
                            </button>
                        </div>
                        <input
                            v-model="searchQuery"
                            type="text"
                            placeholder="Search employee or reason..."
                            class="input w-full sm:w-60"
                        />
                    </div>
                </div>

                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Employee</th>
                                <th>Leave type</th>
                                <th>Duration</th>
                                <th>Reason</th>
                                <th>Status</th>
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="leave in filteredLeaves" :key="leave.id">
                                <td>
                                    <div class="flex items-center gap-3">
                                        <div class="avatar">
                                            <img
                                                v-if="leave.user?.photo"
                                                :src="`/storage/${leave.user.photo}`"
                                                :alt="leave.user?.name"
                                                class="w-full h-full object-cover"
                                            />
                                            <span v-else>{{ leave.user?.name ? leave.user.name.charAt(0).toUpperCase() : 'U' }}</span>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="cell-primary">{{ leave.user?.name }}</div>
                                            <div class="cell-secondary">{{ leave.user?.email }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge badge-gray">{{ leave.leave_type }}</span>
                                </td>
                                <td class="whitespace-nowrap">
                                    <div class="text-gray-900 tabular-nums">{{ leave.start_date }} → {{ leave.end_date }}</div>
                                    <div class="cell-secondary">{{ getDaysBetween(leave.start_date, leave.end_date) }} day(s)</div>
                                </td>
                                <td class="max-w-xs text-gray-600">{{ leave.reason }}</td>
                                <td>
                                    <span v-if="leave.status === 'approved'" class="badge badge-green">Approved</span>
                                    <span v-else-if="leave.status === 'rejected'" class="badge badge-red">Rejected</span>
                                    <span v-else class="badge badge-yellow">Pending</span>
                                </td>
                                <td class="text-right whitespace-nowrap">
                                    <div v-if="leave.status === 'pending'" class="inline-flex items-center gap-1">
                                        <button
                                            @click="updateStatus(leave.id, 'approved')"
                                            class="btn btn-secondary btn-sm"
                                        >
                                            Approve
                                        </button>
                                        <button
                                            @click="updateStatus(leave.id, 'rejected')"
                                            class="btn btn-danger-ghost btn-sm"
                                        >
                                            Reject
                                        </button>
                                    </div>
                                    <span v-else class="text-xs text-gray-400">Completed</span>
                                </td>
                            </tr>
                            <tr v-if="filteredLeaves.length === 0">
                                <td colspan="6" class="empty">No leave requests found.</td>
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
        danger: status === 'rejected',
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

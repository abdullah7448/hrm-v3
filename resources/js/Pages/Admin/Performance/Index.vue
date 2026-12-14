<script setup>
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import MonthNav from '@/Components/MonthNav.vue';
import TaskKpiGrid from '@/Components/TaskKpiGrid.vue';

const expanded = ref(null);
const toggle = (id) => { expanded.value = expanded.value === id ? null : id; };

const props = defineProps({
    rows: { type: Array, default: () => [] },
    month: { type: String, required: true },
    month_name: { type: String, required: true },
});

const changeMonth = (step) => {
    const [y, m] = props.month.split('-').map(Number);
    const d = new Date(y, m - 1 + step, 1);
    router.get(route('performance.index'), { month: `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}` }, { preserveScroll: true });
};
</script>

<template>
    <AdminLayout>
        <template #header>Employee Performance</template>

        <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
            <MonthNav :label="month_name" @prev="changeMonth(-1)" @next="changeMonth(1)" />
        </div>

        <div class="card overflow-hidden">
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Employee</th>
                            <th class="text-center">Score</th>
                            <th class="text-center">Tasks</th>
                            <th class="text-center">Attendance</th>
                            <th class="text-center">Updates</th>
                            <th class="text-center">Rating</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="!rows.length"><td colspan="7" class="empty">No employees found.</td></tr>
                        <template v-for="(r, i) in rows" :key="r.id">
                        <tr class="cursor-pointer" @click="toggle(r.id)">
                            <td class="text-gray-400 tabular-nums">{{ i + 1 }}</td>
                            <td>
                                <div class="flex items-center gap-2">
                                    <svg class="h-4 w-4 text-gray-400 shrink-0 transition-transform" :class="expanded === r.id ? 'rotate-90' : ''" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" /></svg>
                                    <div>
                                        <div class="cell-primary">{{ r.name }}</div>
                                        <div class="cell-secondary">{{ [r.emp_id, r.designation].filter(Boolean).join(' · ') }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="text-center">
                                <div class="cell-primary tabular-nums">{{ r.total === null ? '--' : Math.round(r.total) }}</div>
                                <span class="badge mt-0.5" :class="{ Excellent: 'badge-green', Good: 'badge-brand', Average: 'badge-yellow', 'Needs improvement': 'badge-red' }[r.grade] || 'badge-gray'">{{ r.grade }}</span>
                            </td>
                            <td v-for="key in ['tasks', 'attendance', 'updates', 'rating']" :key="key" class="text-center tabular-nums" :title="r.factors[key].detail">
                                {{ r.factors[key].percent === null ? '--' : r.factors[key].percent + '%' }}
                            </td>
                        </tr>
                        <tr v-if="expanded === r.id" class="bg-gray-50/70">
                            <td colspan="7" class="!py-4">
                                <p class="text-[13px] text-gray-500 mb-3">{{ r.name }} · Task KPIs · {{ month_name }}</p>
                                <TaskKpiGrid :kpis="r.kpis" />
                            </td>
                        </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
        <p class="hint mt-3">
            Score = Tasks 40% · Attendance 25% · Daily Updates 15% · Review Rating 20%. Factors with no data for the month are skipped and the rest re-weighted. Click a row for task KPIs; hover a cell for details.
        </p>
    </AdminLayout>
</template>

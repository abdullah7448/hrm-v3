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

const gradeStyle = (grade) => ({
    Excellent: 'bg-emerald-100 text-emerald-700',
    Good: 'bg-blue-100 text-blue-700',
    Average: 'bg-amber-100 text-amber-700',
    'Needs improvement': 'bg-rose-100 text-rose-700',
}[grade] || 'bg-gray-100 text-gray-500');
</script>

<template>
    <AdminLayout>
        <template #header>
            <div class="flex flex-nowrap justify-between items-center gap-3 w-full">
                <span class="truncate">Employee Performance</span>
                <MonthNav :label="month_name" @prev="changeMonth(-1)" @next="changeMonth(1)" />
            </div>
        </template>

        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-xs uppercase tracking-wider text-gray-500">
                    <tr>
                        <th class="px-4 py-3 text-left">#</th>
                        <th class="px-4 py-3 text-left">Employee</th>
                        <th class="px-4 py-3 text-center">Score</th>
                        <th class="px-4 py-3 text-center">Tasks</th>
                        <th class="px-4 py-3 text-center">Attendance</th>
                        <th class="px-4 py-3 text-center">Updates</th>
                        <th class="px-4 py-3 text-center">Rating</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <tr v-if="!rows.length"><td colspan="7" class="p-10 text-center text-gray-500">No employees found.</td></tr>
                    <template v-for="(r, i) in rows" :key="r.id">
                    <tr class="hover:bg-gray-50 cursor-pointer" @click="toggle(r.id)">
                        <td class="px-4 py-3 text-gray-400 font-bold">{{ i + 1 }}</td>
                        <td class="px-4 py-3">
                            <div class="font-bold text-gray-900">{{ r.name }} <span class="text-[11px] text-blue-600 font-bold">{{ expanded === r.id ? '▲ KPIs' : '▼ KPIs' }}</span></div>
                            <div class="text-xs text-gray-400">{{ [r.emp_id, r.designation].filter(Boolean).join(' · ') }}</div>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <div class="text-xl font-black text-gray-900">{{ r.total === null ? '--' : Math.round(r.total) }}</div>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold" :class="gradeStyle(r.grade)">{{ r.grade }}</span>
                        </td>
                        <td v-for="key in ['tasks', 'attendance', 'updates', 'rating']" :key="key" class="px-4 py-3 text-center" :title="r.factors[key].detail">
                            <span class="font-bold text-gray-700">{{ r.factors[key].percent === null ? '--' : r.factors[key].percent + '%' }}</span>
                        </td>
                    </tr>
                    <tr v-if="expanded === r.id" class="bg-slate-50">
                        <td colspan="7" class="px-4 py-4">
                            <p class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-3">{{ r.name }} · Task KPIs · {{ month_name }}</p>
                            <TaskKpiGrid :kpis="r.kpis" />
                        </td>
                    </tr>
                    </template>
                </tbody>
            </table>
        </div>
        <p class="text-xs text-gray-400 mt-3">
            Score = Tasks 40% · Attendance 25% · Daily Updates 15% · Review Rating 20%. Factors with no data for the month are skipped and the rest re-weighted. Hover a cell for details.
        </p>
    </AdminLayout>
</template>

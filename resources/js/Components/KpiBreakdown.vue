<script setup>
import { formatKpiValue, gradeClass, performanceStatusText } from '@/utils/kpi';

defineProps({
    kpi: { type: Object, required: true },
});

const pct = (earned, points) => (points > 0 ? Math.min(100, (earned / points) * 100) : 0);
const barColor = (earned, points) => {
    const p = pct(earned, points);
    if (p >= 90) return 'bg-emerald-500';
    if (p >= 60) return 'bg-amber-400';
    return 'bg-rose-500';
};
</script>

<template>
    <div class="space-y-6">
        <!-- Headline scores -->
        <div class="grid grid-cols-2 lg:grid-cols-6 gap-3">
            <div class="col-span-2 rounded-2xl p-5 bg-gradient-to-br from-slate-900 via-indigo-950 to-blue-900 text-white">
                <p class="text-[11px] uppercase tracking-wider text-blue-200 font-bold">Final KPI score</p>
                <div class="flex items-end gap-3 mt-1">
                    <span class="text-5xl font-black leading-none">{{ kpi.final === null ? '--' : kpi.final }}</span>
                    <span class="px-2.5 py-1 rounded-full text-xs font-bold border mb-1" :class="gradeClass(kpi.grade)">{{ kpi.grade }}</span>
                </div>
                <p class="text-[11px] text-blue-200 mt-2">
                    Attendance {{ kpi.weights.attendance }}% + Performance {{ kpi.weights.performance }}%
                </p>
            </div>
            <div class="rounded-2xl p-4 bg-white border border-gray-100 shadow-sm">
                <p class="text-[11px] uppercase tracking-wider text-gray-500 font-bold">Team rank</p>
                <p class="text-2xl font-black text-gray-900 mt-1">
                    <template v-if="typeof kpi.rank === 'number'">{{ kpi.rank }} <span class="text-sm text-gray-400">of {{ kpi.rank_of }}</span></template>
                    <template v-else>{{ kpi.rank || '--' }}</template>
                </p>
            </div>
            <div class="rounded-2xl p-4 bg-white border border-gray-100 shadow-sm">
                <p class="text-[11px] uppercase tracking-wider text-gray-500 font-bold">Attendance</p>
                <p class="text-2xl font-black text-gray-900 mt-1">{{ kpi.attendance.score ?? '--' }}</p>
            </div>
            <div class="rounded-2xl p-4 bg-white border border-gray-100 shadow-sm">
                <p class="text-[11px] uppercase tracking-wider text-gray-500 font-bold">Performance</p>
                <p class="text-2xl font-black text-gray-900 mt-1">{{ kpi.performance.score ?? '--' }}</p>
                <p v-if="kpi.performance.blend && kpi.performance.score !== null" class="text-[10px] text-gray-400 mt-1 leading-tight">
                    <template v-if="kpi.performance.blend.role">Role {{ kpi.performance.blend.role }}%</template>
                    <template v-if="kpi.performance.blend.role && kpi.performance.blend.tasks"> + </template>
                    <template v-if="kpi.performance.blend.tasks">Tasks {{ kpi.performance.blend.tasks }}%</template>
                </p>
            </div>
            <div class="rounded-2xl p-4 bg-white border border-gray-100 shadow-sm">
                <p class="text-[11px] uppercase tracking-wider text-gray-500 font-bold">Work data days</p>
                <p class="text-2xl font-black text-gray-900 mt-1">{{ kpi.performance.work_days }}</p>
            </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
            <!-- Attendance & discipline -->
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100 flex justify-between items-center">
                    <h3 class="font-extrabold text-gray-900">Attendance & discipline</h3>
                    <span class="text-sm font-black text-gray-700">{{ kpi.attendance.score ?? '--' }} / 100</span>
                </div>
                <table class="w-full text-sm">
                    <thead class="text-[11px] uppercase tracking-wider text-gray-400 bg-gray-50">
                        <tr><th class="px-5 py-2 text-left">Metric</th><th class="px-3 py-2 text-right">Actual</th><th class="px-3 py-2 text-right">Target</th><th class="px-5 py-2 text-right">Points</th></tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <tr v-for="m in kpi.attendance.metrics" :key="m.key">
                            <td class="px-5 py-3 text-gray-700">{{ m.label }}</td>
                            <td class="px-3 py-3 text-right font-bold text-gray-900">{{ formatKpiValue(m.actual, m.format) }}</td>
                            <td class="px-3 py-3 text-right text-gray-500">{{ formatKpiValue(m.target, m.format) }}</td>
                            <td class="px-5 py-3 text-right">
                                <span class="font-bold text-gray-900">{{ m.earned }}</span><span class="text-gray-400"> / {{ m.points }}</span>
                                <div class="h-1 bg-gray-100 rounded-full mt-1 overflow-hidden"><div class="h-full rounded-full" :class="barColor(m.earned, m.points)" :style="{ width: pct(m.earned, m.points) + '%' }"></div></div>
                            </td>
                        </tr>
                    </tbody>
                </table>
                <div class="grid grid-cols-4 text-center border-t border-gray-100 bg-gray-50/60 text-xs">
                    <div class="py-3"><p class="text-gray-400">Scheduled</p><p class="font-black text-gray-800 text-base">{{ kpi.attendance.scheduled_days }}</p></div>
                    <div class="py-3"><p class="text-gray-400">Present</p><p class="font-black text-gray-800 text-base">{{ kpi.attendance.present_days }}</p></div>
                    <div class="py-3"><p class="text-gray-400">Late days</p><p class="font-black text-gray-800 text-base">{{ kpi.attendance.late_days }}</p></div>
                    <div class="py-3"><p class="text-gray-400">Late minutes</p><p class="font-black text-gray-800 text-base">{{ kpi.attendance.late_minutes }}</p></div>
                </div>
            </div>

            <!-- Work performance -->
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100 flex justify-between items-center gap-3">
                    <div class="min-w-0">
                        <h3 class="font-extrabold text-gray-900">Work performance</h3>
                        <p class="text-xs text-gray-500 truncate">{{ kpi.template?.name || 'No KPI role' }}</p>
                    </div>
                    <span class="text-sm font-black text-gray-700 shrink-0">{{ kpi.performance.role_score ?? '--' }} / 100</span>
                </div>
                <div v-if="kpi.performance.status !== 'ok'" class="mx-5 my-4 px-4 py-3 rounded-xl bg-amber-50 border border-amber-100 text-xs text-amber-800">
                    {{ performanceStatusText[kpi.performance.status] }}
                </div>
                <table v-if="kpi.performance.metrics.length" class="w-full text-sm">
                    <thead class="text-[11px] uppercase tracking-wider text-gray-400 bg-gray-50">
                        <tr><th class="px-5 py-2 text-left">Metric</th><th class="px-3 py-2 text-right">Actual</th><th class="px-3 py-2 text-right">Target</th><th class="px-5 py-2 text-right">Points</th></tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <tr v-for="m in kpi.performance.metrics" :key="m.key">
                            <td class="px-5 py-3 text-gray-700">{{ m.label }}</td>
                            <td class="px-3 py-3 text-right font-bold text-gray-900">{{ formatKpiValue(m.actual, m.format) }}</td>
                            <td class="px-3 py-3 text-right text-gray-500">{{ formatKpiValue(m.target, m.format) }}</td>
                            <td class="px-5 py-3 text-right">
                                <span class="font-bold text-gray-900">{{ m.earned }}</span><span class="text-gray-400"> / {{ m.points }}</span>
                                <div class="h-1 bg-gray-100 rounded-full mt-1 overflow-hidden"><div class="h-full rounded-full" :class="barColor(m.earned, m.points)" :style="{ width: pct(m.earned, m.points) + '%' }"></div></div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Tasks & daily work updates -->
        <div v-if="kpi.tasks" class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-gray-100 flex flex-wrap justify-between items-center gap-3">
                <div>
                    <h3 class="font-extrabold text-gray-900">Tasks & work updates</h3>
                    <p class="text-xs text-gray-500">Admin-assigned tasks, their review ratings and daily work updates · {{ kpi.tasks.share }}% of performance when role data also exists</p>
                </div>
                <span class="text-sm font-black text-gray-700">{{ kpi.tasks.score ?? '--' }} / 100</span>
            </div>
            <div class="grid grid-cols-3 md:grid-cols-7 text-center border-b border-gray-100 bg-gray-50/60 text-xs">
                <div v-for="[label, key] in [['Assigned', 'assigned'], ['Due', 'due'], ['Done', 'done'], ['On time', 'on_time'], ['Overdue', 'overdue'], ['Reviewed', 'reviewed'], ['Update days', 'update_days']]" :key="key" class="py-3">
                    <p class="text-gray-400">{{ label }}</p>
                    <p class="font-black text-base" :class="key === 'overdue' && kpi.tasks.counts.overdue ? 'text-rose-600' : 'text-gray-800'">{{ kpi.tasks.counts[key] }}</p>
                </div>
            </div>
            <div v-if="kpi.tasks.score === null" class="px-5 py-6 text-center text-sm text-gray-400">No tasks or work updates this month.</div>
            <table v-else class="w-full text-sm">
                <thead class="text-[11px] uppercase tracking-wider text-gray-400 bg-gray-50">
                    <tr><th class="px-5 py-2 text-left">Metric</th><th class="px-3 py-2 text-right">Actual</th><th class="px-3 py-2 text-right">Target</th><th class="px-5 py-2 text-right">Points</th></tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    <tr v-for="m in kpi.tasks.metrics" :key="m.key" :class="m.skipped ? 'opacity-50' : ''">
                        <td class="px-5 py-3 text-gray-700">{{ m.label }}<span v-if="m.skipped" class="ml-2 text-[10px] font-bold text-gray-400 uppercase">no data · skipped</span></td>
                        <td class="px-3 py-3 text-right font-bold text-gray-900">{{ formatKpiValue(m.actual, m.format) }}</td>
                        <td class="px-3 py-3 text-right text-gray-500">{{ formatKpiValue(m.target, m.format) }}</td>
                        <td class="px-5 py-3 text-right">
                            <template v-if="!m.skipped">
                                <span class="font-bold text-gray-900">{{ m.earned }}</span><span class="text-gray-400"> / {{ m.points }}</span>
                                <div class="h-1 bg-gray-100 rounded-full mt-1 overflow-hidden"><div class="h-full rounded-full" :class="barColor(m.earned, m.points)" :style="{ width: pct(m.earned, m.points) + '%' }"></div></div>
                            </template>
                            <span v-else class="text-gray-400">--</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div v-if="kpi.note" class="bg-white rounded-2xl border border-gray-100 shadow-sm px-5 py-4 text-sm">
            <span class="font-bold text-gray-700">Note:</span> <span class="text-gray-600">{{ kpi.note }}</span>
        </div>
    </div>
</template>

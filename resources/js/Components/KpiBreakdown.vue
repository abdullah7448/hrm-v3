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
    <div class="space-y-5">
        <!-- Headline scores -->
        <div class="grid grid-cols-2 lg:grid-cols-6 gap-3">
            <div class="stat col-span-2">
                <p class="stat-label">Final KPI score</p>
                <div class="mt-1 flex items-center gap-2.5">
                    <span class="text-2xl font-semibold text-gray-900 tabular-nums">{{ kpi.final === null ? '--' : kpi.final }}</span>
                    <span class="inline-flex items-center rounded-md border px-1.5 py-0.5 text-xs font-medium" :class="gradeClass(kpi.grade)">{{ kpi.grade }}</span>
                </div>
                <p class="stat-meta">
                    Attendance {{ kpi.weights.attendance }}% + Performance {{ kpi.weights.performance }}%
                </p>
            </div>
            <div class="stat">
                <p class="stat-label">Team rank</p>
                <p class="stat-value">
                    <template v-if="typeof kpi.rank === 'number'">{{ kpi.rank }} <span class="text-sm font-normal text-gray-500">of {{ kpi.rank_of }}</span></template>
                    <template v-else>{{ kpi.rank || '--' }}</template>
                </p>
            </div>
            <div class="stat">
                <p class="stat-label">Attendance</p>
                <p class="stat-value">{{ kpi.attendance.score ?? '--' }}</p>
            </div>
            <div class="stat">
                <p class="stat-label">Performance</p>
                <p class="stat-value">{{ kpi.performance.score ?? '--' }}</p>
                <p v-if="kpi.performance.blend && kpi.performance.score !== null" class="stat-meta">
                    <template v-if="kpi.performance.blend.role">Role {{ kpi.performance.blend.role }}%</template>
                    <template v-if="kpi.performance.blend.role && kpi.performance.blend.tasks"> + </template>
                    <template v-if="kpi.performance.blend.tasks">Tasks {{ kpi.performance.blend.tasks }}%</template>
                </p>
            </div>
            <div class="stat">
                <p class="stat-label">Work data days</p>
                <p class="stat-value">{{ kpi.performance.work_days }}</p>
            </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-2 gap-5">
            <!-- Attendance & discipline -->
            <div class="card overflow-hidden">
                <div class="card-header">
                    <h3 class="section-title">Attendance & discipline</h3>
                    <span class="text-sm font-medium text-gray-700 tabular-nums">{{ kpi.attendance.score ?? '--' }} / 100</span>
                </div>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr><th>Metric</th><th class="text-right">Actual</th><th class="text-right">Target</th><th class="text-right">Points</th></tr>
                        </thead>
                        <tbody>
                            <tr v-for="m in kpi.attendance.metrics" :key="m.key">
                                <td>{{ m.label }}</td>
                                <td class="text-right cell-primary tabular-nums">{{ formatKpiValue(m.actual, m.format) }}</td>
                                <td class="text-right text-gray-500 tabular-nums">{{ formatKpiValue(m.target, m.format) }}</td>
                                <td class="text-right tabular-nums">
                                    <span class="font-medium text-gray-900">{{ m.earned }}</span><span class="text-gray-400"> / {{ m.points }}</span>
                                    <div class="h-1 bg-gray-100 rounded-full mt-1 overflow-hidden"><div class="h-full rounded-full" :class="barColor(m.earned, m.points)" :style="{ width: pct(m.earned, m.points) + '%' }"></div></div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="grid grid-cols-4 text-center border-t border-gray-200 bg-gray-50/60 text-xs">
                    <div class="py-3"><p class="text-gray-500">Scheduled</p><p class="mt-0.5 text-sm font-semibold text-gray-900 tabular-nums">{{ kpi.attendance.scheduled_days }}</p></div>
                    <div class="py-3"><p class="text-gray-500">Present</p><p class="mt-0.5 text-sm font-semibold text-gray-900 tabular-nums">{{ kpi.attendance.present_days }}</p></div>
                    <div class="py-3"><p class="text-gray-500">Late days</p><p class="mt-0.5 text-sm font-semibold text-gray-900 tabular-nums">{{ kpi.attendance.late_days }}</p></div>
                    <div class="py-3"><p class="text-gray-500">Late minutes</p><p class="mt-0.5 text-sm font-semibold text-gray-900 tabular-nums">{{ kpi.attendance.late_minutes }}</p></div>
                </div>
            </div>

            <!-- Work performance -->
            <div class="card overflow-hidden">
                <div class="card-header">
                    <div class="min-w-0">
                        <h3 class="section-title">Work performance</h3>
                        <p class="text-xs text-gray-500 truncate">{{ kpi.template?.name || 'No KPI role' }}</p>
                    </div>
                    <span class="text-sm font-medium text-gray-700 shrink-0 tabular-nums">{{ kpi.performance.role_score ?? '--' }} / 100</span>
                </div>
                <div v-if="kpi.performance.status !== 'ok'" class="notice notice-warn mx-5 my-4">
                    {{ performanceStatusText[kpi.performance.status] }}
                </div>
                <div v-if="kpi.performance.metrics.length" class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr><th>Metric</th><th class="text-right">Actual</th><th class="text-right">Target</th><th class="text-right">Points</th></tr>
                        </thead>
                        <tbody>
                            <tr v-for="m in kpi.performance.metrics" :key="m.key">
                                <td>{{ m.label }}</td>
                                <td class="text-right cell-primary tabular-nums">{{ formatKpiValue(m.actual, m.format) }}</td>
                                <td class="text-right text-gray-500 tabular-nums">{{ formatKpiValue(m.target, m.format) }}</td>
                                <td class="text-right tabular-nums">
                                    <span class="font-medium text-gray-900">{{ m.earned }}</span><span class="text-gray-400"> / {{ m.points }}</span>
                                    <div class="h-1 bg-gray-100 rounded-full mt-1 overflow-hidden"><div class="h-full rounded-full" :class="barColor(m.earned, m.points)" :style="{ width: pct(m.earned, m.points) + '%' }"></div></div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Tasks & daily work updates -->
        <div v-if="kpi.tasks" class="card overflow-hidden">
            <div class="card-header flex-wrap">
                <div>
                    <h3 class="section-title">Tasks & work updates</h3>
                    <p class="text-xs text-gray-500">Assigned tasks, review ratings and daily work updates · {{ kpi.tasks.share }}% of performance when role data also exists</p>
                </div>
                <span class="text-sm font-medium text-gray-700 tabular-nums">{{ kpi.tasks.score ?? '--' }} / 100</span>
            </div>
            <div class="grid grid-cols-3 md:grid-cols-7 text-center border-b border-gray-200 bg-gray-50/60 text-xs">
                <div v-for="[label, key] in [['Assigned', 'assigned'], ['Due', 'due'], ['Done', 'done'], ['On time', 'on_time'], ['Overdue', 'overdue'], ['Reviewed', 'reviewed'], ['Update days', 'update_days']]" :key="key" class="py-3">
                    <p class="text-gray-500">{{ label }}</p>
                    <p class="mt-0.5 text-sm font-semibold tabular-nums" :class="key === 'overdue' && kpi.tasks.counts.overdue ? 'text-red-600' : 'text-gray-900'">{{ kpi.tasks.counts[key] }}</p>
                </div>
            </div>
            <div v-if="kpi.tasks.score === null" class="empty">No tasks or work updates this month.</div>
            <div v-else class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th>Metric</th><th class="text-right">Actual</th><th class="text-right">Target</th><th class="text-right">Points</th></tr>
                    </thead>
                    <tbody>
                        <tr v-for="m in kpi.tasks.metrics" :key="m.key" :class="m.skipped ? 'opacity-50' : ''">
                            <td>{{ m.label }}<span v-if="m.skipped" class="ml-2 text-xs text-gray-400">No data, skipped</span></td>
                            <td class="text-right cell-primary tabular-nums">{{ formatKpiValue(m.actual, m.format) }}</td>
                            <td class="text-right text-gray-500 tabular-nums">{{ formatKpiValue(m.target, m.format) }}</td>
                            <td class="text-right tabular-nums">
                                <template v-if="!m.skipped">
                                    <span class="font-medium text-gray-900">{{ m.earned }}</span><span class="text-gray-400"> / {{ m.points }}</span>
                                    <div class="h-1 bg-gray-100 rounded-full mt-1 overflow-hidden"><div class="h-full rounded-full" :class="barColor(m.earned, m.points)" :style="{ width: pct(m.earned, m.points) + '%' }"></div></div>
                                </template>
                                <span v-else class="text-gray-400">--</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div v-if="kpi.note" class="card px-5 py-3.5 text-sm">
            <span class="font-medium text-gray-700">Note:</span> <span class="text-gray-600">{{ kpi.note }}</span>
        </div>
    </div>
</template>

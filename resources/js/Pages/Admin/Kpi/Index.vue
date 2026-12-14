<script setup>
import { Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import MonthNav from '@/Components/MonthNav.vue';
import { gradeClass, monthStep } from '@/utils/kpi';

const props = defineProps({
    rows: { type: Array, default: () => [] },
    templates: { type: Array, default: () => [] },
    month: { type: String, required: true },
    month_name: { type: String, required: true },
});

const go = (step) => router.get(route('kpi.index'), { month: monthStep(props.month, step) }, { preserveScroll: true });

const assign = (row, value) => router.post(
    route('kpi.assign', row.user.id),
    { kpi_template_id: value ? Number(value) : null },
    { preserveScroll: true },
);
</script>

<template>
    <AdminLayout>
        <template #header>KPI Report</template>

        <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
            <MonthNav :label="month_name" @prev="go(-1)" @next="go(1)" />
            <Link :href="route('kpi.settings')" class="btn btn-secondary">
                <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                KPI rules
            </Link>
        </div>

        <div class="card overflow-hidden">
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Rank</th>
                            <th>Employee</th>
                            <th>KPI role</th>
                            <th class="text-right">Attendance</th>
                            <th class="text-right">Performance</th>
                            <th class="text-right">Final KPI</th>
                            <th>Grade</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="!rows.length"><td colspan="8" class="empty">No employees found.</td></tr>
                        <tr v-for="r in rows" :key="r.user.id">
                            <td class="text-gray-500 whitespace-nowrap tabular-nums">{{ r.rank ?? '--' }}</td>
                            <td>
                                <Link :href="route('kpi.show', { employee: r.user.id, month })" class="flex items-center gap-3 group">
                                    <span class="avatar">
                                        <img v-if="r.user.photo_url" :src="r.user.photo_url" :alt="r.user.name" class="w-full h-full object-cover" @error="$event.target.style.display = 'none'" />
                                        <span v-else>{{ r.user.name?.charAt(0)?.toUpperCase() }}</span>
                                    </span>
                                    <div class="min-w-0">
                                        <div class="cell-primary group-hover:text-brand-700">{{ r.user.name }}</div>
                                        <div class="cell-secondary">{{ [r.user.emp_id, r.user.designation].filter(Boolean).join(' · ') }}</div>
                                    </div>
                                </Link>
                            </td>
                            <td>
                                <select :value="r.template?.id || ''" @change="assign(r, $event.target.value)" class="select h-8 text-[13px] w-auto min-w-[10rem]">
                                    <option value="">Not set</option>
                                    <option v-for="t in templates" :key="t.id" :value="t.id">{{ t.name }}</option>
                                </select>
                            </td>
                            <td class="text-right tabular-nums">{{ r.attendance.score ?? '--' }}</td>
                            <td class="text-right tabular-nums">{{ r.performance.score ?? '--' }}</td>
                            <td class="text-right cell-primary tabular-nums">{{ r.final ?? '--' }}</td>
                            <td><span class="inline-flex items-center rounded-md border px-1.5 py-0.5 text-xs font-medium whitespace-nowrap" :class="gradeClass(r.grade)">{{ r.grade }}</span></td>
                            <td class="text-right">
                                <Link :href="route('kpi.show', { employee: r.user.id, month })" class="btn btn-ghost btn-sm">View details</Link>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        <p class="hint mt-3">
            Each employee sees only their own KPI on the "My KPI" page. Set a KPI role for everyone so their performance can be scored.
        </p>
    </AdminLayout>
</template>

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
        <template #header>
            <div class="flex flex-nowrap justify-between items-center gap-3 w-full">
                <span class="truncate">KPI Report</span>
                <div class="flex items-center gap-3 shrink-0">
                    <MonthNav :label="month_name" @prev="go(-1)" @next="go(1)" />
                    <Link :href="route('kpi.settings')" class="h-12 px-6 inline-flex items-center gap-2.5 rounded-2xl bg-blue-600 hover:bg-blue-700 text-white text-base font-bold shadow-sm whitespace-nowrap">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                        KPI Rules
                    </Link>
                </div>
            </div>
        </template>

        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-[11px] uppercase tracking-wider text-gray-500">
                    <tr>
                        <th class="px-4 py-3 text-left">Rank</th>
                        <th class="px-4 py-3 text-left">Employee</th>
                        <th class="px-4 py-3 text-left">KPI role</th>
                        <th class="px-4 py-3 text-right">Attendance</th>
                        <th class="px-4 py-3 text-right">Performance</th>
                        <th class="px-4 py-3 text-right">Final KPI</th>
                        <th class="px-4 py-3 text-left">Grade</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <tr v-if="!rows.length"><td colspan="8" class="p-10 text-center text-gray-500">No employees found.</td></tr>
                    <tr v-for="r in rows" :key="r.user.id" class="hover:bg-gray-50">
                        <td class="px-4 py-3 font-black text-gray-500 whitespace-nowrap">{{ r.rank ?? '--' }}</td>
                        <td class="px-4 py-3">
                            <Link :href="route('kpi.show', { employee: r.user.id, month })" class="flex items-center gap-3 group">
                                <div class="w-11 h-11 rounded-xl overflow-hidden bg-gradient-to-tr from-blue-500 to-indigo-400 flex items-center justify-center text-white font-black shrink-0">
                                    <img v-if="r.user.photo_url" :src="r.user.photo_url" :alt="r.user.name" class="w-full h-full object-cover" @error="$event.target.style.display = 'none'" />
                                    <span v-else>{{ r.user.name?.charAt(0)?.toUpperCase() }}</span>
                                </div>
                                <div class="min-w-0">
                                    <div class="font-bold text-gray-900 group-hover:text-blue-600">{{ r.user.name }}</div>
                                    <div class="text-xs text-gray-400">{{ [r.user.emp_id, r.user.designation].filter(Boolean).join(' · ') }}</div>
                                </div>
                            </Link>
                        </td>
                        <td class="px-4 py-3">
                            <select :value="r.template?.id || ''" @change="assign(r, $event.target.value)" class="rounded-lg border-gray-200 text-xs py-1.5">
                                <option value="">— Not set —</option>
                                <option v-for="t in templates" :key="t.id" :value="t.id">{{ t.name }}</option>
                            </select>
                        </td>
                        <td class="px-4 py-3 text-right font-bold text-gray-700">{{ r.attendance.score ?? '--' }}</td>
                        <td class="px-4 py-3 text-right font-bold text-gray-700">{{ r.performance.score ?? '--' }}</td>
                        <td class="px-4 py-3 text-right text-lg font-black text-gray-900">{{ r.final ?? '--' }}</td>
                        <td class="px-4 py-3"><span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border whitespace-nowrap" :class="gradeClass(r.grade)">{{ r.grade }}</span></td>
                        <td class="px-4 py-3 text-right">
                            <Link :href="route('kpi.show', { employee: r.user.id, month })" class="text-xs font-bold text-blue-600 hover:underline whitespace-nowrap">View details →</Link>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <p class="text-xs text-gray-400 mt-3">
            Each employee sees only their own KPI on the "My KPI" page. Set a KPI role for everyone so their performance can be scored.
        </p>
    </AdminLayout>
</template>

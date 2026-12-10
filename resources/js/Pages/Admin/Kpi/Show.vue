<script setup>
import { ref } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import MonthNav from '@/Components/MonthNav.vue';
import KpiBreakdown from '@/Components/KpiBreakdown.vue';
import KpiReportList from '@/Components/KpiReportList.vue';
import { monthStep } from '@/utils/kpi';

const props = defineProps({
    kpi: { type: Object, required: true },
    template: { type: Object, default: null },
    reports: { type: Array, default: () => [] },
    review: { type: Object, default: null },
    month: { type: String, required: true },
});

const isRated = props.template?.input_mode === 'manager_rating';
const photoFailed = ref(false);

const form = useForm({
    month: props.month,
    ratings: isRated
        ? Object.fromEntries(props.template.fields.map((f) => [f.key, props.review?.ratings?.[f.key] ?? 3]))
        : null,
    note: props.review?.note ?? '',
    on_leave: props.review?.on_leave ?? false,
});

const save = () => form.post(route('kpi.review', props.kpi.user.id), { preserveScroll: true });

const go = (step) => router.get(route('kpi.show', props.kpi.user.id), { month: monthStep(props.month, step) });
</script>

<template>
    <AdminLayout>
        <template #header>
            <div class="flex flex-nowrap justify-between items-center gap-3 w-full">
                <div class="flex items-center gap-3 min-w-0">
                    <Link :href="route('kpi.index', { month })" class="text-sm text-blue-600 font-bold shrink-0">← KPI Report</Link>
                    <span class="truncate">{{ kpi.user.name }}</span>
                </div>
                <MonthNav :label="kpi.month_name" @prev="go(-1)" @next="go(1)" />
            </div>
        </template>

        <div class="space-y-6">
            <!-- Employee profile -->
            <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-blue-900 p-6 sm:p-8 text-white shadow-xl border border-indigo-800/40">
                <div class="pointer-events-none absolute -top-20 -right-16 w-72 h-72 rounded-full bg-blue-500/20 blur-3xl"></div>
                <div class="relative z-10 flex flex-col sm:flex-row sm:items-center gap-6">
                    <div class="w-28 h-28 rounded-3xl bg-gradient-to-tr from-blue-500 to-indigo-400 p-1 shadow-lg shrink-0">
                        <div class="w-full h-full rounded-[20px] overflow-hidden bg-slate-800 flex items-center justify-center">
                            <img v-if="kpi.user.photo_url && !photoFailed" :src="kpi.user.photo_url" :alt="kpi.user.name" class="w-full h-full object-cover" @error="photoFailed = true" />
                            <span v-else class="text-4xl font-black">{{ kpi.user.name?.charAt(0)?.toUpperCase() }}</span>
                        </div>
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2 mb-2">
                            <span v-if="kpi.user.emp_id" class="px-3 py-1 rounded-full bg-blue-500/25 border border-blue-400/30 text-blue-100 text-xs font-mono font-bold">{{ kpi.user.emp_id }}</span>
                            <span v-if="kpi.template" class="px-3 py-1 rounded-full bg-white/10 border border-white/20 text-xs font-bold">{{ kpi.template.name }}</span>
                            <span v-if="kpi.on_leave" class="px-3 py-1 rounded-full bg-amber-400/20 border border-amber-300/30 text-amber-100 text-xs font-bold">On leave</span>
                        </div>
                        <h2 class="text-2xl sm:text-3xl font-black tracking-tight truncate">{{ kpi.user.name }}</h2>
                        <p class="text-sm text-blue-200 mt-1">{{ [kpi.user.designation, kpi.user.department].filter(Boolean).join(' · ') || '—' }}</p>
                    </div>
                    <div class="sm:text-right shrink-0">
                        <p class="text-xs uppercase tracking-wider text-blue-200 font-bold">{{ kpi.month_name }} KPI</p>
                        <p class="text-5xl font-black leading-none mt-1">{{ kpi.final ?? '--' }}</p>
                        <p class="text-sm text-blue-100 font-bold mt-2">{{ kpi.grade }}</p>
                    </div>
                </div>
            </div>

            <KpiBreakdown :kpi="kpi" />

            <!-- Manager review -->
            <form @submit.prevent="save" class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 space-y-4">
                <div>
                    <h3 class="font-extrabold text-gray-900">Manager review · {{ kpi.month_name }}</h3>
                    <p class="text-xs text-gray-500">
                        <template v-if="isRated">Rate each area from 1 (poor) to 5 (excellent); 3 is average. These ratings are this employee's performance score.</template>
                        <template v-else>Add a note for this month, or mark the employee as on leave (they will be listed last, without a rank).</template>
                    </p>
                </div>

                <div v-if="isRated" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-3">
                    <label v-for="f in template.fields" :key="f.key" class="block bg-slate-50 border border-slate-100 rounded-xl p-3">
                        <span class="text-xs font-bold text-gray-600 block min-h-[2rem]">{{ f.label }}</span>
                        <div class="flex gap-1 mt-2">
                            <button v-for="n in 5" :key="n" type="button" @click="form.ratings[f.key] = n"
                                :class="form.ratings[f.key] >= n ? 'bg-amber-400 text-white border-amber-400' : 'bg-white text-gray-400 border-gray-200'"
                                class="w-8 h-8 rounded-lg border text-sm font-black">{{ n }}</button>
                        </div>
                    </label>
                </div>

                <textarea v-model="form.note" rows="2" placeholder="Note shown on this employee's KPI (optional)" class="w-full rounded-xl border-gray-200 text-sm"></textarea>
                <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                    <input v-model="form.on_leave" type="checkbox" class="rounded border-gray-300" /> On leave this month
                </label>
                <div>
                    <button type="submit" :disabled="form.processing" class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 rounded-xl text-sm font-bold disabled:opacity-60">Save Review</button>
                </div>
            </form>

            <div v-if="template && !isRated" class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100"><h3 class="font-extrabold text-gray-900">Daily reports · {{ kpi.month_name }}</h3></div>
                <KpiReportList :reports="reports" :fields="template.fields" />
            </div>
        </div>
    </AdminLayout>
</template>

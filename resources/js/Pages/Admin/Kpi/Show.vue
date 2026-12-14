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
        <template #header>{{ kpi.user.name }}</template>

        <div class="space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <Link :href="route('kpi.index', { month })" class="text-sm text-gray-500 hover:text-gray-900">&larr; KPI Report</Link>
                <MonthNav :label="kpi.month_name" @prev="go(-1)" @next="go(1)" />
            </div>

            <!-- Employee profile -->
            <div class="card card-body flex flex-col sm:flex-row sm:items-center gap-4">
                <span class="avatar h-14 w-14 text-lg">
                    <img v-if="kpi.user.photo_url && !photoFailed" :src="kpi.user.photo_url" :alt="kpi.user.name" class="w-full h-full object-cover" @error="photoFailed = true" />
                    <span v-else>{{ kpi.user.name?.charAt(0)?.toUpperCase() }}</span>
                </span>
                <div class="min-w-0 flex-1">
                    <h1 class="page-title truncate">{{ kpi.user.name }}</h1>
                    <p class="page-subtitle">{{ [kpi.user.designation, kpi.user.department].filter(Boolean).join(' · ') || '—' }}</p>
                    <div class="flex flex-wrap items-center gap-1.5 mt-2">
                        <span v-if="kpi.user.emp_id" class="badge badge-gray font-mono">{{ kpi.user.emp_id }}</span>
                        <span v-if="kpi.template" class="badge badge-brand">{{ kpi.template.name }}</span>
                        <span v-if="kpi.on_leave" class="badge badge-sky">On leave</span>
                    </div>
                </div>
                <div class="sm:text-right shrink-0">
                    <p class="text-[13px] text-gray-500">{{ kpi.month_name }} KPI</p>
                    <p class="text-2xl font-semibold text-gray-900 tabular-nums mt-0.5">{{ kpi.final ?? '--' }}</p>
                    <p class="text-sm text-gray-600">{{ kpi.grade }}</p>
                </div>
            </div>

            <KpiBreakdown :kpi="kpi" />

            <!-- Manager review -->
            <form @submit.prevent="save" class="card">
                <div class="card-header">
                    <div>
                        <h3 class="section-title">Manager review · {{ kpi.month_name }}</h3>
                        <p class="text-xs text-gray-500">
                            <template v-if="isRated">Rate each area from 1 (poor) to 5 (excellent); 3 is average. These ratings are this employee's performance score.</template>
                            <template v-else>Add a note for this month, or mark the employee as on leave (they will be listed last, without a rank).</template>
                        </p>
                    </div>
                </div>
                <div class="card-body space-y-4">
                    <div v-if="isRated" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-3">
                        <label v-for="f in template.fields" :key="f.key" class="block rounded-md border border-gray-200 p-3">
                            <span class="text-[13px] font-medium text-gray-700 block min-h-[2rem]">{{ f.label }}</span>
                            <div class="flex gap-1 mt-2">
                                <button v-for="n in 5" :key="n" type="button" @click="form.ratings[f.key] = n"
                                    :class="form.ratings[f.key] >= n ? 'bg-brand-700 text-white border-brand-700' : 'bg-white text-gray-500 border-gray-300 hover:bg-gray-50'"
                                    class="w-8 h-8 rounded-md border text-sm font-medium tabular-nums">{{ n }}</button>
                            </div>
                        </label>
                    </div>

                    <div>
                        <label class="label">Note</label>
                        <textarea v-model="form.note" rows="2" placeholder="Note shown on this employee's KPI (optional)" class="textarea"></textarea>
                    </div>
                    <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                        <input v-model="form.on_leave" type="checkbox" class="rounded border-gray-300 text-brand-700 focus:ring-brand-600" /> On leave this month
                    </label>
                </div>
                <div class="card-footer">
                    <button type="submit" :disabled="form.processing" class="btn btn-primary">Save review</button>
                </div>
            </form>

            <div v-if="template && !isRated" class="card overflow-hidden">
                <div class="card-header"><h3 class="section-title">Daily reports · {{ kpi.month_name }}</h3></div>
                <KpiReportList :reports="reports" :fields="template.fields" />
            </div>
        </div>
    </AdminLayout>
</template>

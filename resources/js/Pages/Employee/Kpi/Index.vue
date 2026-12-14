<script setup>
import { computed } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import MonthNav from '@/Components/MonthNav.vue';
import KpiBreakdown from '@/Components/KpiBreakdown.vue';
import KpiReportList from '@/Components/KpiReportList.vue';
import { monthStep } from '@/utils/kpi';
import { swalConfirm } from '@/utils/swal';

const props = defineProps({
    kpi: { type: Object, required: true },
    template: { type: Object, default: null },
    reports: { type: Array, default: () => [] },
    month: { type: String, required: true },
    today: { type: String, required: true },
    minDate: { type: String, required: true },
});

const canReport = computed(() => props.template && props.template.input_mode === 'daily_report');

const blankData = () => Object.fromEntries((props.template?.fields || []).map((f) => [f.key, '']));
const form = useForm({ date: props.today, data: blankData() });

const save = () => form.post(route('my-kpi.reports.store'), {
    preserveScroll: true,
    onSuccess: () => form.reset('data'),
});

const editReport = (r) => {
    form.date = r.date;
    form.data = { ...blankData(), ...r.data };
    window.scrollTo({ top: 0, behavior: 'smooth' });
};

const deleteReport = async (r) => {
    if (await swalConfirm({ title: 'Delete report?', text: `Report for ${r.date} will be removed.`, confirmButtonText: 'Delete', danger: true })) {
        router.delete(route('my-kpi.reports.destroy', r.id), { preserveScroll: true });
    }
};

const go = (step) => router.get(route('my-kpi'), { month: monthStep(props.month, step) }, { preserveScroll: true });
</script>

<template>
    <AdminLayout>
        <template #header>My KPI</template>

        <div class="space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <MonthNav :label="kpi.month_name" @prev="go(-1)" @next="go(1)" />
            </div>

            <!-- Daily report entry -->
            <form v-if="canReport" @submit.prevent="save" class="card">
                <div class="card-header flex-wrap">
                    <div>
                        <h3 class="section-title">Daily work report · {{ template.name }}</h3>
                        <p class="text-xs text-gray-500">Submit once per day. Saving the same date again updates it. You can fill in up to 7 days back.</p>
                    </div>
                    <input v-model="form.date" type="date" :min="minDate" :max="today" required class="input w-auto" />
                </div>
                <div class="card-body">
                    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3">
                        <label v-for="f in template.fields" :key="f.key" class="block">
                            <span class="label">{{ f.label }}</span>
                            <input v-model="form.data[f.key]" type="number" min="0" step="any" class="input" />
                            <span v-if="form.errors['data.' + f.key]" class="field-error block">{{ form.errors['data.' + f.key] }}</span>
                        </label>
                    </div>
                    <p v-if="form.errors.date" class="field-error mt-2">{{ form.errors.date }}</p>
                </div>
                <div class="card-footer">
                    <button type="submit" :disabled="form.processing" class="btn btn-primary">Save report</button>
                </div>
            </form>

            <div v-else-if="template" class="notice notice-info">
                Your performance is rated monthly by your manager ({{ template.name }}). No daily report is needed.
            </div>

            <KpiBreakdown :kpi="kpi" />

            <div v-if="canReport" class="card overflow-hidden">
                <div class="card-header"><h3 class="section-title">My reports · {{ kpi.month_name }}</h3></div>
                <KpiReportList :reports="reports" :fields="template.fields" deletable :min-date="minDate" @edit="editReport" @delete="deleteReport" />
            </div>
        </div>
    </AdminLayout>
</template>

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
    if (await swalConfirm({ title: 'Delete report?', text: `Report for ${r.date} will be removed.`, confirmButtonText: 'Delete', confirmButtonColor: '#e11d48' })) {
        router.delete(route('my-kpi.reports.destroy', r.id), { preserveScroll: true });
    }
};

const go = (step) => router.get(route('my-kpi'), { month: monthStep(props.month, step) }, { preserveScroll: true });
</script>

<template>
    <AdminLayout>
        <template #header>
            <div class="flex flex-nowrap justify-between items-center gap-3 w-full">
                <span class="truncate">My KPI</span>
                <MonthNav :label="kpi.month_name" @prev="go(-1)" @next="go(1)" />
            </div>
        </template>

        <div class="space-y-6">
            <!-- Daily report entry -->
            <form v-if="canReport" @submit.prevent="save" class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
                <div class="flex flex-wrap items-end justify-between gap-3 mb-4">
                    <div>
                        <h3 class="font-extrabold text-gray-900">Daily work report · {{ template.name }}</h3>
                        <p class="text-xs text-gray-500">Submit once per day. Saving the same date again updates it. You can fill in up to 7 days back.</p>
                    </div>
                    <input v-model="form.date" type="date" :min="minDate" :max="today" required class="rounded-xl border-gray-200 text-sm" />
                </div>
                <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3">
                    <label v-for="f in template.fields" :key="f.key" class="block">
                        <span class="text-xs font-bold text-gray-600">{{ f.label }}</span>
                        <input v-model="form.data[f.key]" type="number" min="0" step="any" class="mt-1 w-full rounded-xl border-gray-200 text-sm" />
                        <span v-if="form.errors['data.' + f.key]" class="text-[11px] text-rose-600">{{ form.errors['data.' + f.key] }}</span>
                    </label>
                </div>
                <p v-if="form.errors.date" class="text-xs text-rose-600 mt-2">{{ form.errors.date }}</p>
                <button type="submit" :disabled="form.processing" class="mt-4 bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 rounded-xl text-sm font-bold disabled:opacity-60">Save Report</button>
            </form>

            <div v-else-if="template" class="bg-indigo-50 border border-indigo-100 rounded-2xl px-5 py-4 text-sm text-indigo-800">
                Your performance is rated monthly by your manager ({{ template.name }}). No daily report is needed.
            </div>

            <KpiBreakdown :kpi="kpi" />

            <div v-if="canReport" class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100"><h3 class="font-extrabold text-gray-900">My reports · {{ kpi.month_name }}</h3></div>
                <KpiReportList :reports="reports" :fields="template.fields" deletable :min-date="minDate" @edit="editReport" @delete="deleteReport" />
            </div>
        </div>
    </AdminLayout>
</template>

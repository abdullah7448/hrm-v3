<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const props = defineProps({
    rules: { type: Object, required: true },
    templates: { type: Array, default: () => [] },
});

const days = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

// Percent targets are stored as fractions (0.95); edit them as whole percents (95).
const toInput = (m) => (m.format === 'percent' ? +(m.target * 100).toFixed(2) : m.target);
const fromInput = (m, v) => (m.format === 'percent' ? Number(v) / 100 : Number(v));

const form = useForm({
    rules: {
        attendance: Object.fromEntries(Object.entries(props.rules.attendance).map(([k, m]) => [k, { ...m, target: toInput(m) }])),
        weights: { ...props.rules.weights },
        min_work_days: props.rules.min_work_days,
        grades: props.rules.grades.map((g) => ({ ...g })),
        weekly_off: [...(props.rules.weekly_off || [])],
        tasks: {
            share: props.rules.tasks?.share ?? 25,
            metrics: Object.fromEntries(Object.entries(props.rules.tasks?.metrics || {}).map(([k, m]) => [k, { ...m, target: toInput(m) }])),
        },
    },
    templates: props.templates.map((t) => ({
        id: t.id,
        name: t.name,
        metrics: t.metrics.map((m) => ({ ...m, target: toInput(m) })),
    })),
});

const pointsTotal = (metrics) => metrics.reduce((s, m) => s + Number(m.points || 0), 0);

const save = () => form
    .transform((data) => ({
        rules: {
            ...data.rules,
            attendance: Object.fromEntries(Object.entries(data.rules.attendance).map(([k, m]) => [k, { target: fromInput(m, m.target), points: Number(m.points) }])),
            tasks: {
                share: Number(data.rules.tasks.share),
                metrics: Object.fromEntries(Object.entries(data.rules.tasks.metrics).map(([k, m]) => [k, { target: fromInput(m, m.target), points: Number(m.points) }])),
            },
        },
        templates: data.templates.map((t) => ({
            id: t.id,
            metrics: t.metrics.map((m) => ({ target: fromInput(m, m.target), points: Number(m.points) })),
        })),
    }))
    .put(route('kpi.settings.update'), { preserveScroll: true });

const toggleDay = (d) => {
    const list = form.rules.weekly_off;
    const i = list.indexOf(d);
    i === -1 ? list.push(d) : list.splice(i, 1);
};
</script>

<template>
    <AdminLayout>
        <template #header>KPI Rules</template>

        <div class="space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <Link :href="route('kpi.index')" class="text-sm text-gray-500 hover:text-gray-900">&larr; KPI Report</Link>
                    <p class="page-subtitle mt-1">Each part is scored out of 100. A metric earns points in proportion to its target, capped at full points.</p>
                </div>
                <button type="button" @click="save" :disabled="form.processing" class="btn btn-primary">Save rules</button>
            </div>

            <div v-if="Object.keys(form.errors).length" class="notice notice-error">
                <p v-for="(e, k) in form.errors" :key="k">{{ e }}</p>
            </div>

            <!-- Final score & grades -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                <div class="card">
                    <div class="card-header"><h3 class="section-title">Final score</h3></div>
                    <div class="card-body space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <label class="block"><span class="label">Attendance weight %</span>
                                <input v-model.number="form.rules.weights.attendance" type="number" min="0" max="100" class="input" /></label>
                            <label class="block"><span class="label">Performance weight %</span>
                                <input v-model.number="form.rules.weights.performance" type="number" min="0" max="100" class="input" /></label>
                            <label class="block"><span class="label">Min. work data days</span>
                                <input v-model.number="form.rules.min_work_days" type="number" min="0" max="31" class="input" /></label>
                        </div>
                        <div>
                            <span class="label">Weekly off days</span>
                            <div class="flex flex-wrap gap-1.5">
                                <button v-for="(d, i) in days" :key="i" type="button" @click="toggleDay(i)"
                                    :class="form.rules.weekly_off.includes(i) ? 'bg-brand-700 text-white border-brand-700' : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50'"
                                    class="h-8 px-3 rounded-md border text-[13px] font-medium">{{ d }}</button>
                            </div>
                            <p class="hint">Not counted as scheduled days.</p>
                        </div>
                    </div>
                </div>
                <div class="card">
                    <div class="card-header"><h3 class="section-title">Grades</h3></div>
                    <div class="card-body">
                        <div v-for="(g, i) in form.rules.grades" :key="i" class="grid grid-cols-3 gap-3 mb-2 items-center">
                            <input v-model.number="g.min" type="number" min="0" max="100" class="input" />
                            <input v-model="g.label" type="text" class="input col-span-2" />
                        </div>
                        <p class="hint">Left: minimum score for the grade.</p>
                    </div>
                </div>
            </div>

            <!-- Attendance rules -->
            <div class="card overflow-hidden">
                <div class="card-header">
                    <h3 class="section-title">Attendance</h3>
                    <span class="text-xs font-medium tabular-nums" :class="pointsTotal(Object.values(form.rules.attendance)) === 100 ? 'text-emerald-700' : 'text-amber-700'">
                        Points total: {{ pointsTotal(Object.values(form.rules.attendance)) }} / 100
                    </span>
                </div>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead><tr><th>Metric</th><th class="w-40">Target</th><th class="w-32">Points</th></tr></thead>
                        <tbody>
                            <tr v-for="(m, k) in form.rules.attendance" :key="k">
                                <td>{{ m.label }}</td>
                                <td><div class="flex items-center gap-1"><input v-model="m.target" type="number" step="any" min="0" class="input h-8" /><span v-if="m.format === 'percent'" class="text-gray-400">%</span></div></td>
                                <td><input v-model="m.points" type="number" step="any" min="0" max="100" class="input h-8" /></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Tasks & work updates -->
            <div class="card overflow-hidden">
                <div class="card-header flex-wrap">
                    <div>
                        <h3 class="section-title">Tasks & work updates</h3>
                        <p class="text-xs text-gray-500">From assigned tasks, their review ratings and daily work updates. Metrics with no data are skipped.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-4">
                        <label class="flex items-center gap-2 text-[13px] text-gray-700">
                            Share of performance
                            <input v-model.number="form.rules.tasks.share" type="number" min="0" max="100" class="input h-8 w-20" />%
                        </label>
                        <span class="text-xs font-medium tabular-nums" :class="pointsTotal(Object.values(form.rules.tasks.metrics)) === 100 ? 'text-emerald-700' : 'text-amber-700'">
                            Points total: {{ pointsTotal(Object.values(form.rules.tasks.metrics)) }} / 100
                        </span>
                    </div>
                </div>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead><tr><th>Metric</th><th class="w-40">Target</th><th class="w-32">Points</th></tr></thead>
                        <tbody>
                            <tr v-for="(m, k) in form.rules.tasks.metrics" :key="k">
                                <td>{{ m.label }}</td>
                                <td><div class="flex items-center gap-1"><input v-model="m.target" type="number" step="any" min="0" class="input h-8" /><span v-if="m.format === 'percent'" class="text-gray-400">%</span></div></td>
                                <td><input v-model="m.points" type="number" step="any" min="0" max="100" class="input h-8" /></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Role templates -->
            <div v-for="t in form.templates" :key="t.id" class="card overflow-hidden">
                <div class="card-header">
                    <h3 class="section-title">{{ t.name }}</h3>
                    <span class="text-xs font-medium tabular-nums" :class="pointsTotal(t.metrics) === 100 ? 'text-emerald-700' : 'text-amber-700'">Points total: {{ pointsTotal(t.metrics) }} / 100</span>
                </div>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead><tr><th>Metric</th><th class="w-40">Target</th><th class="w-32">Points</th></tr></thead>
                        <tbody>
                            <tr v-for="(m, i) in t.metrics" :key="i">
                                <td>{{ m.label }}</td>
                                <td><div class="flex items-center gap-1"><input v-model="m.target" type="number" step="any" min="0" class="input h-8" /><span v-if="m.format === 'percent'" class="text-gray-400">%</span></div></td>
                                <td><input v-model="m.points" type="number" step="any" min="0" max="100" class="input h-8" /></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="flex justify-end">
                <button type="button" @click="save" :disabled="form.processing" class="btn btn-primary">Save rules</button>
            </div>
        </div>
    </AdminLayout>
</template>

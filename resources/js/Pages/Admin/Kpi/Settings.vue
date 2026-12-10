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
        <template #header>
            <div class="flex flex-nowrap justify-between items-center gap-3 w-full">
                <div class="flex items-center gap-3 min-w-0">
                    <Link :href="route('kpi.index')" class="text-sm text-blue-600 font-bold shrink-0">← KPI Report</Link>
                    <span class="truncate">KPI Rules</span>
                </div>
                <button type="button" @click="save" :disabled="form.processing" class="h-12 px-7 bg-blue-600 hover:bg-blue-700 text-white rounded-2xl text-base font-bold shadow-sm shrink-0 whitespace-nowrap disabled:opacity-60">Save Rules</button>
            </div>
        </template>

        <div class="space-y-6">
            <div v-if="Object.keys(form.errors).length" class="bg-rose-50 border border-rose-200 rounded-2xl px-5 py-3 text-sm text-rose-700">
                <p v-for="(e, k) in form.errors" :key="k">{{ e }}</p>
            </div>

            <p class="text-sm text-gray-500">Each part is scored out of 100. A metric earns points in proportion to its target, capped at full points.</p>

            <!-- Final score & grades -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 space-y-4">
                    <h3 class="font-extrabold text-gray-900">Final score</h3>
                    <div class="grid grid-cols-3 gap-3">
                        <label class="block"><span class="text-xs font-bold text-gray-600">Attendance weight %</span>
                            <input v-model.number="form.rules.weights.attendance" type="number" min="0" max="100" class="mt-1 w-full rounded-xl border-gray-200 text-sm" /></label>
                        <label class="block"><span class="text-xs font-bold text-gray-600">Performance weight %</span>
                            <input v-model.number="form.rules.weights.performance" type="number" min="0" max="100" class="mt-1 w-full rounded-xl border-gray-200 text-sm" /></label>
                        <label class="block"><span class="text-xs font-bold text-gray-600">Min. work data days</span>
                            <input v-model.number="form.rules.min_work_days" type="number" min="0" max="31" class="mt-1 w-full rounded-xl border-gray-200 text-sm" /></label>
                    </div>
                    <div>
                        <span class="text-xs font-bold text-gray-600">Weekly off days (not counted as scheduled)</span>
                        <div class="flex flex-wrap gap-2 mt-1">
                            <button v-for="(d, i) in days" :key="i" type="button" @click="toggleDay(i)"
                                :class="form.rules.weekly_off.includes(i) ? 'bg-blue-600 text-white border-blue-600' : 'bg-white text-gray-600 border-gray-200'"
                                class="px-3 py-1.5 rounded-lg border text-xs font-bold">{{ d }}</button>
                        </div>
                    </div>
                </div>
                <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
                    <h3 class="font-extrabold text-gray-900 mb-3">Grades</h3>
                    <div v-for="(g, i) in form.rules.grades" :key="i" class="grid grid-cols-3 gap-3 mb-2 items-center">
                        <input v-model.number="g.min" type="number" min="0" max="100" class="rounded-xl border-gray-200 text-sm" />
                        <input v-model="g.label" type="text" class="col-span-2 rounded-xl border-gray-200 text-sm" />
                    </div>
                    <p class="text-[11px] text-gray-400">Left: minimum score for the grade.</p>
                </div>
            </div>

            <!-- Attendance rules -->
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 flex justify-between">
                    <h3 class="font-extrabold text-gray-900">Attendance</h3>
                    <span class="text-xs font-bold" :class="pointsTotal(Object.values(form.rules.attendance)) === 100 ? 'text-emerald-600' : 'text-amber-600'">
                        Points total: {{ pointsTotal(Object.values(form.rules.attendance)) }} / 100
                    </span>
                </div>
                <table class="w-full text-sm">
                    <thead class="text-[11px] uppercase tracking-wider text-gray-400 bg-gray-50"><tr><th class="px-6 py-2 text-left">Metric</th><th class="px-3 py-2 w-40">Target</th><th class="px-6 py-2 w-32">Points</th></tr></thead>
                    <tbody class="divide-y divide-gray-50">
                        <tr v-for="(m, k) in form.rules.attendance" :key="k">
                            <td class="px-6 py-2.5 text-gray-700">{{ m.label }}</td>
                            <td class="px-3 py-2.5"><div class="flex items-center gap-1"><input v-model="m.target" type="number" step="any" min="0" class="w-full rounded-lg border-gray-200 text-sm" /><span v-if="m.format === 'percent'" class="text-gray-400">%</span></div></td>
                            <td class="px-6 py-2.5"><input v-model="m.points" type="number" step="any" min="0" max="100" class="w-full rounded-lg border-gray-200 text-sm" /></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Tasks & work updates -->
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 flex flex-wrap justify-between items-center gap-3">
                    <div>
                        <h3 class="font-extrabold text-gray-900">Tasks & work updates</h3>
                        <p class="text-xs text-gray-500">From admin-assigned tasks, their review ratings and daily work updates. Metrics with no data are skipped.</p>
                    </div>
                    <div class="flex items-center gap-4">
                        <label class="flex items-center gap-2 text-xs font-bold text-gray-600">
                            Share of performance
                            <input v-model.number="form.rules.tasks.share" type="number" min="0" max="100" class="w-20 rounded-lg border-gray-200 text-sm" />%
                        </label>
                        <span class="text-xs font-bold" :class="pointsTotal(Object.values(form.rules.tasks.metrics)) === 100 ? 'text-emerald-600' : 'text-amber-600'">
                            Points total: {{ pointsTotal(Object.values(form.rules.tasks.metrics)) }} / 100
                        </span>
                    </div>
                </div>
                <table class="w-full text-sm">
                    <thead class="text-[11px] uppercase tracking-wider text-gray-400 bg-gray-50"><tr><th class="px-6 py-2 text-left">Metric</th><th class="px-3 py-2 w-40">Target</th><th class="px-6 py-2 w-32">Points</th></tr></thead>
                    <tbody class="divide-y divide-gray-50">
                        <tr v-for="(m, k) in form.rules.tasks.metrics" :key="k">
                            <td class="px-6 py-2.5 text-gray-700">{{ m.label }}</td>
                            <td class="px-3 py-2.5"><div class="flex items-center gap-1"><input v-model="m.target" type="number" step="any" min="0" class="w-full rounded-lg border-gray-200 text-sm" /><span v-if="m.format === 'percent'" class="text-gray-400">%</span></div></td>
                            <td class="px-6 py-2.5"><input v-model="m.points" type="number" step="any" min="0" max="100" class="w-full rounded-lg border-gray-200 text-sm" /></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Role templates -->
            <div v-for="t in form.templates" :key="t.id" class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 flex justify-between">
                    <h3 class="font-extrabold text-gray-900">{{ t.name }}</h3>
                    <span class="text-xs font-bold" :class="pointsTotal(t.metrics) === 100 ? 'text-emerald-600' : 'text-amber-600'">Points total: {{ pointsTotal(t.metrics) }} / 100</span>
                </div>
                <table class="w-full text-sm">
                    <thead class="text-[11px] uppercase tracking-wider text-gray-400 bg-gray-50"><tr><th class="px-6 py-2 text-left">Metric</th><th class="px-3 py-2 w-40">Target</th><th class="px-6 py-2 w-32">Points</th></tr></thead>
                    <tbody class="divide-y divide-gray-50">
                        <tr v-for="(m, i) in t.metrics" :key="i">
                            <td class="px-6 py-2.5 text-gray-700">{{ m.label }}</td>
                            <td class="px-3 py-2.5"><div class="flex items-center gap-1"><input v-model="m.target" type="number" step="any" min="0" class="w-full rounded-lg border-gray-200 text-sm" /><span v-if="m.format === 'percent'" class="text-gray-400">%</span></div></td>
                            <td class="px-6 py-2.5"><input v-model="m.points" type="number" step="any" min="0" max="100" class="w-full rounded-lg border-gray-200 text-sm" /></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AdminLayout>
</template>

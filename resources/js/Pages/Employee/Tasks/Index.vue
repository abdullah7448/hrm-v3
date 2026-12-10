<script setup>
import { computed, reactive, ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import TaskKpiGrid from '@/Components/TaskKpiGrid.vue';

const props = defineProps({
    kpis: { type: Array, default: () => [] },
    tasks: { type: Array, default: () => [] },
    recentUpdates: { type: Array, default: () => [] },
    score: { type: Object, required: true },
    previousScore: { type: Number, default: null },
    month: { type: String, required: true },
    today: { type: String, required: true },
});

const tab = ref('tasks');

const changeMonth = (step) => {
    const [y, m] = props.month.split('-').map(Number);
    const d = new Date(y, m - 1 + step, 1);
    router.get(route('my-tasks'), { month: `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}` }, { preserveScroll: true });
};

const trend = computed(() => {
    if (props.score.total === null || props.previousScore === null) return null;
    return Math.round((props.score.total - props.previousScore) * 10) / 10;
});

const scoreColor = computed(() => {
    const t = props.score.total;
    if (t === null) return 'text-gray-400';
    if (t >= 90) return 'text-emerald-300';
    if (t >= 75) return 'text-blue-300';
    if (t >= 60) return 'text-amber-300';
    return 'text-rose-300';
});

// ---- Forms ----
const newTask = useForm({ title: '', description: '', due_date: '', priority: 'medium' });
const addTask = () => newTask.post(route('my-tasks.store'), { preserveScroll: true, onSuccess: () => newTask.reset() });

const dailyUpdate = useForm({ content: '' });
const postDaily = () => dailyUpdate.post(route('work-updates.store'), { preserveScroll: true, onSuccess: () => dailyUpdate.reset() });

const openPanel = reactive({}); // taskId -> 'progress' | 'submit' | null
const progressForms = reactive({});
const submitForms = reactive({});

const togglePanel = (task, kind) => {
    openPanel[task.id] = openPanel[task.id] === kind ? null : kind;
    if (!progressForms[task.id]) progressForms[task.id] = useForm({ content: '', progress: task.progress || 0 });
    if (!submitForms[task.id]) submitForms[task.id] = useForm({ submission_note: '', submission_link: '' });
};

const saveProgress = (task) =>
    progressForms[task.id].post(route('my-tasks.progress', task.id), {
        preserveScroll: true,
        onSuccess: () => { openPanel[task.id] = null; progressForms[task.id].reset('content'); },
    });

const submitTask = (task) =>
    submitForms[task.id].post(route('my-tasks.submit', task.id), {
        preserveScroll: true,
        onSuccess: () => { openPanel[task.id] = null; },
    });

const statusStyle = {
    pending: 'bg-gray-100 text-gray-600',
    in_progress: 'bg-blue-100 text-blue-700',
    submitted: 'bg-amber-100 text-amber-700',
    reviewed: 'bg-emerald-100 text-emerald-700',
};
const statusLabel = { pending: 'To do', in_progress: 'In progress', submitted: 'Awaiting review', reviewed: 'Reviewed' };
const priorityStyle = { low: 'text-gray-500', medium: 'text-amber-600', high: 'text-rose-600' };
</script>

<template>
    <AdminLayout>
        <template #header>My Tasks & Score</template>

        <div class="space-y-6">
            <!-- Score hero -->
            <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-blue-900 p-6 sm:p-7 text-white shadow-xl border border-indigo-800/40">
                <div class="pointer-events-none absolute -top-20 -right-16 w-64 h-64 rounded-full bg-blue-500/20 blur-3xl"></div>
                <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                    <div class="flex items-center gap-5">
                        <div class="text-center">
                            <div class="text-6xl font-black leading-none" :class="scoreColor">
                                {{ score.total === null ? '--' : Math.round(score.total) }}
                            </div>
                            <div class="text-[11px] text-blue-200 mt-1 uppercase tracking-wider font-bold">out of 100</div>
                        </div>
                        <div>
                            <p class="text-xs text-blue-200 font-bold uppercase tracking-wider">{{ score.month_name }} · Auto Score</p>
                            <h2 class="text-2xl font-black">{{ score.grade }}</h2>
                            <p v-if="trend !== null" class="text-xs mt-1" :class="trend >= 0 ? 'text-emerald-300' : 'text-rose-300'">
                                {{ trend >= 0 ? '▲' : '▼' }} {{ Math.abs(trend) }} vs last month
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 bg-white/10 border border-white/15 rounded-2xl p-2 self-start">
                        <button type="button" @click="changeMonth(-1)" class="px-3 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-sm font-bold">‹</button>
                        <span class="px-2 text-sm font-bold min-w-[8rem] text-center">{{ score.month_name }}</span>
                        <button type="button" @click="changeMonth(1)" class="px-3 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-sm font-bold">›</button>
                    </div>
                </div>

                <!-- Factor breakdown -->
                <div class="relative z-10 grid grid-cols-2 lg:grid-cols-4 gap-3 mt-6">
                    <div v-for="(f, key) in score.factors" :key="key" class="bg-white/10 border border-white/10 rounded-2xl p-4">
                        <div class="flex justify-between items-baseline">
                            <span class="text-xs font-bold text-blue-100">{{ f.label }}</span>
                            <span class="text-[10px] text-blue-300">weight {{ f.weight }}%</span>
                        </div>
                        <div class="text-2xl font-black mt-1">{{ f.percent === null ? '--' : f.percent + '%' }}</div>
                        <div class="h-1.5 bg-white/15 rounded-full mt-2 overflow-hidden">
                            <div class="h-full bg-emerald-400 rounded-full" :style="{ width: (f.percent || 0) + '%' }"></div>
                        </div>
                        <p class="text-[11px] text-blue-200 mt-2 leading-snug">{{ f.detail }}</p>
                    </div>
                </div>
            </div>

            <!-- My Task KPIs (generated from my own assigned tasks) -->
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
                <div class="mb-4">
                    <h3 class="font-extrabold text-gray-900">My Task KPIs · {{ score.month_name }}</h3>
                    <p class="text-xs text-gray-500">Generated automatically from the tasks assigned to you this month.</p>
                </div>
                <TaskKpiGrid :kpis="kpis" />
            </div>

            <!-- Tabs -->
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
                <div class="px-6 pt-4 border-b border-gray-100 bg-gray-50/70 flex flex-wrap gap-2">
                    <button v-for="t in [{ k: 'tasks', l: 'My Tasks' }, { k: 'updates', l: 'Daily Work Updates' }]" :key="t.k"
                        type="button" @click="tab = t.k"
                        :class="tab === t.k ? 'border-blue-600 text-blue-700 bg-white font-extrabold' : 'border-transparent text-gray-500 hover:text-gray-800 font-semibold'"
                        class="px-4 py-3 text-sm border-b-2 rounded-t-xl transition">
                        {{ t.l }}
                    </button>
                </div>

                <!-- TASKS -->
                <div v-if="tab === 'tasks'" class="p-6 space-y-5">
                    <form @submit.prevent="addTask" class="grid grid-cols-1 md:grid-cols-12 gap-3 bg-slate-50 border border-slate-100 rounded-2xl p-4">
                        <input v-model="newTask.title" type="text" placeholder="Add your own task…" required class="md:col-span-5 rounded-xl border-gray-200 text-sm" />
                        <input v-model="newTask.due_date" type="date" class="md:col-span-3 rounded-xl border-gray-200 text-sm" />
                        <select v-model="newTask.priority" class="md:col-span-2 rounded-xl border-gray-200 text-sm">
                            <option value="low">Low</option><option value="medium">Medium</option><option value="high">High</option>
                        </select>
                        <button type="submit" :disabled="newTask.processing" class="md:col-span-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-sm font-bold px-4 py-2.5 disabled:opacity-60">Add Task</button>
                        <p v-if="newTask.errors.title" class="md:col-span-12 text-xs text-rose-600">{{ newTask.errors.title }}</p>
                    </form>

                    <div v-if="!tasks.length" class="p-10 text-center bg-slate-50 rounded-2xl border border-dashed border-gray-300 text-sm text-gray-500">
                        No tasks yet. Add one above or wait for your manager to assign.
                    </div>

                    <div v-for="task in tasks" :key="task.id" class="border border-gray-200 rounded-2xl p-5 bg-white">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="font-extrabold text-gray-900">{{ task.title }}</h3>
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold" :class="statusStyle[task.status]">{{ statusLabel[task.status] }}</span>
                                    <span class="text-[11px] font-bold uppercase" :class="priorityStyle[task.priority]">{{ task.priority }}</span>
                                    <span v-if="task.source === 'assigned'" class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-600 text-[11px] font-bold">Assigned</span>
                                    <span v-if="task.is_overdue" class="px-2 py-0.5 rounded bg-rose-50 text-rose-600 text-[11px] font-bold">Overdue</span>
                                </div>
                                <p v-if="task.description" class="text-sm text-gray-600 mt-1">{{ task.description }}</p>
                                <p class="text-xs text-gray-400 mt-1">
                                    <span v-if="task.due_date">Due {{ task.due_date }}</span><span v-else>No due date</span>
                                    <span v-if="task.creator && task.source === 'assigned'"> · by {{ task.creator.name }}</span>
                                </p>
                            </div>
                            <div class="w-40 shrink-0">
                                <div class="flex justify-between text-[11px] text-gray-500 font-bold"><span>Progress</span><span>{{ task.progress }}%</span></div>
                                <div class="h-2 bg-gray-100 rounded-full mt-1 overflow-hidden"><div class="h-full bg-blue-500" :style="{ width: task.progress + '%' }"></div></div>
                            </div>
                        </div>

                        <!-- Review result -->
                        <div v-if="task.status === 'reviewed'" class="mt-3 text-xs bg-emerald-50 border border-emerald-100 rounded-xl p-3 text-emerald-800">
                            <strong>Rating: {{ task.rating }}/5</strong>
                            <span v-if="task.review_note"> — {{ task.review_note }}</span>
                        </div>
                        <div v-else-if="task.status === 'submitted'" class="mt-3 text-xs bg-amber-50 border border-amber-100 rounded-xl p-3 text-amber-800">
                            Submitted — waiting for review. {{ task.submission_note }}
                            <a v-if="task.submission_link" :href="task.submission_link" target="_blank" rel="noopener" class="underline font-bold ml-1">link</a>
                        </div>

                        <!-- Actions -->
                        <div v-if="task.status === 'pending' || task.status === 'in_progress'" class="mt-4 flex gap-2">
                            <button type="button" @click="togglePanel(task, 'progress')" class="px-3 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 rounded-lg text-xs font-bold">Update Progress</button>
                            <button type="button" @click="togglePanel(task, 'submit')" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-bold">Submit Task</button>
                        </div>

                        <form v-if="openPanel[task.id] === 'progress'" @submit.prevent="saveProgress(task)" class="mt-3 space-y-2 bg-slate-50 border border-slate-100 rounded-xl p-3">
                            <div class="flex items-center gap-3">
                                <input v-model.number="progressForms[task.id].progress" type="range" min="0" max="99" class="flex-1" />
                                <span class="text-sm font-bold w-12 text-right">{{ progressForms[task.id].progress }}%</span>
                            </div>
                            <textarea v-model="progressForms[task.id].content" rows="2" required placeholder="What did you work on?" class="w-full rounded-xl border-gray-200 text-sm"></textarea>
                            <button type="submit" :disabled="progressForms[task.id].processing" class="bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-bold px-4 py-2 disabled:opacity-60">Save Update</button>
                        </form>

                        <form v-if="openPanel[task.id] === 'submit'" @submit.prevent="submitTask(task)" class="mt-3 space-y-2 bg-slate-50 border border-slate-100 rounded-xl p-3">
                            <textarea v-model="submitForms[task.id].submission_note" rows="3" required placeholder="Describe what you completed…" class="w-full rounded-xl border-gray-200 text-sm"></textarea>
                            <input v-model="submitForms[task.id].submission_link" type="url" placeholder="Link to work (optional)" class="w-full rounded-xl border-gray-200 text-sm" />
                            <p v-if="submitForms[task.id].errors.submission_link" class="text-xs text-rose-600">{{ submitForms[task.id].errors.submission_link }}</p>
                            <button type="submit" :disabled="submitForms[task.id].processing" class="bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-bold px-4 py-2 disabled:opacity-60">Confirm Submit</button>
                        </form>
                    </div>
                </div>

                <!-- DAILY UPDATES -->
                <div v-if="tab === 'updates'" class="p-6 space-y-5">
                    <form @submit.prevent="postDaily" class="space-y-2">
                        <textarea v-model="dailyUpdate.content" rows="3" required placeholder="What did you work on today?" class="w-full rounded-xl border-gray-200 text-sm"></textarea>
                        <button type="submit" :disabled="dailyUpdate.processing" class="bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-sm font-bold px-5 py-2.5 disabled:opacity-60">Post Today's Update</button>
                    </form>

                    <div v-if="!recentUpdates.length" class="p-8 text-center text-sm text-gray-500 bg-slate-50 rounded-2xl border border-dashed border-gray-300">No updates yet.</div>
                    <ul v-else class="divide-y divide-gray-100">
                        <li v-for="u in recentUpdates" :key="u.id" class="py-3">
                            <div class="flex items-center gap-2 text-xs text-gray-400">
                                <span class="font-bold text-gray-600">{{ u.date }}</span>
                                <span v-if="u.task" class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-600 font-bold">{{ u.task.title }}</span>
                                <span v-if="u.progress !== null">{{ u.progress }}%</span>
                            </div>
                            <p class="text-sm text-gray-800 mt-1 whitespace-pre-line">{{ u.content }}</p>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>

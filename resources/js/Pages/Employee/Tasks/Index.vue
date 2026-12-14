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

const statusLabel = { pending: 'To do', in_progress: 'In progress', submitted: 'Awaiting review', reviewed: 'Reviewed' };
const priorityStyle = { low: 'text-gray-500', medium: 'text-amber-600', high: 'text-rose-600' };
</script>

<template>
    <AdminLayout>
        <template #header>My Tasks & Score</template>

        <div class="space-y-5">
            <!-- Month + score summary -->
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="page-subtitle">{{ score.month_name }} · auto score</p>
                <div class="inline-flex items-center h-9 rounded-md border border-gray-300 bg-white shadow-xs overflow-hidden">
                    <button type="button" @click="changeMonth(-1)" title="Previous month" aria-label="Previous month" class="h-full w-9 flex items-center justify-center text-gray-500 hover:bg-gray-50 hover:text-gray-900">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
                    </button>
                    <span class="h-full px-3 flex items-center justify-center border-x border-gray-200 min-w-[8rem] text-sm font-medium text-gray-900">{{ score.month_name }}</span>
                    <button type="button" @click="changeMonth(1)" title="Next month" aria-label="Next month" class="h-full w-9 flex items-center justify-center text-gray-500 hover:bg-gray-50 hover:text-gray-900">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" /></svg>
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-2 lg:grid-cols-5 gap-3">
                <div class="stat col-span-2 lg:col-span-1">
                    <p class="stat-label">Score</p>
                    <p class="stat-value">
                        {{ score.total === null ? '--' : Math.round(score.total) }}<span class="text-sm font-normal text-gray-500"> / 100</span>
                    </p>
                    <p class="stat-meta">
                        <span class="font-medium text-gray-700">{{ score.grade }}</span>
                        <span v-if="trend !== null" :class="trend >= 0 ? 'text-emerald-700' : 'text-red-600'"> · {{ trend >= 0 ? '+' : '−' }}{{ Math.abs(trend) }} vs last month</span>
                    </p>
                </div>
                <!-- Factor breakdown -->
                <div v-for="(f, key) in score.factors" :key="key" class="stat">
                    <div class="flex justify-between items-baseline gap-2">
                        <span class="stat-label">{{ f.label }}</span>
                        <span class="text-xs text-gray-400">{{ f.weight }}%</span>
                    </div>
                    <p class="stat-value">{{ f.percent === null ? '--' : f.percent + '%' }}</p>
                    <div class="h-1 bg-gray-100 rounded-full mt-2 overflow-hidden">
                        <div class="h-full bg-brand-600 rounded-full" :style="{ width: (f.percent || 0) + '%' }"></div>
                    </div>
                    <p class="stat-meta mt-1.5 leading-snug">{{ f.detail }}</p>
                </div>
            </div>

            <!-- My Task KPIs (generated from my own assigned tasks) -->
            <div class="card">
                <div class="card-header">
                    <div>
                        <h3 class="section-title">My task KPIs · {{ score.month_name }}</h3>
                        <p class="text-xs text-gray-500">Generated automatically from the tasks assigned to you this month.</p>
                    </div>
                </div>
                <div class="card-body">
                    <TaskKpiGrid :kpis="kpis" />
                </div>
            </div>

            <!-- Tabs -->
            <div class="card">
                <div class="tabs px-3">
                    <button v-for="t in [{ k: 'tasks', l: 'My tasks' }, { k: 'updates', l: 'Daily work updates' }]" :key="t.k"
                        type="button" @click="tab = t.k"
                        :class="tab === t.k ? 'tab-active' : ''"
                        class="tab">
                        {{ t.l }}
                    </button>
                </div>

                <!-- TASKS -->
                <div v-if="tab === 'tasks'" class="card-body space-y-4">
                    <form @submit.prevent="addTask" class="grid grid-cols-1 md:grid-cols-12 gap-2">
                        <input v-model="newTask.title" type="text" placeholder="Add your own task…" required class="input md:col-span-5" />
                        <input v-model="newTask.due_date" type="date" class="input md:col-span-3" />
                        <select v-model="newTask.priority" class="select md:col-span-2">
                            <option value="low">Low</option><option value="medium">Medium</option><option value="high">High</option>
                        </select>
                        <button type="submit" :disabled="newTask.processing" class="btn btn-primary md:col-span-2">Add task</button>
                        <p v-if="newTask.errors.title" class="md:col-span-12 field-error">{{ newTask.errors.title }}</p>
                    </form>

                    <div v-if="!tasks.length" class="empty rounded-md border border-dashed border-gray-300">
                        No tasks yet. Add one above or wait for your manager to assign.
                    </div>

                    <div v-for="task in tasks" :key="task.id" class="rounded-md border border-gray-200 p-4">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-sm font-medium text-gray-900">{{ task.title }}</h3>
                                    <span class="badge" :class="{ pending: 'badge-gray', in_progress: 'badge-sky', submitted: 'badge-yellow', reviewed: 'badge-green' }[task.status]">{{ statusLabel[task.status] }}</span>
                                    <span class="text-xs capitalize" :class="priorityStyle[task.priority]">{{ task.priority }} priority</span>
                                    <span v-if="task.source === 'assigned'" class="badge badge-brand">Assigned</span>
                                    <span v-if="task.is_overdue" class="badge badge-red">Overdue</span>
                                </div>
                                <p v-if="task.description" class="text-sm text-gray-600 mt-1">{{ task.description }}</p>
                                <p class="text-xs text-gray-500 mt-1">
                                    <span v-if="task.due_date">Due {{ task.due_date }}</span><span v-else>No due date</span>
                                    <span v-if="task.creator && task.source === 'assigned'"> · by {{ task.creator.name }}</span>
                                </p>
                            </div>
                            <div class="w-40 shrink-0">
                                <div class="flex justify-between text-xs text-gray-500"><span>Progress</span><span class="tabular-nums">{{ task.progress }}%</span></div>
                                <div class="h-1.5 bg-gray-100 rounded-full mt-1 overflow-hidden"><div class="h-full bg-brand-600" :style="{ width: task.progress + '%' }"></div></div>
                            </div>
                        </div>

                        <!-- Review result -->
                        <div v-if="task.status === 'reviewed'" class="notice mt-3 border-emerald-200 bg-emerald-50 text-emerald-900 text-[13px]">
                            <span class="font-medium">Rating: {{ task.rating }}/5</span>
                            <span v-if="task.review_note"> — {{ task.review_note }}</span>
                        </div>
                        <div v-else-if="task.status === 'submitted'" class="notice notice-warn mt-3 text-[13px]">
                            Submitted, waiting for review. {{ task.submission_note }}
                            <a v-if="task.submission_link" :href="task.submission_link" target="_blank" rel="noopener" class="underline font-medium ml-1">link</a>
                        </div>

                        <!-- Actions -->
                        <div v-if="task.status === 'pending' || task.status === 'in_progress'" class="mt-3 flex gap-2">
                            <button type="button" @click="togglePanel(task, 'progress')" class="btn btn-secondary btn-sm">Update progress</button>
                            <button type="button" @click="togglePanel(task, 'submit')" class="btn btn-primary btn-sm">Submit task</button>
                        </div>

                        <form v-if="openPanel[task.id] === 'progress'" @submit.prevent="saveProgress(task)" class="mt-3 space-y-2 rounded-md border border-gray-200 bg-gray-50 p-3">
                            <div class="flex items-center gap-3">
                                <input v-model.number="progressForms[task.id].progress" type="range" min="0" max="99" class="flex-1 accent-brand-700" />
                                <span class="text-sm font-medium w-12 text-right tabular-nums">{{ progressForms[task.id].progress }}%</span>
                            </div>
                            <textarea v-model="progressForms[task.id].content" rows="2" required placeholder="What did you work on?" class="textarea"></textarea>
                            <div class="flex justify-end">
                                <button type="submit" :disabled="progressForms[task.id].processing" class="btn btn-primary btn-sm">Save update</button>
                            </div>
                        </form>

                        <form v-if="openPanel[task.id] === 'submit'" @submit.prevent="submitTask(task)" class="mt-3 space-y-2 rounded-md border border-gray-200 bg-gray-50 p-3">
                            <textarea v-model="submitForms[task.id].submission_note" rows="3" required placeholder="Describe what you completed…" class="textarea"></textarea>
                            <input v-model="submitForms[task.id].submission_link" type="url" placeholder="Link to work (optional)" class="input" />
                            <p v-if="submitForms[task.id].errors.submission_link" class="field-error">{{ submitForms[task.id].errors.submission_link }}</p>
                            <div class="flex justify-end">
                                <button type="submit" :disabled="submitForms[task.id].processing" class="btn btn-primary btn-sm">Confirm submit</button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- DAILY UPDATES -->
                <div v-if="tab === 'updates'" class="card-body space-y-4">
                    <form @submit.prevent="postDaily" class="space-y-2">
                        <textarea v-model="dailyUpdate.content" rows="3" required placeholder="What did you work on today?" class="textarea"></textarea>
                        <div class="flex justify-end">
                            <button type="submit" :disabled="dailyUpdate.processing" class="btn btn-primary">Post today's update</button>
                        </div>
                    </form>

                    <div v-if="!recentUpdates.length" class="empty rounded-md border border-dashed border-gray-300">No updates yet.</div>
                    <ul v-else class="divide-y divide-gray-100">
                        <li v-for="u in recentUpdates" :key="u.id" class="py-3">
                            <div class="flex flex-wrap items-center gap-2 text-xs text-gray-500">
                                <span class="font-medium text-gray-700">{{ u.date }}</span>
                                <span v-if="u.task" class="badge badge-gray">{{ u.task.title }}</span>
                                <span v-if="u.progress !== null" class="tabular-nums">{{ u.progress }}%</span>
                            </div>
                            <p class="text-sm text-gray-800 mt-1 whitespace-pre-line">{{ u.content }}</p>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>

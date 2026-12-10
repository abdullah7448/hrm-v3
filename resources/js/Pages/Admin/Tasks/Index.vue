<script setup>
import { reactive, ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { swalConfirm } from '@/utils/swal';

const props = defineProps({
    tasks: { type: Array, default: () => [] },
    employees: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
});

const showForm = ref(false);
const form = useForm({ assigned_to: '', title: '', description: '', due_date: '', priority: 'medium' });
const assign = () => form.post(route('tasks.store'), {
    preserveScroll: true,
    onSuccess: () => { form.reset(); showForm.value = false; },
});

const filter = reactive({ employee: props.filters.employee || '', status: props.filters.status || '' });
const applyFilter = () => router.get(route('tasks.index'), Object.fromEntries(Object.entries(filter).filter(([, v]) => v)), { preserveState: true, preserveScroll: true });

const reviewForms = reactive({});
const reviewOpen = ref(null);
const openReview = (task) => {
    reviewOpen.value = reviewOpen.value === task.id ? null : task.id;
    if (!reviewForms[task.id]) reviewForms[task.id] = useForm({ rating: task.rating || 5, review_note: task.review_note || '' });
};
const saveReview = (task) => reviewForms[task.id].post(route('tasks.review', task.id), {
    preserveScroll: true,
    onSuccess: () => { reviewOpen.value = null; },
});

const removeTask = async (task) => {
    const ok = await swalConfirm({ title: 'Delete task?', text: `"${task.title}" will be removed.`, confirmButtonText: 'Delete', confirmButtonColor: '#e11d48' });
    if (ok) router.delete(route('tasks.destroy', task.id), { preserveScroll: true });
};

const statusStyle = {
    pending: 'bg-gray-100 text-gray-600',
    in_progress: 'bg-blue-100 text-blue-700',
    submitted: 'bg-amber-100 text-amber-700',
    reviewed: 'bg-emerald-100 text-emerald-700',
};
const statusLabel = { pending: 'To do', in_progress: 'In progress', submitted: 'Awaiting review', reviewed: 'Reviewed' };
</script>

<template>
    <AdminLayout>
        <template #header>
            <div class="flex flex-nowrap justify-between items-center gap-3 w-full">
                <span class="truncate">Tasks</span>
                <button type="button" @click="showForm = !showForm" class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 rounded-xl text-sm font-bold shadow-sm shrink-0 whitespace-nowrap">
                    {{ showForm ? 'Close' : '+ Assign Task' }}
                </button>
            </div>
        </template>

        <div class="space-y-6">
            <form v-if="showForm" @submit.prevent="assign" class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 grid grid-cols-1 md:grid-cols-12 gap-3">
                <select v-model="form.assigned_to" required class="md:col-span-4 rounded-xl border-gray-200 text-sm">
                    <option value="" disabled>Select employee…</option>
                    <option v-for="e in employees" :key="e.id" :value="e.id">{{ e.name }}<template v-if="e.emp_id"> ({{ e.emp_id }})</template></option>
                </select>
                <input v-model="form.title" type="text" required placeholder="Task title" class="md:col-span-8 rounded-xl border-gray-200 text-sm" />
                <textarea v-model="form.description" rows="2" placeholder="Details (optional)" class="md:col-span-12 rounded-xl border-gray-200 text-sm"></textarea>
                <input v-model="form.due_date" type="date" class="md:col-span-4 rounded-xl border-gray-200 text-sm" />
                <select v-model="form.priority" class="md:col-span-4 rounded-xl border-gray-200 text-sm">
                    <option value="low">Low priority</option><option value="medium">Medium priority</option><option value="high">High priority</option>
                </select>
                <button type="submit" :disabled="form.processing" class="md:col-span-4 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-sm font-bold px-4 py-2.5 disabled:opacity-60">Assign</button>
                <p v-for="(err, k) in form.errors" :key="k" class="md:col-span-12 text-xs text-rose-600">{{ err }}</p>
            </form>

            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4 flex flex-wrap gap-3">
                <select v-model="filter.employee" @change="applyFilter" class="rounded-xl border-gray-200 text-sm">
                    <option value="">All employees</option>
                    <option v-for="e in employees" :key="e.id" :value="e.id">{{ e.name }}</option>
                </select>
                <select v-model="filter.status" @change="applyFilter" class="rounded-xl border-gray-200 text-sm">
                    <option value="">All statuses</option>
                    <option v-for="(l, k) in statusLabel" :key="k" :value="k">{{ l }}</option>
                </select>
            </div>

            <div v-if="!tasks.length" class="p-10 text-center bg-slate-50 rounded-2xl border border-dashed border-gray-300 text-sm text-gray-500">No tasks found.</div>

            <div v-for="task in tasks" :key="task.id" class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="font-extrabold text-gray-900">{{ task.title }}</h3>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold" :class="statusStyle[task.status]">{{ statusLabel[task.status] }}</span>
                            <span v-if="task.is_overdue" class="px-2 py-0.5 rounded bg-rose-50 text-rose-600 text-[11px] font-bold">Overdue</span>
                            <span v-if="task.source === 'self'" class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 text-[11px] font-bold">Self-added</span>
                        </div>
                        <p class="text-xs text-gray-500 mt-1">
                            <strong class="text-gray-700">{{ task.assignee?.name }}</strong>
                            · <span v-if="task.due_date">Due {{ task.due_date }}</span><span v-else>No due date</span>
                            · {{ task.progress }}% · {{ task.priority }} priority
                        </p>
                        <p v-if="task.description" class="text-sm text-gray-600 mt-1">{{ task.description }}</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <button v-if="task.status === 'submitted' || task.status === 'reviewed'" type="button" @click="openReview(task)" class="px-3 py-1.5 bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200 rounded-lg text-xs font-bold">
                            {{ task.status === 'reviewed' ? 'Edit Review' : 'Review' }}
                        </button>
                        <button type="button" @click="removeTask(task)" class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 rounded-lg text-xs font-bold">Delete</button>
                    </div>
                </div>

                <div v-if="task.submission_note" class="mt-3 text-xs bg-slate-50 border border-slate-100 rounded-xl p-3 text-gray-700">
                    <strong>Submission:</strong> {{ task.submission_note }}
                    <a v-if="task.submission_link" :href="task.submission_link" target="_blank" rel="noopener" class="underline font-bold ml-1 text-blue-600">link</a>
                </div>

                <form v-if="reviewOpen === task.id" @submit.prevent="saveReview(task)" class="mt-3 grid grid-cols-1 md:grid-cols-12 gap-3 bg-slate-50 border border-slate-100 rounded-xl p-3">
                    <select v-model.number="reviewForms[task.id].rating" class="md:col-span-3 rounded-xl border-gray-200 text-sm">
                        <option v-for="n in [5, 4, 3, 2, 1]" :key="n" :value="n">{{ n }} / 5</option>
                    </select>
                    <input v-model="reviewForms[task.id].review_note" type="text" placeholder="Feedback (optional)" class="md:col-span-6 rounded-xl border-gray-200 text-sm" />
                    <button type="submit" :disabled="reviewForms[task.id].processing" class="md:col-span-3 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-sm font-bold px-4 py-2 disabled:opacity-60">Save Review</button>
                </form>
            </div>
        </div>
    </AdminLayout>
</template>

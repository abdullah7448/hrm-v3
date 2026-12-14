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
    const ok = await swalConfirm({ title: 'Delete task?', text: `"${task.title}" will be removed.`, confirmButtonText: 'Delete', danger: true });
    if (ok) router.delete(route('tasks.destroy', task.id), { preserveScroll: true });
};

const statusLabel = { pending: 'To do', in_progress: 'In progress', submitted: 'Awaiting review', reviewed: 'Reviewed' };
</script>

<template>
    <AdminLayout>
        <template #header>Tasks</template>

        <div class="space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap gap-2">
                    <select v-model="filter.employee" @change="applyFilter" class="select w-auto min-w-[11rem]">
                        <option value="">All employees</option>
                        <option v-for="e in employees" :key="e.id" :value="e.id">{{ e.name }}</option>
                    </select>
                    <select v-model="filter.status" @change="applyFilter" class="select w-auto min-w-[10rem]">
                        <option value="">All statuses</option>
                        <option v-for="(l, k) in statusLabel" :key="k" :value="k">{{ l }}</option>
                    </select>
                </div>
                <button type="button" @click="showForm = !showForm" :class="showForm ? 'btn-secondary' : 'btn-primary'" class="btn">
                    {{ showForm ? 'Close' : 'Assign task' }}
                </button>
            </div>

            <form v-if="showForm" @submit.prevent="assign" class="card">
                <div class="card-header"><h3 class="section-title">Assign task</h3></div>
                <div class="card-body grid grid-cols-1 md:grid-cols-12 gap-3">
                    <div class="md:col-span-4">
                        <label class="label">Employee</label>
                        <select v-model="form.assigned_to" required class="select">
                            <option value="" disabled>Select employee…</option>
                            <option v-for="e in employees" :key="e.id" :value="e.id">{{ e.name }}<template v-if="e.emp_id"> ({{ e.emp_id }})</template></option>
                        </select>
                    </div>
                    <div class="md:col-span-8">
                        <label class="label">Title</label>
                        <input v-model="form.title" type="text" required placeholder="Task title" class="input" />
                    </div>
                    <div class="md:col-span-12">
                        <label class="label">Details</label>
                        <textarea v-model="form.description" rows="2" placeholder="Details (optional)" class="textarea"></textarea>
                    </div>
                    <div class="md:col-span-4">
                        <label class="label">Due date</label>
                        <input v-model="form.due_date" type="date" class="input" />
                    </div>
                    <div class="md:col-span-4">
                        <label class="label">Priority</label>
                        <select v-model="form.priority" class="select">
                            <option value="low">Low priority</option><option value="medium">Medium priority</option><option value="high">High priority</option>
                        </select>
                    </div>
                    <p v-for="(err, k) in form.errors" :key="k" class="md:col-span-12 field-error">{{ err }}</p>
                </div>
                <div class="card-footer">
                    <button type="button" @click="showForm = false" class="btn btn-secondary">Cancel</button>
                    <button type="submit" :disabled="form.processing" class="btn btn-primary">Assign</button>
                </div>
            </form>

            <div v-if="!tasks.length" class="card empty">No tasks found.</div>

            <div v-else class="card divide-y divide-gray-200">
                <div v-for="task in tasks" :key="task.id" class="px-5 py-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-sm font-medium text-gray-900">{{ task.title }}</h3>
                                <span class="badge" :class="{ pending: 'badge-gray', in_progress: 'badge-sky', submitted: 'badge-yellow', reviewed: 'badge-green' }[task.status]">{{ statusLabel[task.status] }}</span>
                                <span v-if="task.is_overdue" class="badge badge-red">Overdue</span>
                                <span v-if="task.source === 'self'" class="badge badge-gray">Self-added</span>
                            </div>
                            <p class="text-xs text-gray-500 mt-1">
                                <span class="font-medium text-gray-700">{{ task.assignee?.name }}</span>
                                · <span v-if="task.due_date">Due {{ task.due_date }}</span><span v-else>No due date</span>
                                · {{ task.progress }}% · {{ task.priority }} priority
                            </p>
                            <p v-if="task.description" class="text-sm text-gray-600 mt-1">{{ task.description }}</p>
                        </div>
                        <div class="flex items-center gap-1">
                            <button v-if="task.status === 'submitted' || task.status === 'reviewed'" type="button" @click="openReview(task)" class="btn btn-secondary btn-sm">
                                {{ task.status === 'reviewed' ? 'Edit review' : 'Review' }}
                            </button>
                            <button type="button" @click="removeTask(task)" class="btn btn-danger-ghost btn-sm">Delete</button>
                        </div>
                    </div>

                    <div v-if="task.submission_note" class="mt-3 text-[13px] bg-gray-50 border border-gray-200 rounded-md px-3 py-2 text-gray-700">
                        <span class="font-medium">Submission:</span> {{ task.submission_note }}
                        <a v-if="task.submission_link" :href="task.submission_link" target="_blank" rel="noopener" class="ml-1 font-medium text-brand-700 hover:underline">link</a>
                    </div>

                    <form v-if="reviewOpen === task.id" @submit.prevent="saveReview(task)" class="mt-3 grid grid-cols-1 md:grid-cols-12 gap-2 rounded-md border border-gray-200 bg-gray-50 p-3">
                        <select v-model.number="reviewForms[task.id].rating" class="select md:col-span-3">
                            <option v-for="n in [5, 4, 3, 2, 1]" :key="n" :value="n">{{ n }} / 5</option>
                        </select>
                        <input v-model="reviewForms[task.id].review_note" type="text" placeholder="Feedback (optional)" class="input md:col-span-6" />
                        <button type="submit" :disabled="reviewForms[task.id].processing" class="btn btn-primary md:col-span-3">Save review</button>
                    </form>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>

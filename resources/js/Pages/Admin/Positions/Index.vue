<template>
    <AdminLayout>
        <template #header>
            Positions
        </template>

        <div class="space-y-5">
            <!-- Application links -->
            <div class="card">
                <div class="card-header">
                    <div>
                        <h2 class="section-title">Application links</h2>
                        <p class="mt-0.5 text-xs text-gray-500">Share these URLs with candidates. Leads are tracked by link in Applications.</p>
                    </div>
                </div>

                <!-- General company link -->
                <div class="flex flex-col gap-3 border-b border-gray-200 px-5 py-4 md:flex-row md:items-center md:justify-between">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-sm font-medium text-gray-900">General link</span>
                            <span class="badge badge-gray">Direct</span>
                        </div>
                        <p class="mt-0.5 text-xs text-gray-500">Company-wide link. Leads appear as Direct in Applications.</p>
                    </div>
                    <div class="flex w-full items-center gap-2 md:w-auto">
                        <input type="text" readonly :value="applyUrl" class="input font-mono text-xs md:w-80" />
                        <button type="button" @click="copyLink(applyUrl, 'general')" class="btn btn-secondary shrink-0">
                            <span v-if="copiedKey === 'general'" class="text-emerald-700">Copied</span>
                            <span v-else>Copy link</span>
                        </button>
                    </div>
                </div>

                <!-- Per-person links -->
                <div class="px-5 py-4 space-y-4">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-sm font-medium text-gray-900">Per-person links</span>
                            <span class="text-xs text-gray-500 tabular-nums">{{ referralLinks.length }}</span>
                        </div>
                        <p class="mt-0.5 text-xs text-gray-500">
                            A unique URL for each manager, GM or HR person. Leads from their link are tracked under their name in Applications.
                        </p>
                    </div>

                    <!-- Create link form -->
                    <form @submit.prevent="submitReferralLink" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end rounded-md border border-gray-200 bg-gray-50/60 p-4">
                        <div class="md:col-span-3">
                            <label class="label">Staff member <span class="font-normal text-gray-400">(optional)</span></label>
                            <select
                                v-model="refForm.user_id"
                                @change="onSelectStaff"
                                class="select"
                            >
                                <option value="">Custom person</option>
                                <option v-for="staff in staffList" :key="staff.id" :value="staff.id">
                                    {{ staff.name }}{{ staff.designation ? ` (${staff.designation})` : '' }}
                                </option>
                            </select>
                        </div>

                        <div class="md:col-span-4">
                            <label class="label">Person name <span class="text-red-500">*</span></label>
                            <input
                                v-model="refForm.person_name"
                                type="text"
                                required
                                placeholder="e.g. Manager Saddam"
                                class="input"
                            />
                            <p v-if="refForm.errors.person_name" class="field-error">{{ refForm.errors.person_name }}</p>
                        </div>

                        <div class="md:col-span-3">
                            <label class="label">Role <span class="font-normal text-gray-400">(optional)</span></label>
                            <input
                                v-model="refForm.role_label"
                                type="text"
                                placeholder="e.g. Manager, GM, HR"
                                class="input"
                            />
                        </div>

                        <div class="md:col-span-2">
                            <button
                                type="submit"
                                :disabled="refForm.processing"
                                class="btn btn-secondary w-full"
                            >
                                {{ refForm.processing ? 'Generating...' : 'Generate link' }}
                            </button>
                        </div>
                    </form>

                    <!-- Generated links -->
                    <div v-if="referralLinks.length" class="table-wrap rounded-md border border-gray-200">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Person</th>
                                    <th>Application URL</th>
                                    <th>Leads</th>
                                    <th>Status</th>
                                    <th class="text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="link in referralLinks" :key="link.id">
                                    <td class="whitespace-nowrap">
                                        <div class="cell-primary">{{ link.person_name }}</div>
                                        <div class="mt-0.5 flex items-center gap-1.5">
                                            <span v-if="link.role_label" class="badge badge-gray">{{ link.role_label }}</span>
                                            <span class="cell-secondary font-mono">/{{ link.slug }}</span>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="flex max-w-lg items-center gap-2">
                                            <input
                                                type="text"
                                                readonly
                                                :value="link.url"
                                                class="input h-8 min-w-[12rem] font-mono text-xs"
                                            />
                                            <button
                                                type="button"
                                                @click="copyLink(link.url, `ref-${link.id}`)"
                                                class="btn btn-secondary btn-sm shrink-0"
                                            >
                                                <span :class="copiedKey === `ref-${link.id}` ? 'text-emerald-700' : ''">
                                                    {{ copiedKey === `ref-${link.id}` ? 'Copied' : 'Copy' }}
                                                </span>
                                            </button>
                                        </div>
                                    </td>
                                    <td class="whitespace-nowrap">
                                        <Link
                                            :href="route('applications.index', { source: link.slug })"
                                            class="font-medium text-brand-700 hover:underline tabular-nums"
                                            :title="`View leads under ${link.person_name}`"
                                        >
                                            {{ link.candidates_count }} leads
                                        </Link>
                                    </td>
                                    <td class="whitespace-nowrap">
                                        <button
                                            type="button"
                                            @click="toggleReferralLink(link)"
                                            :class="link.is_active ? 'badge-green' : 'badge-gray'"
                                            class="badge hover:opacity-80"
                                            title="Click to toggle"
                                        >
                                            {{ link.is_active ? 'Active' : 'Paused' }}
                                        </button>
                                    </td>
                                    <td class="text-right whitespace-nowrap">
                                        <button
                                            type="button"
                                            @click="deleteReferralLink(link)"
                                            class="btn btn-danger-ghost btn-sm"
                                        >
                                            Delete
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div v-else class="rounded-md border border-dashed border-gray-300 px-4 py-6 text-center text-sm text-gray-500">
                        No per-person links yet. Enter a name above and click Generate link.
                    </div>
                </div>
            </div>

            <!-- Positions -->
            <div class="card">
                <div class="card-header flex-wrap">
                    <h2 class="section-title">
                        Positions
                        <span class="ml-1 font-normal text-gray-500">{{ (positions || []).length }}</span>
                    </h2>
                    <form @submit.prevent="submitNewPosition" class="flex items-center gap-2">
                        <input v-model="form.title" type="text" placeholder="e.g. Graphic Designer" class="input w-56" required />
                        <button type="submit" :disabled="form.processing" class="btn btn-primary">
                            Add position
                        </button>
                    </form>
                </div>

                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Status</th>
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="position in positions" :key="position.id">
                                <td class="cell-primary">{{ position.title }}</td>
                                <td>
                                    <button
                                        @click="toggleStatus(position)"
                                        :class="position.is_active ? 'badge-green' : 'badge-red'"
                                        class="badge hover:opacity-80"
                                        title="Click to toggle"
                                    >
                                        {{ position.is_active ? 'Active' : 'Inactive' }}
                                    </button>
                                </td>
                                <td class="text-right">
                                    <button @click="openQuestionModal(position)" class="btn btn-ghost btn-sm">
                                        Manage questions
                                    </button>
                                </td>
                            </tr>
                            <tr v-if="!(positions || []).length">
                                <td colspan="3" class="empty">No positions yet.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Question builder modal -->
        <div v-if="showQModal" class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/40 p-4">
            <div class="flex max-h-[95vh] w-full max-w-5xl flex-col overflow-hidden rounded-lg bg-white shadow-xl">

                <div class="flex items-start justify-between gap-4 border-b border-gray-200 px-5 py-4">
                    <div>
                        <h3 class="text-base font-semibold text-gray-900">Assessment builder</h3>
                        <p class="text-sm text-gray-500">Questions for <span class="font-medium text-gray-900">{{ selectedPos.title }}</span></p>
                    </div>
                    <button @click="closeQuestionModal" class="btn btn-ghost btn-icon -mr-2 text-gray-400" aria-label="Close">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <div class="tabs px-5">
                    <button @click="qTab = 'iq'" :class="{ 'tab-active': qTab === 'iq' }" class="tab">IQ test (global)</button>
                    <button @click="qTab = 'departmental'" :class="{ 'tab-active': qTab === 'departmental' }" class="tab">Departmental ({{ selectedPos.title }})</button>
                </div>

                <div class="flex flex-1 flex-col gap-5 overflow-y-auto bg-gray-50 p-5 md:flex-row">

                    <!-- New question form -->
                    <div class="card w-full self-start md:w-1/2">
                        <div class="card-header">
                            <h4 class="section-title">New question</h4>
                        </div>
                        <form @submit.prevent="submitQuestion" class="card-body space-y-4">
                            <div>
                                <label class="label">Answer type</label>
                                <select v-model="qForm.type" class="select">
                                    <option value="mcq">Multiple choice (custom options)</option>
                                    <option value="yes_no">Yes / No</option>
                                    <option value="text">Written answer (text box)</option>
                                </select>
                            </div>

                            <div>
                                <label class="label">Question <span class="font-normal text-gray-400">(HTML supported)</span></label>
                                <textarea v-model="qForm.question_text" rows="2" placeholder="e.g. <div class='text-red-500'>Write your answer...</div>" class="textarea"></textarea>
                                <div v-if="qForm.question_text" class="mt-2 rounded-md border border-dashed border-gray-300 bg-gray-50 p-3 text-sm">
                                    <span class="mb-1 block text-xs text-gray-500">Preview</span>
                                    <div v-html="safeHtml(qForm.question_text)"></div>
                                </div>
                            </div>

                            <!-- Options (multiple choice only) -->
                            <div v-if="qForm.type === 'mcq'">
                                <label class="label">Options <span class="font-normal text-gray-400">(HTML supported)</span></label>
                                <div v-for="(opt, index) in qForm.options" :key="index" class="mb-2 flex items-start gap-2">
                                    <div class="flex-1">
                                        <input v-model="qForm.options[index]" type="text" placeholder="Option text or HTML" class="input" />
                                        <div v-if="qForm.options[index]" class="mt-1 flex min-h-[30px] items-center rounded-md border border-gray-200 bg-gray-50 px-2 py-1.5 text-sm">
                                            <div v-html="safeHtml(qForm.options[index])"></div>
                                        </div>
                                    </div>
                                    <button type="button" @click="removeOption(index)" class="btn btn-danger-ghost btn-icon h-9 w-9" aria-label="Remove option">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                                    </button>
                                </div>
                                <button type="button" @click="addOption" class="btn btn-ghost btn-sm -ml-2">Add option</button>
                            </div>

                            <div v-if="qForm.type === 'text'" class="notice notice-info">
                                Candidates will see a multi-line text box for their answer.
                            </div>
                            <div v-if="qForm.type === 'yes_no'" class="notice notice-info">
                                "Yes" and "No" options are generated automatically.
                            </div>

                            <button type="submit" :disabled="qForm.processing" class="btn btn-primary w-full">
                                Save question
                            </button>
                        </form>
                    </div>

                    <!-- Existing questions -->
                    <div class="w-full space-y-3 md:w-1/2">
                        <h4 class="section-title">
                            Existing questions
                            <span class="ml-1 font-normal text-gray-500">{{ qTab === 'iq' ? 'IQ' : 'Departmental' }} · {{ filteredQuestions.length }}</span>
                        </h4>

                        <div v-for="q in filteredQuestions" :key="q.id" class="card p-4">
                            <span class="badge badge-gray mb-2 capitalize">
                                {{ q.type.replace('_', ' ') }}
                            </span>

                            <div class="mb-2 text-sm font-medium text-gray-900" v-html="safeHtml(q.question_text)"></div>

                            <div v-if="q.options && q.type !== 'text'" class="mt-2 grid grid-cols-2 gap-2">
                                <div v-for="(opt, idx) in parseJSON(q.options)" :key="idx" class="flex items-center gap-2 rounded-md border border-gray-200 bg-gray-50 px-2.5 py-1.5 text-sm">
                                    <span class="text-gray-400 tabular-nums">{{ idx + 1 }}.</span>
                                    <span v-html="safeHtml(opt)"></span>
                                </div>
                            </div>
                            <div v-if="q.type === 'text'" class="mt-2 rounded-md border border-dashed border-gray-300 bg-gray-50 p-3 text-sm text-gray-400">
                                Text area shown to candidates.
                            </div>

                            <div class="mt-3 flex justify-end">
                                <!-- Global questions can't be deleted; show a badge instead -->
                                <span v-if="q.is_global" class="badge badge-brand">Default template</span>
                                <button v-else @click="deleteQuestion(q.id)" class="btn btn-danger-ghost btn-xs">
                                    Delete
                                </button>
                            </div>
                        </div>

                        <div v-if="filteredQuestions.length === 0" class="card empty border-dashed">
                            No questions added yet.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>

</template>

<script setup>
import { safeHtml } from '@/utils/safeHtml';
import { ref, computed } from 'vue';
import { Link, useForm, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { swalConfirm } from '@/utils/swal';

const props = defineProps({
    positions: Array,
    questions: Array,
    applyUrl: String,
    referralLinks: { type: Array, default: () => [] },
    staffList: { type: Array, default: () => [] },
});

// Copy to Clipboard Logic (Supports General + Dynamic Per-Person Links)
const copiedKey = ref(null);
const copyLink = async (url, key = 'general') => {
    try {
        await navigator.clipboard.writeText(url);
    } catch {
        const el = document.createElement('textarea');
        el.value = url;
        document.body.appendChild(el);
        el.select();
        document.execCommand('copy');
        document.body.removeChild(el);
    }
    copiedKey.value = key;
    setTimeout(() => {
        if (copiedKey.value === key) copiedKey.value = null;
    }, 2000);
};

// Dynamic Per-Person Application Link Form
const refForm = useForm({
    user_id: '',
    person_name: '',
    role_label: '',
});

const onSelectStaff = () => {
    const selected = props.staffList.find((s) => String(s.id) === String(refForm.user_id));
    if (selected) {
        refForm.person_name = selected.name;
        refForm.role_label = selected.designation || '';
    }
};

const submitReferralLink = () => {
    refForm.post(route('positions.referral-links.store'), {
        preserveScroll: true,
        onSuccess: () => refForm.reset(),
    });
};

const toggleReferralLink = (link) => {
    router.patch(route('positions.referral-links.toggle', link.id), {}, { preserveScroll: true });
};

const deleteReferralLink = async (link) => {
    const confirmed = await swalConfirm({
        title: 'Delete Dynamic Link?',
        text: `Remove "${link.person_name}"'s link? Existing leads submitted via this link will stay safe in Applications.`,
        confirmButtonText: 'Yes, Delete',
        danger: true,
    });
    if (confirmed) {
        router.delete(route('positions.referral-links.destroy', link.id), { preserveScroll: true });
    }
};

// Position Form Logic
const form = useForm({ title: '' });
const submitNewPosition = () => {
    form.post(route('positions.store'), { onSuccess: () => form.reset() });
};
const toggleStatus = (position) => {
    router.put(route('positions.update', position.id), { is_active: !position.is_active }, { preserveScroll: true });
};

// ==============================
// Question Builder Logic
// ==============================
const showQModal = ref(false);
const selectedPos = ref(null);
const qTab = ref('iq');

const qForm = useForm({
    category: '',
    department: '',
    type: 'mcq',
    question_text: '',
    options: ['', ''] 
});

const openQuestionModal = (position) => {
    selectedPos.value = position;
    qTab.value = 'iq';
    showQModal.value = true;
};

const closeQuestionModal = () => {
    showQModal.value = false;
    qForm.reset();
};

const addOption = () => qForm.options.push('');
const removeOption = (index) => qForm.options.splice(index, 1);

// const submitQuestion = () => {
//     qForm.category = qTab.value;
//     qForm.department = qTab.value === 'iq' ? 'All' : selectedPos.value.title;
    
//     if (qForm.type === 'text') {
//         qForm.options = null;
//     } else if (qForm.type === 'yes_no') {
//         qForm.options = ['Yes', 'No'];
//     } else {
//         qForm.options = qForm.options.filter(opt => opt.trim() !== '');
//     }

//     qForm.post(route('questions.store'), {
//         onSuccess: () => {
//             qForm.question_text = '';
//             qForm.type = 'mcq';
//             qForm.options = ['', ''];
//         },
//         preserveScroll: true
//     });
// };
const submitQuestion = () => {
    qForm.category = qTab.value;
    // ফিক্স: IQ হোক বা Departmental, সব সময় নির্দিষ্ট পজিশনের নামেই সেভ হবে
    qForm.department = selectedPos.value.title; 
    
    if (qForm.type === 'text') {
        qForm.options = null;
    } else if (qForm.type === 'yes_no') {
        qForm.options = ['Yes', 'No'];
    } else {
        qForm.options = qForm.options.filter(opt => opt.trim() !== '');
    }

    qForm.post(route('questions.store'), {
        onSuccess: () => {
            qForm.question_text = '';
            qForm.type = 'mcq';
            qForm.options = ['', ''];
        },
        preserveScroll: true
    });
};

const deleteQuestion = async (id) => {
    const confirmed = await swalConfirm({
        title: 'Delete Question?',
        text: 'Are you sure you want to delete this question?',
        confirmButtonText: 'Yes, Delete',
        danger: true,
    });
    if (confirmed) {
        router.delete(route('questions.destroy', id), { preserveScroll: true });
    }
};

const parseJSON = (data) => {
    try { return typeof data === 'string' ? JSON.parse(data) : data; } catch (e) { return []; }
};

// const filteredQuestions = computed(() => {
//     if (!props.questions) return [];
//     return props.questions.filter(q => {
//        // IQ ট্যাবে ক্লিক করলে কোম্পানির সব IQ + গ্লোবাল টেমপ্লেট দেখাবে
//         if (qTab.value === 'iq') return q.category === 'iq';
        
//         // Departmental ট্যাবে ক্লিক করলে শুধু ওই পজিশনের প্রশ্ন দেখাবে
//         return q.category === qTab.value && q.department === selectedPos.value.title;
//     });
// });

const filteredQuestions = computed(() => {
    if (!props.questions) return [];
    return props.questions.filter(q => {
        if (qTab.value === 'iq') {
            // ফিক্স: শুধু গ্লোবাল IQ এবং এই নির্দিষ্ট পজিশনের কাস্টম IQ দেখাবে
            return q.category === 'iq' && (q.is_global || q.department === 'All' || q.department === selectedPos.value.title);
        }
        
        // Departmental ট্যাবে ক্লিক করলে শুধু ওই পজিশনের প্রশ্ন দেখাবে
        return q.category === qTab.value && q.department === selectedPos.value.title;
    });
});
</script>
<template>
    <AdminLayout>
        <template #header>
            Job Positions & Assessments
        </template>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mt-4">
            <!-- Header Actions -->
            <div class="p-4 border-b border-gray-100 flex justify-between items-center bg-gray-50">
                <h3 class="text-lg font-bold text-gray-700">Manage Positions</h3>
                <form @submit.prevent="submitNewPosition" class="flex items-center space-x-2">
                    <input v-model="form.title" type="text" placeholder="e.g. Graphic Designer" class="px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 sm:text-sm" required />
                    <button type="submit" :disabled="form.processing" class="px-4 py-2 bg-blue-600 text-white text-sm font-semibold rounded hover:bg-blue-700">
                        + Add Position
                    </button>
                </form>
            </div>

            <!-- Public Application Links Section (General + Dynamic Per-Person Referral Links) -->
            <div class="p-5 bg-gradient-to-br from-blue-50/90 to-indigo-50/70 border-b border-blue-200/80 space-y-5">
                <!-- General Company Link -->
                <div class="bg-white border border-blue-200 rounded-xl p-4 flex flex-col md:flex-row items-center justify-between gap-4 shadow-sm">
                    <div class="text-center md:text-left">
                        <h4 class="text-blue-900 font-extrabold text-base flex items-center justify-center md:justify-start gap-2">
                            <span>🔗 General Public Application Link</span>
                            <span class="px-2 py-0.5 text-[11px] font-bold bg-blue-100 text-blue-700 rounded-full">Direct</span>
                        </h4>
                        <p class="text-blue-700/90 text-xs mt-1">Default company-wide link (leads appear as Direct in Applications).</p>
                    </div>
                    <div class="flex items-center gap-2 w-full md:w-auto">
                        <input type="text" readonly :value="applyUrl" class="bg-slate-50 border border-blue-200 text-gray-700 text-xs font-mono font-medium rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full md:w-80 p-2.5 outline-none cursor-text" />
                        <button type="button" @click="copyLink(applyUrl, 'general')" :class="copiedKey === 'general' ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-blue-600 hover:bg-blue-700'" class="px-4 py-2.5 text-white font-bold text-xs rounded-lg transition-all shadow-sm whitespace-nowrap">
                            <span v-if="copiedKey === 'general'">✓ Copied</span>
                            <span v-else>Copy Link</span>
                        </button>
                    </div>
                </div>

                <!-- Dynamic Per-Person Links Builder -->
                <div class="bg-white border border-indigo-200 rounded-xl p-5 shadow-sm space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-gray-100 pb-3">
                        <div>
                            <h4 class="text-indigo-950 font-extrabold text-base flex items-center gap-2">
                                <span>👥 Dynamic Per-Person Application Links</span>
                                <span class="px-2.5 py-0.5 text-xs font-bold bg-indigo-100 text-indigo-700 rounded-full">{{ referralLinks.length }}</span>
                            </h4>
                            <p class="text-gray-500 text-xs mt-0.5">
                                Create a unique application URL for each Manager / GM / HR (e.g. <strong>Manager Saddam</strong>, <strong>GM Faruk</strong>). Every lead applied via their link will automatically be tracked under their name in <strong>/applications</strong>.
                            </p>
                        </div>
                    </div>

                    <!-- Create New Person Link Form -->
                    <form @submit.prevent="submitReferralLink" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end bg-indigo-50/50 border border-indigo-100 rounded-xl p-4">
                        <div class="md:col-span-3">
                            <label class="block text-[11px] font-bold text-gray-600 uppercase mb-1">Pick Staff (Optional)</label>
                            <select
                                v-model="refForm.user_id"
                                @change="onSelectStaff"
                                class="w-full rounded-lg border-gray-300 text-sm focus:ring-indigo-500 focus:border-indigo-500 bg-white"
                            >
                                <option value="">-- Custom Person --</option>
                                <option v-for="staff in staffList" :key="staff.id" :value="staff.id">
                                    {{ staff.name }}{{ staff.designation ? ` (${staff.designation})` : '' }}
                                </option>
                            </select>
                        </div>

                        <div class="md:col-span-4">
                            <label class="block text-[11px] font-bold text-gray-600 uppercase mb-1">Person Name *</label>
                            <input
                                v-model="refForm.person_name"
                                type="text"
                                required
                                placeholder="e.g. Manager Saddam or GM Faruk"
                                class="w-full rounded-lg border-gray-300 text-sm focus:ring-indigo-500 focus:border-indigo-500 bg-white"
                            />
                            <p v-if="refForm.errors.person_name" class="text-rose-500 text-xs mt-1">{{ refForm.errors.person_name }}</p>
                        </div>

                        <div class="md:col-span-3">
                            <label class="block text-[11px] font-bold text-gray-600 uppercase mb-1">Role / Title (Optional)</label>
                            <input
                                v-model="refForm.role_label"
                                type="text"
                                placeholder="e.g. Manager, GM, HR"
                                class="w-full rounded-lg border-gray-300 text-sm focus:ring-indigo-500 focus:border-indigo-500 bg-white"
                            />
                        </div>

                        <div class="md:col-span-2">
                            <button
                                type="submit"
                                :disabled="refForm.processing"
                                class="w-full py-2.5 px-4 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs rounded-lg shadow-sm transition disabled:opacity-50 whitespace-nowrap"
                            >
                                {{ refForm.processing ? 'Generating...' : '+ Generate Link' }}
                            </button>
                        </div>
                    </form>

                    <!-- Generated Person Links Table -->
                    <div v-if="referralLinks.length" class="overflow-x-auto border border-gray-100 rounded-xl">
                        <table class="w-full text-left border-collapse text-sm">
                            <thead class="bg-gray-50 border-b border-gray-100 text-gray-500 text-[11px] uppercase tracking-wider">
                                <tr>
                                    <th class="p-3.5 font-bold">Person / Owner</th>
                                    <th class="p-3.5 font-bold">Dynamic Application URL</th>
                                    <th class="p-3.5 font-bold text-center">Leads</th>
                                    <th class="p-3.5 font-bold text-center">Status</th>
                                    <th class="p-3.5 font-bold text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <tr v-for="link in referralLinks" :key="link.id" class="hover:bg-slate-50/70 transition">
                                    <td class="p-3.5 whitespace-nowrap">
                                        <div class="font-bold text-gray-900">{{ link.person_name }}</div>
                                        <div class="flex items-center gap-1.5 mt-0.5">
                                            <span v-if="link.role_label" class="px-2 py-0.5 text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-100 rounded-full">
                                                {{ link.role_label }}
                                            </span>
                                            <span class="text-[11px] font-mono text-gray-400">/{{ link.slug }}</span>
                                        </div>
                                    </td>
                                    <td class="p-3.5">
                                        <div class="flex items-center gap-2 max-w-lg">
                                            <input
                                                type="text"
                                                readonly
                                                :value="link.url"
                                                class="w-full bg-slate-50 border border-gray-200 text-gray-700 text-xs font-mono rounded-lg px-2.5 py-2 outline-none"
                                            />
                                            <button
                                                type="button"
                                                @click="copyLink(link.url, `ref-${link.id}`)"
                                                :class="copiedKey === `ref-${link.id}` ? 'bg-emerald-600 text-white' : 'bg-indigo-600 hover:bg-indigo-700 text-white'"
                                                class="px-3 py-2 text-xs font-bold rounded-lg transition whitespace-nowrap shadow-sm"
                                            >
                                                {{ copiedKey === `ref-${link.id}` ? '✓ Copied' : 'Copy' }}
                                            </button>
                                        </div>
                                    </td>
                                    <td class="p-3.5 text-center whitespace-nowrap">
                                        <Link
                                            :href="route('applications.index', { source: link.slug })"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 text-xs font-extrabold transition"
                                            :title="`View leads under ${link.person_name}`"
                                        >
                                            <span>{{ link.candidates_count }}</span>
                                            <span class="font-semibold">Leads</span>
                                        </Link>
                                    </td>
                                    <td class="p-3.5 text-center whitespace-nowrap">
                                        <button
                                            type="button"
                                            @click="toggleReferralLink(link)"
                                            :class="link.is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-500'"
                                            class="px-2.5 py-1 rounded-full text-xs font-bold transition"
                                        >
                                            {{ link.is_active ? 'Active' : 'Paused' }}
                                        </button>
                                    </td>
                                    <td class="p-3.5 text-right whitespace-nowrap">
                                        <button
                                            type="button"
                                            @click="deleteReferralLink(link)"
                                            class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 rounded-lg text-xs font-bold transition"
                                        >
                                            Delete
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div v-else class="text-center py-6 bg-slate-50 rounded-xl border border-dashed border-gray-300 text-xs text-gray-500">
                        No dynamic per-person links generated yet. Enter a name like <strong>Manager Saddam</strong> or <strong>GM Faruk</strong> above and click <strong>+ Generate Link</strong>.
                    </div>
                </div>
            </div>

            <!-- Positions Table -->
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-white border-b border-gray-100 text-gray-500 text-xs uppercase tracking-wider">
                            <th class="p-4 font-semibold">Position Title</th>
                            <th class="p-4 font-semibold text-center">Status</th>
                            <th class="p-4 font-semibold text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-for="position in positions" :key="position.id">
                            <td class="p-4 font-bold text-gray-900 text-sm">{{ position.title }}</td>
                            <td class="p-4 text-center">
                                <button @click="toggleStatus(position)" :class="position.is_active ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'" class="px-3 py-1 rounded-full text-xs font-bold">
                                    {{ position.is_active ? 'Active' : 'Inactive' }}
                                </button>
                            </td>
                            <td class="p-4 text-right space-x-3">
                                <!-- Manage Questions Button -->
                                <button @click="openQuestionModal(position)" class="text-blue-600 hover:text-blue-900 text-sm font-bold bg-blue-50 px-4 py-2 rounded shadow-sm border border-blue-100">
                                    Manage Questions
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- Question Builder Modal (Tabs & HTML Support) -->
        <!-- ========================================== -->
        <div v-if="showQModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50 p-4">
            <div class="bg-white rounded-xl shadow-xl w-full max-w-5xl max-h-[95vh] flex flex-col overflow-hidden">
                
                <div class="px-6 py-4 border-b border-gray-200 flex justify-between items-center bg-gray-50">
                    <div>
                        <h3 class="text-lg font-bold text-gray-900">Assessment Builder</h3>
                        <p class="text-sm text-gray-500">Managing questions for: <span class="font-bold text-blue-600">{{ selectedPos.title }}</span></p>
                    </div>
                    <button @click="closeQuestionModal" class="text-gray-400 hover:text-red-500 text-3xl font-bold">&times;</button>
                </div>

                <!-- Tabs (Office Rules removed) -->
                <div class="flex border-b border-gray-200 bg-white">
                    <button @click="qTab = 'iq'" :class="{'border-blue-500 text-blue-600 border-b-2': qTab === 'iq'}" class="px-6 py-3 font-semibold text-sm">IQ Test (Global)</button>
                    <button @click="qTab = 'departmental'" :class="{'border-blue-500 text-blue-600 border-b-2': qTab === 'departmental'}" class="px-6 py-3 font-semibold text-sm">Departmental ({{ selectedPos.title }})</button>
                </div>

                <div class="flex-1 overflow-y-auto p-6 bg-gray-100 flex gap-6">
                    
                    <!-- Left Column: Add New Question Form -->
                    <div class="w-1/2 bg-white p-5 rounded-lg shadow-sm border border-gray-200 self-start">
                        <h4 class="font-bold text-gray-800 mb-4 border-b pb-2">Create New Question</h4>
                        <form @submit.prevent="submitQuestion">
                            
                            <!-- Question Type Selector -->
                            <div class="mb-4">
                                <label class="block text-sm font-semibold text-gray-700 mb-1">Answer Type</label>
                                <select v-model="qForm.type" class="w-full border-gray-300 rounded-md focus:ring-blue-500 text-sm font-medium bg-gray-50">
                                    <option value="mcq">Multiple Choice (Custom Options)</option>
                                    <option value="yes_no">Yes / No Question</option>
                                    <option value="text">Written Answer (Text Box)</option>
                                </select>
                            </div>

                            <!-- Question Input (HTML Supported) -->
                            <div class="mb-4">
                                <label class="block text-sm font-semibold text-gray-700 mb-1">Question (Supports HTML)</label>
                                <textarea v-model="qForm.question_text" rows="2" placeholder="e.g. <div class='text-red-500'>Write your answer...</div>" class="w-full border-gray-300 rounded-md focus:ring-blue-500 text-sm"></textarea>
                                <!-- Live Preview -->
                                <div v-if="qForm.question_text" class="mt-2 p-3 bg-gray-50 border border-dashed border-gray-300 rounded text-sm">
                                    <span class="text-xs text-gray-400 block mb-1">Question Preview:</span>
                                    <div v-html="safeHtml(qForm.question_text)"></div>
                                </div>
                            </div>

                            <!-- Conditional Options Input (Only for MCQ) -->
                            <div v-if="qForm.type === 'mcq'" class="mb-4">
                                <label class="block text-sm font-semibold text-gray-700 mb-1">Options (Supports HTML)</label>
                                <div v-for="(opt, index) in qForm.options" :key="index" class="flex gap-2 mb-2 items-start">
                                    <div class="flex-1">
                                        <input v-model="qForm.options[index]" type="text" placeholder="Option text or HTML" class="w-full border-gray-300 rounded-md text-sm" />
                                        <div v-if="qForm.options[index]" class="mt-1 p-2 bg-gray-50 border border-gray-200 rounded text-sm flex items-center min-h-[30px]">
                                            <div v-html="safeHtml(qForm.options[index])"></div>
                                        </div>
                                    </div>
                                    <button type="button" @click="removeOption(index)" class="mt-1 px-3 py-2 bg-red-100 text-red-600 rounded hover:bg-red-200 font-bold">X</button>
                                </div>
                                <button type="button" @click="addOption" class="mt-1 text-sm text-blue-600 font-bold hover:underline">+ Add Option</button>
                            </div>

                            <!-- Information for Text or Yes/No -->
                            <div v-if="qForm.type === 'text'" class="mb-4 p-3 bg-blue-50 text-blue-700 rounded text-sm border border-blue-100">
                                📝 Candidates will see a multi-line text box to write their answer.
                            </div>
                            <div v-if="qForm.type === 'yes_no'" class="mb-4 p-3 bg-green-50 text-green-700 rounded text-sm border border-green-100">
                                🔘 Options will automatically be generated as "Yes" and "No".
                            </div>

                            <button type="submit" :disabled="qForm.processing" class="w-full py-2 bg-blue-600 text-white rounded font-bold hover:bg-blue-700 transition-colors">
                                Save Question
                            </button>
                        </form>
                    </div>

                    <!-- Right Column: Existing Questions List -->
                    <div class="w-1/2 space-y-4">
                        <h4 class="font-bold text-gray-800 mb-2">Existing Questions ({{ qTab }})</h4>
                        
                        <div v-for="q in filteredQuestions" :key="q.id" class="bg-white p-4 rounded-lg shadow-sm border border-gray-200">
                            <!-- Badge for Type -->
                            <span class="inline-block px-2 py-1 bg-gray-100 text-gray-600 text-[10px] font-bold uppercase rounded mb-2">
                                {{ q.type.replace('_', ' ') }}
                            </span>

                            <!-- Question Title -->
                            <div class="font-bold text-gray-900 mb-2" v-html="safeHtml(q.question_text)"></div>
                            
                            <!-- Options Grid -->
                            <div v-if="q.options && q.type !== 'text'" class="grid grid-cols-2 gap-2 mt-2">
                                <div v-for="(opt, idx) in parseJSON(q.options)" :key="idx" class="p-2 bg-gray-50 border border-gray-100 rounded text-sm flex items-center gap-2">
                                    <span class="font-bold text-gray-400">{{ idx + 1 }}.</span>
                                    <span v-html="safeHtml(opt)"></span>
                                </div>
                            </div>
                            <div v-if="q.type === 'text'" class="mt-2 p-3 border border-dashed border-gray-300 rounded bg-gray-50 text-gray-400 text-sm italic">
                                Textarea field will be rendered here.
                            </div>
                            
                            <div class="mt-3 text-right">
                                <!-- Global হলে ডিলিট বাটন হাইড, শুধু ব্যাজ দেখাবে -->
                                <span v-if="q.is_global" class="text-xs text-green-600 bg-green-100 px-3 py-1 rounded font-bold">
                                    Default Template
                                </span>
                                <!-- নিজস্ব প্রশ্ন হলে ডিলিট বাটন দেখাবে -->
                                <button v-else @click="deleteQuestion(q.id)" class="text-xs text-red-500 hover:underline font-semibold">
                                    Delete
                                </button>
                            </div>
                        </div>

                        <div v-if="filteredQuestions.length === 0" class="text-center p-8 text-gray-500 bg-white rounded-lg border border-dashed border-gray-300">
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
        confirmButtonColor: '#dc2626',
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
    // 🟢 ফিক্স: IQ হোক বা Departmental, সব সময় নির্দিষ্ট পজিশনের নামেই সেভ হবে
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
        confirmButtonColor: '#dc2626',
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
            // 🟢 ফিক্স: শুধু গ্লোবাল IQ এবং এই নির্দিষ্ট পজিশনের কাস্টম IQ দেখাবে
            return q.category === 'iq' && (q.is_global || q.department === 'All' || q.department === selectedPos.value.title);
        }
        
        // Departmental ট্যাবে ক্লিক করলে শুধু ওই পজিশনের প্রশ্ন দেখাবে
        return q.category === qTab.value && q.department === selectedPos.value.title;
    });
});
</script>
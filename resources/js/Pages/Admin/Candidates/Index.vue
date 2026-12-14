<template>
    <AdminLayout>
        <template #header>Job Applications</template>

        <div class="card">
            <!-- Filters -->
            <div class="px-5 py-4 border-b border-gray-200">
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-6 gap-3">
                    <div class="sm:col-span-2">
                        <label class="label">Search</label>
                        <input
                            v-model="filters.search"
                            type="text"
                            placeholder="Name, email or phone"
                            class="input"
                        />
                    </div>

                    <div>
                        <label class="label">Lead source</label>
                        <select v-model="filters.source" class="select">
                            <option value="">All leads ({{ candidates.length }})</option>
                            <option v-for="src in availableSources" :key="src.value" :value="src.value">
                                {{ src.label }} ({{ src.count }})
                            </option>
                        </select>
                    </div>

                    <div>
                        <label class="label">Position</label>
                        <select v-model="filters.position" class="select">
                            <option value="">All positions</option>
                            <option v-for="pos in availablePositions" :key="pos" :value="pos">{{ pos }}</option>
                        </select>
                    </div>

                    <div>
                        <label class="label">Status</label>
                        <select v-model="filters.status" class="select">
                            <option value="">All statuses</option>
                            <option v-for="status in availableStatuses" :key="status" :value="status">{{ status }}</option>
                        </select>
                    </div>

                    <div>
                        <label class="label">Applied date</label>
                        <div class="flex gap-2">
                            <input
                                v-model="filters.date"
                                type="date"
                                class="input min-w-0"
                            />
                            <button @click="resetFilters" class="btn btn-secondary btn-icon h-9 w-9 shrink-0" title="Clear filters" aria-label="Clear filters">
                                <svg class="h-4 w-4 text-gray-500" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Candidate table -->
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Candidate</th>
                            <th>Position</th>
                            <th>Referred by</th>
                            <th>Applied</th>
                            <th>Status</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="candidate in filteredCandidates" :key="candidate.id">
                            <td>
                                <div class="flex items-center gap-3">
                                    <span class="avatar">{{ candidate.name?.charAt(0)?.toUpperCase() }}</span>
                                    <div class="min-w-0">
                                        <div class="cell-primary">{{ candidate.name }}</div>
                                        <div class="cell-secondary">{{ candidate.email }} · {{ candidate.phone }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="text-gray-900">
                                {{ candidate.position }}
                            </td>
                            <td class="whitespace-nowrap">
                                <div v-if="getReferrerName(candidate)">
                                    <div class="text-gray-900">{{ getReferrerName(candidate) }}</div>
                                    <div v-if="candidate.referral_link?.role_label" class="cell-secondary">
                                        {{ candidate.referral_link.role_label }}
                                    </div>
                                </div>
                                <span v-else class="badge badge-gray">Direct</span>
                            </td>
                            <td class="whitespace-nowrap tabular-nums text-gray-600">
                                {{ formatDate(candidate.created_at) }}
                            </td>
                            <td>
                                <span
                                    class="badge"
                                    :class="{ Approved: 'badge-green', Rejected: 'badge-red', 'Call for Interview': 'badge-sky', Hold: 'badge-gray' }[candidate.status] || 'badge-yellow'"
                                >
                                    {{ candidate.status || 'Pending' }}
                                </span>
                            </td>
                            <td class="text-right whitespace-nowrap">
                                <button @click="openModal(candidate)" class="btn btn-ghost btn-sm">
                                    View details
                                </button>
                            </td>
                        </tr>
                        <tr v-if="filteredCandidates.length === 0">
                            <td colspan="6" class="empty">No matching applications found.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Candidate details modal -->
        <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/40 p-4">
            <div class="bg-white rounded-lg shadow-xl w-full max-w-3xl max-h-[90vh] flex flex-col overflow-hidden">

                <!-- Modal header -->
                <div class="px-5 py-4 border-b border-gray-200 flex justify-between items-start gap-4">
                    <div class="min-w-0">
                        <h3 class="text-base font-semibold text-gray-900">{{ selectedCandidate.name }}</h3>
                        <p class="text-sm text-gray-500 mt-0.5">
                            Applying for <span class="font-medium text-gray-700">{{ selectedCandidate.position }}</span>
                            <span v-if="getReferrerName(selectedCandidate)" class="badge badge-gray ml-1.5">
                                Lead via {{ getReferrerName(selectedCandidate) }}
                            </span>
                        </p>
                    </div>
                    <button @click="closeModal" class="btn btn-ghost btn-icon -mr-2 text-gray-400" aria-label="Close">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <!-- Tabs -->
                <div class="tabs px-3">
                    <button @click="activeTab = 'iq'" :class="{ 'tab-active': activeTab === 'iq' }" class="tab">
                        IQ test
                    </button>
                    <button @click="activeTab = 'departmental'" :class="{ 'tab-active': activeTab === 'departmental' }" class="tab">
                        Departmental
                    </button>
                    <button @click="activeTab = 'documents'" :class="{ 'tab-active': activeTab === 'documents' }" class="tab">
                        Documents
                    </button>
                </div>

                <!-- Tab content (scrollable) -->
                <div class="p-5 overflow-y-auto flex-1">

                    <!-- IQ tab -->
                    <div v-if="activeTab === 'iq'" class="space-y-3">
                        <h4 class="section-title">IQ assessment results</h4>
                        <div v-for="(item, index) in getAnswersByCategory('iq')" :key="index" class="rounded-md border border-gray-200 p-3.5">
                            <p class="text-sm font-medium text-gray-900 flex gap-2"><span class="text-gray-400">Q</span> <span v-html="safeHtml(item.question)"></span></p>
                            <p class="mt-2 text-sm text-gray-600">
                                <span class="text-gray-400">Answer:</span> <span class="font-medium text-gray-900">{{ item.answer || 'Not answered' }}</span>
                            </p>
                        </div>
                        <div v-if="getAnswersByCategory('iq').length === 0" class="empty py-6">No IQ answers found.</div>
                    </div>

                    <!-- Departmental tab -->
                    <div v-if="activeTab === 'departmental'" class="space-y-3">
                        <h4 class="section-title">Departmental results ({{ selectedCandidate.position }})</h4>
                        <div v-for="(item, index) in getAnswersByCategory('departmental')" :key="index" class="rounded-md border border-gray-200 p-3.5">
                            <p class="text-sm font-medium text-gray-900 flex gap-2"><span class="text-gray-400">Q</span> <span v-html="safeHtml(item.question)"></span></p>
                            <p class="mt-2 text-sm text-gray-600">
                                <span class="text-gray-400">Answer:</span> <span class="font-medium text-gray-900">{{ item.answer || 'Not answered' }}</span>
                            </p>
                        </div>
                        <div v-if="getAnswersByCategory('departmental').length === 0" class="empty py-6">No departmental answers found for this position.</div>
                    </div>

                    <!-- Documents tab -->
                    <div v-if="activeTab === 'documents'" class="space-y-3">
                        <h4 class="section-title">Uploaded documents</h4>
                        <div class="rounded-md border border-gray-200 divide-y divide-gray-200">
                            <div class="px-4 py-3 flex items-center justify-between gap-3">
                                <div>
                                    <p class="text-sm font-medium text-gray-900">Resume / CV</p>
                                    <p class="text-xs text-gray-500">PDF or image document</p>
                                </div>
                                <a v-if="selectedCandidate.resume_path" :href="route('documents.candidate', [selectedCandidate.id, 'resume'])" target="_blank" class="btn btn-secondary btn-sm">View</a>
                                <span v-else class="badge badge-red">Missing</span>
                            </div>

                            <div class="px-4 py-3 flex items-center justify-between gap-3">
                                <div>
                                    <p class="text-sm font-medium text-gray-900">National ID</p>
                                    <p class="text-xs text-gray-500">Identity proof</p>
                                </div>
                                <a v-if="selectedCandidate.nid_path" :href="route('documents.candidate', [selectedCandidate.id, 'nid'])" target="_blank" class="btn btn-secondary btn-sm">View</a>
                                <span v-else class="badge badge-red">Missing</span>
                            </div>

                            <div class="px-4 py-3 flex items-center justify-between gap-3">
                                <div>
                                    <p class="text-sm font-medium text-gray-900">Certificate</p>
                                    <p class="text-xs text-gray-500">Educational proof</p>
                                </div>
                                <a v-if="selectedCandidate.certificate_path" :href="route('documents.candidate', [selectedCandidate.id, 'certificate'])" target="_blank" class="btn btn-secondary btn-sm">View</a>
                                <span v-else class="badge badge-red">Missing</span>
                            </div>
                        </div>
                    </div>

                </div>

                <!-- Modal footer -->
                <div class="px-5 py-3 border-t border-gray-200 bg-gray-50/60 flex flex-wrap justify-end items-center gap-2">
                    <div v-if="selectedCandidate.status !== 'Approved'" class="flex items-center gap-2 mr-auto">
                        <label class="text-[13px] text-gray-500">Change status</label>
                        <select
                            @change="updateStatus(selectedCandidate.id, $event.target.value)"
                            class="select h-8 w-auto text-[13px]"
                        >
                            <option value="" disabled selected>Select action</option>
                            <option value="Call for Interview">Call for Interview</option>
                            <option value="Hold">On Hold</option>
                            <option value="Rejected">Reject Candidate</option>
                        </select>
                    </div>

                    <button @click="closeModal" class="btn btn-secondary">Close</button>

                    <button v-if="selectedCandidate.status !== 'Approved'" @click="approveCandidate" class="btn btn-primary">
                        Approve to employee
                    </button>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>

<script setup>
import { safeHtml } from '@/utils/safeHtml';
import { ref, computed } from 'vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { router } from '@inertiajs/vue3';
import { swalConfirm } from '@/utils/swal';

const props = defineProps({
    candidates: { type: Array, default: () => [] },
    questions: { type: Array, default: () => [] },
    referralLinks: { type: Array, default: () => [] },
    initialSource: { type: String, default: '' },
});

const getReferrerName = (candidate) => {
    return candidate?.referral_link?.person_name || candidate?.referred_by_name || '';
};

const getReferrerKey = (candidate) => {
    return candidate?.referral_link?.slug || candidate?.referred_by_slug || (candidate?.referred_by_name ? `name:${candidate.referred_by_name}` : '__direct__');
};

// =====================================
// Search and Filter State
// =====================================
const filters = ref({
    search: '',
    source: props.initialSource || '',
    position: '',
    status: '',
    date: ''
});

// Reset Filters Function
const resetFilters = () => {
    filters.value = { search: '', source: '', position: '', status: '', date: '' };
};

// Dynamic Lead Source / Referrer options with counts
const availableSources = computed(() => {
    const map = new Map();

    // First include all active/configured referral links so they always appear in the dropdown
    for (const link of props.referralLinks || []) {
        const label = link.role_label && !link.person_name.toLowerCase().includes(link.role_label.toLowerCase())
            ? `${link.person_name} (${link.role_label})`
            : link.person_name;
        map.set(link.slug, { value: link.slug, label, count: 0 });
    }

    let directCount = 0;

    for (const c of props.candidates || []) {
        const key = getReferrerKey(c);
        if (key === '__direct__') {
            directCount++;
            continue;
        }
        if (!map.has(key)) {
            map.set(key, {
                value: key,
                label: getReferrerName(c) || key,
                count: 0,
            });
        }
        map.get(key).count++;
    }

    const list = Array.from(map.values());
    if (directCount > 0) {
        list.push({ value: '__direct__', label: 'Direct / General Link', count: directCount });
    }
    return list;
});

// Generate unique positions for dropdown dynamically
const availablePositions = computed(() => {
    const positions = props.candidates.map(c => c.position).filter(Boolean);
    return [...new Set(positions)]; // Remove duplicates
});

// Generate unique statuses for dropdown dynamically
const availableStatuses = computed(() => {
    const statuses = props.candidates.map(c => c.status || 'Pending').filter(Boolean);
    return [...new Set(statuses)];
});

// Date formatter (helper)
const formatDate = (dateString) => {
    if (!dateString) return '';
    const date = new Date(dateString);
    return date.toISOString().split('T')[0]; // Format: YYYY-MM-DD
};

// Computed property to instantly filter candidates
const filteredCandidates = computed(() => {
    return props.candidates.filter(candidate => {
        // 1. Search Logic (Name, Email, Phone, Referrer)
        const searchTerm = filters.value.search.toLowerCase();
        const matchesSearch = !searchTerm || 
            candidate.name.toLowerCase().includes(searchTerm) || 
            (candidate.email && candidate.email.toLowerCase().includes(searchTerm)) || 
            (candidate.phone && candidate.phone.toLowerCase().includes(searchTerm)) ||
            getReferrerName(candidate).toLowerCase().includes(searchTerm);

        // 2. Lead Source / Referrer Logic
        const matchesSource = !filters.value.source || getReferrerKey(candidate) === filters.value.source;
        
        // 3. Position Logic
        const matchesPosition = !filters.value.position || candidate.position === filters.value.position;
        
        // 4. Status Logic
        const currentStatus = candidate.status || 'Pending';
        const matchesStatus = !filters.value.status || currentStatus === filters.value.status;
        
        // 5. Date Logic
        let matchesDate = true;
        if (filters.value.date && candidate.created_at) {
            const candidateDate = formatDate(candidate.created_at);
            matchesDate = candidateDate === filters.value.date;
        }

        return matchesSearch && matchesSource && matchesPosition && matchesStatus && matchesDate;
    });
});

// =====================================
// Modal State and Logic
// =====================================
const showModal = ref(false);
const selectedCandidate = ref(null);
const activeTab = ref('iq');

const openModal = (candidate) => {
    selectedCandidate.value = candidate;
    activeTab.value = 'iq';
    showModal.value = true;
};

const closeModal = () => {
    showModal.value = false;
    selectedCandidate.value = null;
};

const getAnswersByCategory = (category) => {
    if (!selectedCandidate.value || !selectedCandidate.value.assessment) return [];
    
    let rawAnswers = selectedCandidate.value.assessment.answers;
    let parsedAnswers = typeof rawAnswers === 'string' ? JSON.parse(rawAnswers) : rawAnswers;

    const filteredQuestions = props.questions.filter(q => {
        if (category === 'iq') {
            // Include global questions, "All" department questions, or ones matching the candidate's position.
            return q.category === 'iq' && (q.is_global || q.department === 'All' || q.department === selectedCandidate.value.position);
        }
        if (category === 'departmental') {
            return q.category === 'departmental' && q.department === selectedCandidate.value.position;
        }
        return false;
    });
    
    return filteredQuestions.map(q => {
        return {
            question: q.question_text || q.title || 'Unknown Question', 
            answer: parsedAnswers ? parsedAnswers[q.id] : null
        }
    });
}

const approveCandidate = async () => {
    const confirmed = await swalConfirm({
        title: 'Approve Candidate?',
        text: `Are you sure you want to approve ${selectedCandidate.value.name} as an Employee?`,
        confirmButtonText: 'Yes, Approve',
        icon: 'question',
    });
    if (confirmed) {
        router.post(route('applications.approve', selectedCandidate.value.id), {}, {
            onSuccess: () => {
                closeModal();
            }
        });
    }
};

// Function to update candidate status (e.g., Call for Interview, Rejected)
const updateStatus = async (id, newStatus) => {
    const confirmed = await swalConfirm({
        title: 'Update Candidate Status?',
        text: `Are you sure you want to mark this candidate as "${newStatus}"?`,
        confirmButtonText: 'Yes, Update',
    });
    if (confirmed) {
        router.post(route('applications.update_status', id), { status: newStatus }, {
            preserveScroll: true,
            onSuccess: () => {
                closeModal();
            }
        });
    }
};
</script>
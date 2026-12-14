<template>
    <div class="min-h-screen bg-gray-50 px-4 py-10 sm:py-14">
        <div class="mx-auto w-full max-w-2xl">
            <!-- Company + step -->
            <div class="mb-3 flex items-center justify-between gap-3">
                <span class="truncate text-[15px] font-semibold text-gray-900">{{ $page.props.funnel_company_name || $page.props.system_settings?.app_name }}</span>
                <span class="shrink-0 text-[13px] text-gray-500">Step {{ (step_title || '').includes('Departmental') ? 3 : 2 }} of 5</span>
            </div>
            <div class="mb-6 grid grid-cols-5 gap-1.5" aria-hidden="true">
                <span v-for="n in 5" :key="n" class="h-1 rounded-full" :class="n <= ((step_title || '').includes('Departmental') ? 3 : 2) ? 'bg-brand-700' : 'bg-gray-200'"></span>
            </div>

            <div class="card">
                <div class="px-6 pt-6 sm:px-8 sm:pt-8">
                    <h1 class="text-xl font-semibold text-gray-900 tracking-tight">{{ (step_title || 'Assessment Test').replace(/^Phase \d+:\s*/, '') }}</h1>
                    <p class="mt-1 text-sm text-gray-500">Please answer the following questions. Your progress is saved automatically.</p>
                </div>

                <form @submit.prevent="submitAnswers" class="px-6 py-6 sm:px-8 sm:py-8">
                    <div class="space-y-6">
                        <div v-for="(q, index) in questions" :key="q.id" class="border-b border-gray-200 pb-6 last:border-b-0 last:pb-0">
                            <!-- Question title (HTML supported) -->
                            <div class="mb-3 flex gap-2 text-sm font-medium text-gray-900">
                                <span class="text-gray-400 tabular-nums">{{ index + 1 }}.</span>
                                <span v-html="safeHtml(q.question_text)"></span>
                            </div>

                            <!-- MCQ or Yes/No -->
                            <div v-if="q.type === 'mcq' || q.type === 'yes_no'" class="space-y-1.5 pl-5">
                                <label
                                    v-for="(opt, idx) in parseOptions(q.options)"
                                    :key="idx"
                                    class="flex cursor-pointer items-start gap-3 rounded-md border px-3 py-2 text-sm"
                                    :class="form.answers[q.id] === opt ? 'border-brand-600 bg-brand-50/50' : 'border-gray-200 hover:bg-gray-50'"
                                >
                                    <input
                                        type="radio"
                                        :name="'question_'+q.id"
                                        :value="opt"
                                        v-model="form.answers[q.id]"
                                        @change="saveProgress"
                                        class="mt-0.5 h-4 w-4 border-gray-300 text-brand-700 focus:ring-brand-600"
                                    />
                                    <span class="text-gray-700" v-html="safeHtml(opt)"></span>
                                </label>
                            </div>

                            <!-- Written answer -->
                            <div v-if="q.type === 'text'" class="pl-5">
                                <textarea
                                    v-model="form.answers[q.id]"
                                    @input="saveProgress"
                                    rows="4"
                                    placeholder="Type your answer here…"
                                    class="textarea"
                                ></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- No questions -->
                    <div v-if="questions.length === 0" class="empty rounded-md border border-dashed border-gray-300">
                        <p class="font-medium text-gray-700">No questions for this step.</p>
                        <p class="mt-1">You can skip this step and continue.</p>
                    </div>

                    <div v-if="Object.keys(form.errors).length > 0" class="notice notice-error mt-6">
                        Please answer all the required questions before continuing.
                    </div>

                    <div class="mt-8 flex justify-end">
                        <button type="submit" :disabled="form.processing" class="btn btn-primary w-full sm:w-auto">
                            {{ questions.length === 0 ? 'Skip and continue' : 'Submit and continue' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>


<script setup>
import { safeHtml } from '@/utils/safeHtml';
import { onMounted, computed } from 'vue';
import { useForm } from '@inertiajs/vue3';

const props = defineProps({
    questions: {
        type: Array,
        default: () => []
    },
    step_title: {
        type: String,
        default: ''
    },
    next_route: {
        type: String,
        default: ''
    }
});

const form = useForm({
    answers: {}
});

// JSON Option Parser
const parseOptions = (options) => {
    try {
        return typeof options === 'string' ? JSON.parse(options) : options;
    } catch(e) {
        return [];
    }
};

// Dynamic Storage Key
const storageKey = computed(() => {
    return 'assessment_progress_' + (props.step_title ? props.step_title.replace(/\s+/g, '_').toLowerCase() : 'default');
});

// Load progress
onMounted(() => {
    const savedProgress = localStorage.getItem(storageKey.value);
    if (savedProgress) {
        form.answers = JSON.parse(savedProgress);
    }
});

// Save progress
const saveProgress = () => {
    localStorage.setItem(storageKey.value, JSON.stringify(form.answers));
};

// Submit Form
const submitAnswers = () => {
    form.post(props.next_route, {
        preserveScroll: true,
        onSuccess: () => {
            localStorage.removeItem(storageKey.value);
        }
    });
};
</script>
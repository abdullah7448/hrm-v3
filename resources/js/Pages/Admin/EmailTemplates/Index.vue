<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps({
    template: Object,
});

const form = useForm({
    subject: props.template?.subject || '',
    body: props.template?.body || '',
});

const submit = () => {
    form.put(route('email-templates.update'), {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="Email Template" />

    <AdminLayout>
        <div class="max-w-4xl mx-auto p-6">
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="p-6 border-b border-gray-100">
                    <h1 class="text-xl font-bold text-gray-800">Employee Email Template</h1>
                    <p class="text-sm text-gray-500 mt-1">
                        Edit the subject and body used when clicking the <strong>Mail</strong> button on the Employees page.
                        You can use <code class="bg-gray-100 px-1.5 py-0.5 rounded text-xs">{name}</code> and
                        <code class="bg-gray-100 px-1.5 py-0.5 rounded text-xs">{email}</code> as placeholders.
                    </p>
                </div>

                <form @submit.prevent="submit" class="p-6 space-y-5">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1.5">Subject</label>
                        <input
                            v-model="form.subject"
                            type="text"
                            required
                            class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm"
                            placeholder="Enter email subject..."
                        />
                        <p v-if="form.errors.subject" class="text-red-500 text-xs mt-1">{{ form.errors.subject }}</p>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1.5">Body</label>
                        <textarea
                            v-model="form.body"
                            rows="8"
                            required
                            class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm"
                            placeholder="Enter email body..."
                        ></textarea>
                        <p v-if="form.errors.body" class="text-red-500 text-xs mt-1">{{ form.errors.body }}</p>
                    </div>

                    <div class="flex justify-end">
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold rounded-lg shadow-sm transition-colors disabled:opacity-50"
                        >
                            {{ form.processing ? 'Saving...' : 'Update Template' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AdminLayout>
</template>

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
        <template #header>Email template</template>

        <form @submit.prevent="submit" class="card max-w-4xl">
            <div class="card-header">
                <div>
                    <h2 class="section-title">Employee email</h2>
                    <p class="mt-0.5 text-xs text-gray-500">
                        Used by the Mail button on the Employees page. Placeholders:
                        <code class="rounded bg-gray-100 px-1 py-0.5 text-gray-700">{name}</code>,
                        <code class="rounded bg-gray-100 px-1 py-0.5 text-gray-700">{email}</code>
                    </p>
                </div>
            </div>

            <div class="card-body space-y-5">
                <div>
                    <label class="label">Subject</label>
                    <input
                        v-model="form.subject"
                        type="text"
                        required
                        class="input"
                        placeholder="Email subject"
                    />
                    <p v-if="form.errors.subject" class="field-error">{{ form.errors.subject }}</p>
                </div>

                <div>
                    <label class="label">Body</label>
                    <textarea
                        v-model="form.body"
                        rows="8"
                        required
                        class="textarea"
                        placeholder="Email body"
                    ></textarea>
                    <p v-if="form.errors.body" class="field-error">{{ form.errors.body }}</p>
                </div>
            </div>

            <div class="card-footer">
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="btn btn-primary"
                >
                    {{ form.processing ? 'Saving...' : 'Update template' }}
                </button>
            </div>
        </form>
    </AdminLayout>
</template>

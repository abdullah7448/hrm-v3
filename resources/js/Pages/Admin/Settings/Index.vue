<template>
    <AdminLayout>
        <template #header>
            <span>System settings</span>
        </template>

        <form @submit.prevent="submit" class="card max-w-2xl">
            <div class="card-header">
                <div>
                    <h2 class="section-title">Logo and branding</h2>
                    <p class="mt-0.5 text-xs text-gray-500">Shown at the top of the sidebar in place of the default BluHRM name.</p>
                </div>
            </div>

            <div class="card-body space-y-5">
                <!-- Current / preview logo -->
                <div>
                    <div class="label">Preview</div>
                    <div class="flex items-center justify-between gap-3 rounded-md border border-gray-200 bg-gray-50 px-4 py-3">
                        <div class="flex min-w-0 items-center gap-2.5">
                            <img
                                v-if="!form.remove_logo && (previewUrl || settings?.app_logo_url)"
                                :src="previewUrl || settings.app_logo_url"
                                alt="Logo Preview"
                                class="h-8 w-auto max-w-[80px] shrink-0 rounded object-contain"
                            />
                            <span v-else class="flex h-7 w-7 shrink-0 items-center justify-center rounded-md bg-brand-700 text-[13px] font-semibold text-white">
                                {{ (form.app_name || 'BluHRM').charAt(0) }}
                            </span>
                            <span class="truncate text-[15px] font-semibold text-gray-900">
                                {{ form.app_name || 'BluHRM' }}
                            </span>
                        </div>
                        <button
                            v-if="(settings?.app_logo_url || previewUrl) && !form.remove_logo"
                            type="button"
                            @click="removeLogo"
                            class="btn btn-danger-ghost btn-sm shrink-0"
                        >
                            Remove logo
                        </button>
                    </div>
                </div>

                <!-- Upload input -->
                <div>
                    <label class="label">Upload new logo</label>
                    <input
                        type="file"
                        accept="image/png,image/jpeg,image/webp,image/svg+xml"
                        @change="onFileChange"
                        class="block w-full text-sm text-gray-600 file:mr-3 file:h-9 file:rounded-md file:border file:border-gray-300 file:bg-white file:px-3 file:text-sm file:font-medium file:text-gray-800 hover:file:bg-gray-50"
                    />
                    <p class="hint">PNG, JPG, WEBP or SVG, up to 2 MB.</p>
                    <div v-if="form.errors.logo" class="field-error">{{ form.errors.logo }}</div>
                </div>

                <!-- App name -->
                <div>
                    <label class="label">Application name</label>
                    <input
                        v-model="form.app_name"
                        type="text"
                        class="input"
                        placeholder="BluHRM"
                    />
                    <div v-if="form.errors.app_name" class="field-error">{{ form.errors.app_name }}</div>
                </div>
            </div>

            <div class="card-footer">
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="btn btn-primary"
                >
                    {{ form.processing ? 'Saving...' : 'Save settings' }}
                </button>
            </div>
        </form>
    </AdminLayout>
</template>

<script setup>
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const props = defineProps({
    settings: Object,
});

const previewUrl = ref(null);

const form = useForm({
    app_name: props.settings?.app_name || 'BluHRM',
    logo: null,
    remove_logo: false,
});

const onFileChange = (e) => {
    const file = e.target.files[0];
    if (!file) return;
    form.logo = file;
    form.remove_logo = false;
    previewUrl.value = URL.createObjectURL(file);
};

const removeLogo = () => {
    form.logo = null;
    form.remove_logo = true;
    previewUrl.value = null;
};

const submit = () => {
    form.post(route('system-settings.update'), {
        forceFormData: true,
        preserveScroll: true,
    });
};
</script>

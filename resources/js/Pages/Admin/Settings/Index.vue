<template>
    <AdminLayout>
        <template #header>
            <span>System Settings</span>
        </template>

        <div class="max-w-2xl bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mt-4">
            <form @submit.prevent="submit" class="p-8 space-y-6">
                <div>
                    <h3 class="text-lg font-bold text-gray-800">Sidebar Logo & Branding</h3>
                    <p class="text-xs text-gray-500 mt-1">
                        Upload a custom logo to replace the default <code class="bg-gray-100 px-1 rounded">BluHRM</code> text at the top of the sidebar menu.
                    </p>
                </div>

                <!-- Current / Preview Logo -->
                <div class="bg-gray-900 rounded-xl p-6 flex items-center justify-between border border-gray-800">
                    <div class="flex items-center gap-3 overflow-hidden">
                        <img
                            v-if="!form.remove_logo && (previewUrl || settings?.app_logo_url)"
                            :src="previewUrl || settings.app_logo_url"
                            alt="Logo Preview"
                            class="h-12 w-auto max-w-[80px] rounded-lg object-contain shrink-0"
                        />
                        <span class="text-xl font-extrabold tracking-tight text-white truncate">
                            {{ form.app_name || 'BluHRM' }}
                        </span>
                    </div>
                    <button
                        v-if="(settings?.app_logo_url || previewUrl) && !form.remove_logo"
                        type="button"
                        @click="removeLogo"
                        class="px-3 py-1.5 bg-red-600 hover:bg-red-700 text-white text-xs font-bold rounded-lg transition-colors shrink-0"
                    >
                        Remove Logo
                    </button>
                </div>

                <!-- Upload Input -->
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Upload New Logo (PNG, JPG, WEBP, SVG — Max 2MB)</label>
                    <input
                        type="file"
                        accept="image/png,image/jpeg,image/webp,image/svg+xml"
                        @change="onFileChange"
                        class="w-full p-2.5 border border-gray-300 rounded-lg text-sm bg-gray-50"
                    />
                    <div v-if="form.errors.logo" class="text-red-500 text-xs mt-1">{{ form.errors.logo }}</div>
                </div>

                <!-- App Name -->
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Application Name</label>
                    <input
                        v-model="form.app_name"
                        type="text"
                        class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 text-sm"
                        placeholder="BluHRM"
                    />
                    <div v-if="form.errors.app_name" class="text-red-500 text-xs mt-1">{{ form.errors.app_name }}</div>
                </div>

                <div class="flex justify-end pt-4 border-t border-gray-100">
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="bg-blue-600 hover:bg-blue-700 text-white px-8 py-2.5 rounded-lg font-semibold text-sm shadow transition-colors disabled:opacity-50"
                    >
                        {{ form.processing ? 'Saving...' : 'Save Settings' }}
                    </button>
                </div>
            </form>
        </div>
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

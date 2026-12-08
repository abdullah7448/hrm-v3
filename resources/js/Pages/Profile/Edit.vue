<script setup>
// 🟢 AuthenticatedLayout এর বদলে আপনার AdminLayout ইমপোর্ট করা হলো
import AdminLayout from '@/Layouts/AdminLayout.vue'; 
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';
import { Head } from '@inertiajs/vue3';

defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});
</script>

<template>
    <Head title="Profile" />

    <!-- 🟢 AuthenticatedLayout এর জায়গায় AdminLayout বসানো হলো -->
    <AdminLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                My Profile
            </h2>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-7xl space-y-6">
                <!-- Profile Info Form -->
                <div class="bg-white p-4 shadow sm:rounded-lg sm:p-8 border border-gray-100">
                    <UpdateProfileInformationForm
                        :must-verify-email="mustVerifyEmail"
                        :status="status"
                        class="max-w-xl"
                    />
                </div>

                <!-- Password Update Form -->
                <div class="bg-white p-4 shadow sm:rounded-lg sm:p-8 border border-gray-100">
                    <UpdatePasswordForm class="max-w-xl" />
                </div>

                <!-- Delete Account Form (HRM সিস্টেমে এমপ্লয়িদের অ্যাকাউন্ট ডিলিট করার এক্সেস দিতে না চাইলে এই div টি মুছে বা কমেন্ট করে রাখতে পারেন) -->
                <div class="bg-white p-4 shadow sm:rounded-lg sm:p-8 border border-gray-100">
                    <DeleteUserForm class="max-w-xl" />
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
<template>
    <div class="min-h-screen bg-gray-50 px-4 py-10 sm:py-14">
        <div class="mx-auto w-full max-w-2xl">
            <!-- Company + step -->
            <div class="mb-3 flex items-center justify-between gap-3">
                <span class="truncate text-[15px] font-semibold text-gray-900">{{ $page.props.funnel_company_name || $page.props.system_settings?.app_name }}</span>
                <span class="shrink-0 text-[13px] text-gray-500">Step 5 of 5</span>
            </div>
            <div class="mb-6 grid grid-cols-5 gap-1.5" aria-hidden="true">
                <span v-for="n in 5" :key="n" class="h-1 rounded-full bg-brand-700"></span>
            </div>

            <div class="card">
                <div class="px-6 pt-6 sm:px-8 sm:pt-8">
                    <h1 class="text-xl font-semibold text-gray-900 tracking-tight">{{ $page.props.funnel_company_name || 'Office' }} rules & code of conduct</h1>
                    <p class="mt-1 text-sm leading-relaxed text-gray-500">
                        আমাদের উদ্দেশ্য: একটি সুন্দর ও সুশৃঙ্খল পরিবেশই প্রতিষ্ঠানের আসল শক্তি। এসব নিয়ম চাপ নয়—বরং সম্মান, দায়িত্ববোধ ও একসাথে এগিয়ে চলার মাধ্যম।
                    </p>
                </div>

                <form @submit.prevent="submitRules" class="px-6 py-6 sm:px-8 sm:py-8">
                    <!-- Scrollable rules -->
                    <div class="custom-scrollbar mb-6 h-[460px] overflow-y-auto rounded-md border border-gray-200 px-5 py-4">
                        <ol class="space-y-4 text-sm leading-relaxed text-gray-700">
                            <li class="flex gap-3">
                                <span class="w-5 shrink-0 text-right text-gray-400 tabular-nums">1.</span>
                                <p>গসিপ বা কাজের বাইরের কথাবার্তা অফিস পরিবেশকে নষ্ট করে — এতে জরিমানা বা চাকরিচ্যুতির ঝুঁকি থাকে।</p>
                            </li>

                            <li class="flex gap-3">
                                <span class="w-5 shrink-0 text-right text-gray-400 tabular-nums">2.</span>
                                <p>কারো সাথে মজা করলেও সেটা যেন অপমানজনক বা কষ্টদায়ক না হয়, সেদিকে খেয়াল রাখতে হবে। সুতরাং, কাউকে মজা করে কিছু না বলাই উত্তম।</p>
                            </li>

                            <li class="flex gap-3">
                                <span class="w-5 shrink-0 text-right text-gray-400 tabular-nums">3.</span>
                                <p>আমরা শুধুমাত্র <strong class="font-semibold">A-Player</strong>-এর সাথে কাজ করতে পছন্দ করি—যারা ভালো আচরণ ও ভালো রেজাল্ট—দু’টোকেই গুরুত্ব দেয়। B-Player (শুধু কালচার) ও C-Player (শুধু রেজাল্ট) নয়, আমরা চাই ভালো ব্যবহার আর বেটার রেজাল্ট একসাথে হোক।</p>
                            </li>

                            <li class="flex gap-3">
                                <span class="w-5 shrink-0 text-right text-gray-400 tabular-nums">4.</span>
                                <p>আপনার যদি পদোন্নতি হয় তাহলে, সেলারি আপডেট লেটার হাতে পাওয়ার আগ পর্যন্ত পূর্বের স্যালারি অব্যাহত থাকবে। সেলারি আপডেট লেটার হাতে পেতে সর্বনিম্ন একমাস এবং সর্বোচ্চ তিনবার সময় লাগতে পারে।</p>
                            </li>

                            <li class="flex gap-3">
                                <span class="w-5 shrink-0 text-right text-gray-400 tabular-nums">5.</span>
                                <p>টানা তিন দিন দেরি করলে একদিন অনুপস্থিত (Absent) হিসেবে গণ্য হবে এবং হাজিরা খাতায় সিগনেচার না থাকলে সেটিও Absent হিসেবে ধরা হবে।</p>
                            </li>

                            <li class="flex gap-3">
                                <span class="w-5 shrink-0 text-right text-gray-400 tabular-nums">6.</span>
                                <div class="notice notice-warn flex-1">
                                    <p>চাকরি ছাড়ার কমপক্ষে ২ মাস আগে জানাতে হবে। তা না হলে বেতনের সমপরিমাণ টাকা কর্তন করা হতে পারে। আর যদি কেউ পূর্বে না জানিয়ে ইচ্ছাকৃতভাবে এমন আচরণ করেন, যাতে তাকে দ্রুত ফায়ার করতে হয়—তাহলে সেটা "নিজ ইচ্ছায় ফায়ার" ধরা হবে এবং তার বেতনের সমপরিমাণ টাকা কর্তন করা হবে।</p>
                                    <p class="mt-2 text-[13px] text-amber-800">(যদি আপনার কোনো জরুরি প্রয়োজনে চাকরি ছাড়তে হয়, দয়া করে আমাদের সঙ্গে খোলামেলা আলোচনা করুন। আমরা ইনশাআল্লাহ সহযোগিতার সর্বোচ্চ চেষ্টা করব)</p>
                                </div>
                            </li>

                            <li class="flex gap-3">
                                <span class="w-5 shrink-0 text-right text-gray-400 tabular-nums">7.</span>
                                <p>সিনিয়র বা টিম লিডারের কমান্ড অনুসরণ করা সম্মিলিত কাজের জন্য আবশ্যক। অফিস থেকে বাইরে যেতে হলে সংশ্লিষ্ট ব্যক্তির অনুমতি নিতে হবে।</p>
                            </li>

                            <li class="flex gap-3">
                                <span class="w-5 shrink-0 text-right text-gray-400 tabular-nums">8.</span>
                                <p>অফিসে ভুল হতেই পারে, কিন্তু ভুল হলে তা স্বীকার করে সমাধান করার চেষ্টা করা প্রত্যেকের দায়িত্ব।</p>
                            </li>

                            <li class="flex gap-3">
                                <span class="w-5 shrink-0 text-right text-gray-400 tabular-nums">9.</span>
                                <p>অফিস মিটিং চলাকালীন মোবাইল ব্যবহার নিষিদ্ধ। সকলকে নোট নিয়ে মনোযোগসহকারে অংশগ্রহণ করতে হবে।</p>
                            </li>

                            <li class="flex gap-3">
                                <span class="w-5 shrink-0 text-right text-gray-400 tabular-nums">10.</span>
                                <p>অফিসের সম্পদ আপনার আমার সবার সম্পদ। তাই সেগুলো নষ্ট বা অপচয় করা যাবে না, তাহলে ফাইন হতে পারে। কাজ শেষে সবসময় ডিভাইস shutdown ও power cable disconnect করে যেতে হবে। রুমে কেউ না থাকলে বের হওয়ার সময় লাইট ও ফ্যান বন্ধ করে যাওয়া আবশ্যক।</p>
                            </li>

                            <li class="flex gap-3">
                                <span class="w-5 shrink-0 text-right text-gray-400 tabular-nums">11.</span>
                                <p>নিজের ডেস্ককে পরিপাটি রাখা শুধু দায়িত্ব নয়, আপনার পরিচয়ের অংশ। নিয়মিত অবহেলার ক্ষেত্রে প্রতিষ্ঠান থেকে সচেতন করার উপযোগী পদক্ষেপ নেওয়া হবে। ব্যক্তিগত কাজ ডেস্কে অনুমতি ছাড়া করা যাবে না এবং ডেস্কে বসে ১ মিনিটের বেশি পার্সোনাল কল অথবা মেসেজ করা যাবেনা।</p>
                            </li>

                            <li class="flex gap-3">
                                <span class="w-5 shrink-0 text-right text-gray-400 tabular-nums">12.</span>
                                <p>অফিসে নামাজ আদায় করার পরিবেশ আছে — এটি শুধু ধর্মীয় দায়িত্ব নয়, আমাদের সংস্কৃতির অংশ।</p>
                            </li>

                            <li class="flex gap-3">
                                <span class="w-5 shrink-0 text-right text-gray-400 tabular-nums">13.</span>
                                <p>প্রাক্তন কর্মীদের (যাদের clearance দেয়া হয়নি) তাদের সঙ্গে অফিসিয়ালভাবে কোনো যোগাযোগ না রাখাই উত্তম।</p>
                            </li>

                            <li class="flex gap-3">
                                <span class="w-5 shrink-0 text-right text-gray-400 tabular-nums">14.</span>
                                <p>মাসে অন্তত ১টি বই পড়া প্রত্যাশিত। কেউ যদি বইটি পড়ে অফিসের দায়িত্বপ্রাপ্ত ব্যক্তিকে তা সুন্দরভাবে বুঝাতে পারে, তাকে <strong class="font-semibold">৳১,০০০ বোনাস</strong> প্রদান করা হবে।</p>
                            </li>

                            <li class="flex gap-3">
                                <span class="w-5 shrink-0 text-right text-gray-400 tabular-nums">15.</span>
                                <div>
                                    <h4 class="font-semibold text-gray-900">ড্রেস কোড (বাধ্যতামূলক):</h4>
                                    <ul class="mt-1.5 list-disc space-y-1 pl-5">
                                        <li><strong class="font-semibold">পুরুষদের জন্য:</strong> কলারযুক্ত ফরমাল পোশাক অথবা পাঞ্জাবি।</li>
                                        <li><strong class="font-semibold">মহিলাদের জন্য:</strong> বোরকা ও হিজাব পরা বাধ্যতামূলক।</li>
                                    </ul>
                                </div>
                            </li>
                        </ol>
                    </div>

                    <!-- Agreement -->
                    <label
                        for="agree"
                        class="mb-6 flex cursor-pointer items-start gap-3 rounded-md border px-4 py-3"
                        :class="form.agreed ? 'border-brand-600 bg-brand-50/50' : 'border-gray-200 hover:bg-gray-50'"
                    >
                        <input id="agree" v-model="form.agreed" type="checkbox" required
                            class="mt-0.5 h-4 w-4 shrink-0 cursor-pointer rounded border-gray-300 text-brand-700 focus:ring-brand-600">
                        <span class="select-none text-sm font-medium text-gray-800">
                            আমি উপরের সকল নিয়মাবলী ও শর্তসমূহ মনোযোগ সহকারে পড়েছি এবং আমি এই সকল নিয়মের প্রতি সম্পূর্ণভাবে সম্মত।
                        </span>
                    </label>

                    <div class="flex justify-end">
                        <button type="submit" :disabled="!form.agreed || form.processing" class="btn btn-primary w-full sm:w-auto">
                            <span v-if="form.processing">Submitting application…</span>
                            <span v-else>I agree, submit application</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>

<script setup>
import { useForm } from '@inertiajs/vue3';

const form = useForm({ 
    agreed: false,
    answers: {
        'Office Rules & NDA': 'I have read and completely agreed to all the rules.'
    }
});

const submitRules = () => {
    if (form.agreed) {
        form.post(route('candidate.process_rules'), {
            preserveScroll: true
        });
    }
};
</script>

<style scoped>
/* Clean & minimal scrollbar */
.custom-scrollbar::-webkit-scrollbar {
    width: 8px;
}
.custom-scrollbar::-webkit-scrollbar-track {
    background: transparent;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
    background: #cbd5e1; 
    border-radius: 10px;
}
.custom-scrollbar::-webkit-scrollbar-thumb:hover {
    background: #94a3b8; 
}
</style>
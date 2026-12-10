<script setup>
defineProps({
    label: { type: String, required: true },
});
defineEmits(['prev', 'next']);
</script>

<template>
    <div class="inline-flex items-center h-12 rounded-2xl border border-gray-200 bg-white shadow-sm overflow-hidden shrink-0">
        <button type="button" @click="$emit('prev')" title="Previous month"
            class="h-full w-12 flex items-center justify-center text-gray-600 hover:bg-gray-100 hover:text-gray-900 transition">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"></path></svg>
        </button>
        <div class="h-full px-6 flex items-center gap-2.5 border-x border-gray-200 min-w-[12rem] justify-center">
            <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
            <span class="text-base font-bold text-gray-800 whitespace-nowrap">{{ label }}</span>
        </div>
        <button type="button" @click="$emit('next')" title="Next month"
            class="h-full w-12 flex items-center justify-center text-gray-600 hover:bg-gray-100 hover:text-gray-900 transition">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"></path></svg>
        </button>
    </div>
</template>

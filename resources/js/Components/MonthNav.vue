<script setup>
defineProps({
    label: { type: String, required: true },
});
defineEmits(['prev', 'next']);
</script>

<template>
    <div class="inline-flex items-center h-9 rounded-md border border-gray-300 bg-white shadow-xs overflow-hidden shrink-0">
        <button type="button" @click="$emit('prev')" title="Previous month" aria-label="Previous month"
            class="h-full w-9 flex items-center justify-center text-gray-500 hover:bg-gray-50 hover:text-gray-900">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"></path></svg>
        </button>
        <div class="h-full px-3 flex items-center justify-center border-x border-gray-200 min-w-[9.5rem]">
            <span class="text-sm font-medium text-gray-900 whitespace-nowrap tabular-nums">{{ label }}</span>
        </div>
        <button type="button" @click="$emit('next')" title="Next month" aria-label="Next month"
            class="h-full w-9 flex items-center justify-center text-gray-500 hover:bg-gray-50 hover:text-gray-900">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"></path></svg>
        </button>
    </div>
</template>

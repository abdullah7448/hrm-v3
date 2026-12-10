<script setup>
defineProps({
    kpis: { type: Array, default: () => [] },
});

const style = {
    met: { card: 'border-emerald-200 bg-emerald-50/60', badge: 'bg-emerald-100 text-emerald-700', label: 'Target met' },
    near: { card: 'border-amber-200 bg-amber-50/60', badge: 'bg-amber-100 text-amber-700', label: 'Close' },
    missed: { card: 'border-rose-200 bg-rose-50/60', badge: 'bg-rose-100 text-rose-700', label: 'Below target' },
    none: { card: 'border-gray-200 bg-gray-50', badge: 'bg-gray-100 text-gray-500', label: 'No data' },
};
</script>

<template>
    <div class="grid grid-cols-2 lg:grid-cols-3 gap-3">
        <div v-for="k in kpis" :key="k.key" class="rounded-2xl border p-4" :class="style[k.status].card">
            <div class="flex items-start justify-between gap-2">
                <span class="text-xs font-bold text-gray-600">{{ k.label }}</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold whitespace-nowrap" :class="style[k.status].badge">{{ style[k.status].label }}</span>
            </div>
            <div class="text-2xl font-black text-gray-900 mt-1">
                {{ k.value === null ? '--' : k.value }}<span v-if="k.value !== null" class="text-sm font-bold text-gray-500">{{ k.unit }}</span>
            </div>
            <div class="text-[11px] text-gray-400 mt-0.5">
                Target {{ k.higher_is_better ? '≥' : '≤' }} {{ k.target }}{{ k.unit }}
            </div>
            <p class="text-[11px] text-gray-500 mt-1.5 leading-snug">{{ k.detail }}</p>
        </div>
    </div>
</template>

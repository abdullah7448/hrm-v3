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
        <div v-for="k in kpis" :key="k.key" class="stat">
            <div class="flex items-start justify-between gap-2">
                <span class="stat-label">{{ k.label }}</span>
                <span class="badge" :class="{ met: 'badge-green', near: 'badge-yellow', missed: 'badge-red', none: 'badge-gray' }[k.status]">{{ style[k.status].label }}</span>
            </div>
            <div class="stat-value">
                {{ k.value === null ? '--' : k.value }}<span v-if="k.value !== null" class="text-sm font-normal text-gray-500">{{ k.unit }}</span>
            </div>
            <div class="stat-meta">
                Target {{ k.higher_is_better ? '≥' : '≤' }} {{ k.target }}{{ k.unit }}
            </div>
            <p class="mt-1.5 text-xs text-gray-500 leading-snug">{{ k.detail }}</p>
        </div>
    </div>
</template>

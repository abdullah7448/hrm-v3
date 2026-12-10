<script setup>
defineProps({
    reports: { type: Array, default: () => [] },
    fields: { type: Array, default: () => [] },
    deletable: { type: Boolean, default: false },
    minDate: { type: String, default: null },
});
defineEmits(['edit', 'delete']);
</script>

<template>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="text-[11px] uppercase tracking-wider text-gray-400 bg-gray-50">
                <tr>
                    <th class="px-4 py-2 text-left">Date</th>
                    <th v-for="f in fields" :key="f.key" class="px-3 py-2 text-right whitespace-nowrap">{{ f.label }}</th>
                    <th v-if="deletable" class="px-4 py-2"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                <tr v-if="!reports.length"><td :colspan="fields.length + 2" class="px-4 py-8 text-center text-gray-400">No reports for this month.</td></tr>
                <tr v-for="r in reports" :key="r.id">
                    <td class="px-4 py-2.5 font-bold text-gray-700 whitespace-nowrap">{{ r.date }}</td>
                    <td v-for="f in fields" :key="f.key" class="px-3 py-2.5 text-right text-gray-700">{{ Number(r.data?.[f.key] ?? 0).toLocaleString() }}</td>
                    <td v-if="deletable" class="px-4 py-2.5 text-right whitespace-nowrap">
                        <template v-if="!minDate || r.date >= minDate">
                            <button type="button" @click="$emit('edit', r)" class="text-xs font-bold text-blue-600 hover:underline mr-3">Edit</button>
                            <button type="button" @click="$emit('delete', r)" class="text-xs font-bold text-rose-600 hover:underline">Delete</button>
                        </template>
                        <span v-else class="text-[11px] text-gray-400">Locked</span>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>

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
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th v-for="f in fields" :key="f.key" class="text-right">{{ f.label }}</th>
                    <th v-if="deletable"></th>
                </tr>
            </thead>
            <tbody>
                <tr v-if="!reports.length"><td :colspan="fields.length + 2" class="empty">No reports for this month.</td></tr>
                <tr v-for="r in reports" :key="r.id">
                    <td class="cell-primary whitespace-nowrap tabular-nums">{{ r.date }}</td>
                    <td v-for="f in fields" :key="f.key" class="text-right tabular-nums">{{ Number(r.data?.[f.key] ?? 0).toLocaleString() }}</td>
                    <td v-if="deletable" class="text-right whitespace-nowrap">
                        <div v-if="!minDate || r.date >= minDate" class="inline-flex gap-1">
                            <button type="button" @click="$emit('edit', r)" class="btn btn-ghost btn-xs">Edit</button>
                            <button type="button" @click="$emit('delete', r)" class="btn btn-danger-ghost btn-xs">Delete</button>
                        </div>
                        <span v-else class="text-xs text-gray-400">Locked</span>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>

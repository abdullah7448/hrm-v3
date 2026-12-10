export const formatKpiValue = (value, format) => {
    if (value === null || value === undefined) return '--';
    const n = Number(value);
    switch (format) {
        case 'percent':
            return `${(n * 100).toFixed(1)}%`;
        case 'bdt':
            return `৳${n.toLocaleString('en-US', { maximumFractionDigits: 0 })}`;
        case 'rating':
            return `${n.toFixed(1)} / 5`;
        default:
            return n.toLocaleString('en-US', { maximumFractionDigits: 2 });
    }
};

export const gradeClass = (grade) => ({
    Excellent: 'bg-emerald-100 text-emerald-700 border-emerald-200',
    Good: 'bg-blue-100 text-blue-700 border-blue-200',
    'Needs improvement': 'bg-amber-100 text-amber-700 border-amber-200',
    Warning: 'bg-rose-100 text-rose-700 border-rose-200',
}[grade] || 'bg-gray-100 text-gray-500 border-gray-200');

export const monthStep = (month, step) => {
    const [y, m] = month.split('-').map(Number);
    const d = new Date(y, m - 1 + step, 1);
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
};

export const performanceStatusText = {
    no_template: 'No KPI role assigned yet. Ask HR to set your KPI role.',
    no_reports: 'No daily work reports this month yet.',
    not_enough_days: 'Not enough report days yet for a performance score.',
    awaiting_rating: 'Waiting for the manager rating for this month.',
};

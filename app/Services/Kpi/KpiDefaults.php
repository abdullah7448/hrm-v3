<?php

namespace App\Services\Kpi;

/**
 * Default KPI rules, taken from the "KPI Rules" tab of the November 2026 KPI report.
 * Each company gets a copy on first use; admins can edit targets/points afterwards.
 *
 * Metric formula types:
 *   per_day           sum(fields) / work data days
 *   ratio             sum(num) / sum(den)
 *   rating            manager rating for one field (1-5)
 *   report_days_ratio report days / present days
 *
 * Format: number | percent | bdt | rating  (percent targets are fractions, e.g. 0.6 = 60%)
 */
class KpiDefaults
{
    public static function rules(): array
    {
        return [
            'attendance' => [
                'attendance_rate' => ['label' => 'Attendance rate (present ÷ scheduled days)', 'target' => 0.95, 'points' => 50, 'format' => 'percent'],
                'on_time_rate' => ['label' => 'On-time rate (on-time ÷ present days)', 'target' => 0.90, 'points' => 30, 'format' => 'percent'],
                'avg_hours' => ['label' => 'Average hours worked per present day', 'target' => 9, 'points' => 20, 'format' => 'number'],
            ],
            'weights' => ['attendance' => 20, 'performance' => 80],
            'min_work_days' => 3,
            'grades' => [
                ['min' => 90, 'label' => 'Excellent'],
                ['min' => 70, 'label' => 'Good'],
                ['min' => 55, 'label' => 'Needs improvement'],
                ['min' => 0, 'label' => 'Warning'],
            ],
            // Carbon day-of-week numbers that are NOT scheduled (0 = Sunday ... 5 = Friday).
            // The source sheet schedules every day of the month, so this starts empty.
            'weekly_off' => [],

            // Tasks & daily work updates. Blended into the performance score with this share (%)
            // when the employee has task/update data; otherwise performance = role metrics only.
            'tasks' => [
                'share' => 25,
                'metrics' => [
                    'completion_rate' => ['label' => 'Task completion (done ÷ due tasks)', 'target' => 0.90, 'points' => 30, 'format' => 'percent'],
                    'on_time_rate' => ['label' => 'On-time delivery (on time ÷ submitted)', 'target' => 0.85, 'points' => 25, 'format' => 'percent'],
                    'avg_rating' => ['label' => 'Average task review rating', 'target' => 5, 'points' => 25, 'format' => 'rating'],
                    'update_days' => ['label' => 'Daily work update days (update days ÷ present days)', 'target' => 0.90, 'points' => 20, 'format' => 'percent'],
                ],
            ],
        ];
    }

    public static function templates(): array
    {
        return [
            [
                'key' => 'telesales',
                'name' => 'Telesales',
                'input_mode' => 'daily_report',
                'fields' => [
                    ['key' => 'calls', 'label' => 'Calls'],
                    ['key' => 'pickups', 'label' => 'Pickup calls'],
                    ['key' => 'orders', 'label' => 'Orders'],
                    ['key' => 'upsell', 'label' => 'Upsell amount (BDT)'],
                    ['key' => 'sales', 'label' => 'Sales amount (BDT)'],
                ],
                'metrics' => [
                    ['key' => 'avg_calls', 'label' => 'Average calls per day', 'type' => 'per_day', 'fields' => ['calls'], 'target' => 100, 'points' => 20, 'format' => 'number'],
                    ['key' => 'pickup_rate', 'label' => 'Pickup rate (pickups ÷ calls)', 'type' => 'ratio', 'num' => ['pickups'], 'den' => ['calls'], 'target' => 0.60, 'points' => 15, 'format' => 'percent'],
                    ['key' => 'avg_orders', 'label' => 'Average orders per day', 'type' => 'per_day', 'fields' => ['orders'], 'target' => 10, 'points' => 30, 'format' => 'number'],
                    ['key' => 'pickup_to_order', 'label' => 'Pickup-to-order rate (orders ÷ pickups)', 'type' => 'ratio', 'num' => ['orders'], 'den' => ['pickups'], 'target' => 0.15, 'points' => 15, 'format' => 'percent'],
                    ['key' => 'avg_sales', 'label' => 'Average sales per day (BDT)', 'type' => 'per_day', 'fields' => ['sales'], 'target' => 15000, 'points' => 20, 'format' => 'bdt'],
                ],
            ],
            [
                'key' => 'hr_hiring',
                'name' => 'HR hiring',
                'input_mode' => 'daily_report',
                'fields' => [
                    ['key' => 'candidates', 'label' => 'Candidates received'],
                    ['key' => 'calls', 'label' => 'Calls made'],
                    ['key' => 'confirmed', 'label' => 'Interviews confirmed'],
                    ['key' => 'attended', 'label' => 'Interviews attended'],
                    ['key' => 'hired', 'label' => 'Hired'],
                    ['key' => 'rejected', 'label' => 'Rejected'],
                    ['key' => 'pending', 'label' => 'Pending'],
                ],
                'metrics' => [
                    ['key' => 'avg_calls', 'label' => 'Average calls made per day', 'type' => 'per_day', 'fields' => ['calls'], 'target' => 50, 'points' => 20, 'format' => 'number'],
                    ['key' => 'avg_confirmed', 'label' => 'Average interviews confirmed per day', 'type' => 'per_day', 'fields' => ['confirmed'], 'target' => 5, 'points' => 20, 'format' => 'number'],
                    ['key' => 'interview_attendance', 'label' => 'Interview attendance rate (attended ÷ confirmed)', 'type' => 'ratio', 'num' => ['attended'], 'den' => ['confirmed'], 'target' => 0.50, 'points' => 20, 'format' => 'percent'],
                    ['key' => 'avg_hires', 'label' => 'Average hires per day', 'type' => 'per_day', 'fields' => ['hired'], 'target' => 1, 'points' => 25, 'format' => 'number'],
                    ['key' => 'avg_candidates', 'label' => 'Average candidates received per day', 'type' => 'per_day', 'fields' => ['candidates'], 'target' => 100, 'points' => 15, 'format' => 'number'],
                ],
            ],
            [
                'key' => 'messaging',
                'name' => 'Messaging & leads',
                'input_mode' => 'daily_report',
                'fields' => [
                    ['key' => 'messages', 'label' => 'Messages handled'],
                    ['key' => 'msg_orders', 'label' => 'Orders from messages'],
                    ['key' => 'msg_sales', 'label' => 'Message sales (BDT)'],
                    ['key' => 'leads_assigned', 'label' => 'Leads assigned'],
                    ['key' => 'leads_confirmed', 'label' => 'Leads confirmed'],
                    ['key' => 'lead_sales', 'label' => 'Lead sales (BDT)'],
                ],
                'metrics' => [
                    ['key' => 'avg_messages', 'label' => 'Average messages handled per day', 'type' => 'per_day', 'fields' => ['messages'], 'target' => 150, 'points' => 15, 'format' => 'number'],
                    ['key' => 'msg_to_order', 'label' => 'Message-to-order rate (orders ÷ messages)', 'type' => 'ratio', 'num' => ['msg_orders'], 'den' => ['messages'], 'target' => 0.03, 'points' => 20, 'format' => 'percent'],
                    ['key' => 'lead_confirm', 'label' => 'Lead confirm rate (confirmed ÷ assigned)', 'type' => 'ratio', 'num' => ['leads_confirmed'], 'den' => ['leads_assigned'], 'target' => 0.80, 'points' => 20, 'format' => 'percent'],
                    ['key' => 'avg_orders', 'label' => 'Average orders per day (message orders + confirmed leads)', 'type' => 'per_day', 'fields' => ['msg_orders', 'leads_confirmed'], 'target' => 8, 'points' => 20, 'format' => 'number'],
                    ['key' => 'avg_sales', 'label' => 'Average sales per day (BDT, messages + leads)', 'type' => 'per_day', 'fields' => ['msg_sales', 'lead_sales'], 'target' => 10000, 'points' => 25, 'format' => 'bdt'],
                ],
            ],
            [
                'key' => 'courier',
                'name' => 'Courier follow-up',
                'input_mode' => 'daily_report',
                'fields' => [
                    ['key' => 'followups', 'label' => 'Follow-ups'],
                    ['key' => 'parcels', 'label' => 'Parcels followed'],
                    ['key' => 'delivered', 'label' => 'Delivered'],
                    ['key' => 'partial', 'label' => 'Partial'],
                    ['key' => 'cancelled', 'label' => 'Cancelled'],
                    ['key' => 'pending', 'label' => 'Still pending'],
                ],
                'metrics' => [
                    ['key' => 'avg_followups', 'label' => 'Parcel follow-ups per working day', 'type' => 'per_day', 'fields' => ['followups'], 'target' => 20, 'points' => 25, 'format' => 'number'],
                    ['key' => 'delivered_rate', 'label' => 'Parcels fully delivered (of parcels followed up)', 'type' => 'ratio', 'num' => ['delivered'], 'den' => ['parcels'], 'target' => 0.60, 'points' => 25, 'format' => 'percent'],
                    ['key' => 'saved_rate', 'label' => 'Parcels saved: delivered + partial (of parcels followed up)', 'type' => 'ratio', 'num' => ['delivered', 'partial'], 'den' => ['parcels'], 'target' => 0.70, 'points' => 20, 'format' => 'percent'],
                    ['key' => 'closed_rate', 'label' => 'Parcels closed, not left pending (of parcels followed up)', 'type' => 'ratio', 'num' => ['delivered', 'partial', 'cancelled'], 'den' => ['parcels'], 'target' => 0.85, 'points' => 15, 'format' => 'percent'],
                    ['key' => 'report_days', 'label' => 'Report days (report days ÷ present days)', 'type' => 'report_days_ratio', 'target' => 0.95, 'points' => 15, 'format' => 'percent'],
                ],
            ],
            [
                'key' => 'manager_assessment',
                'name' => 'Manager assessment',
                'input_mode' => 'manager_rating',
                'fields' => [
                    ['key' => 'quality', 'label' => 'Quality of work and results'],
                    ['key' => 'ownership', 'label' => 'Ownership: handles the work independently'],
                    ['key' => 'speed', 'label' => 'Speed and meeting deadlines'],
                    ['key' => 'reporting', 'label' => 'Reporting and coordination with the team'],
                    ['key' => 'problem_solving', 'label' => 'Problem solving'],
                ],
                'metrics' => [
                    ['key' => 'quality', 'label' => 'Quality of work and results (rating out of 5)', 'type' => 'rating', 'field' => 'quality', 'target' => 5, 'points' => 20, 'format' => 'rating'],
                    ['key' => 'ownership', 'label' => 'Ownership: handles the work independently (rating out of 5)', 'type' => 'rating', 'field' => 'ownership', 'target' => 5, 'points' => 20, 'format' => 'rating'],
                    ['key' => 'speed', 'label' => 'Speed and meeting deadlines (rating out of 5)', 'type' => 'rating', 'field' => 'speed', 'target' => 5, 'points' => 20, 'format' => 'rating'],
                    ['key' => 'reporting', 'label' => 'Reporting and coordination with the team (rating out of 5)', 'type' => 'rating', 'field' => 'reporting', 'target' => 5, 'points' => 20, 'format' => 'rating'],
                    ['key' => 'problem_solving', 'label' => 'Problem solving (rating out of 5)', 'type' => 'rating', 'field' => 'problem_solving', 'target' => 5, 'points' => 20, 'format' => 'rating'],
                ],
            ],
        ];
    }
}

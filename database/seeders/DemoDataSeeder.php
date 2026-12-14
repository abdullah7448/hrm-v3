<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\KpiTemplate;
use App\Models\User;
use App\Services\Kpi\KpiService;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Local demo data. Run after DatabaseSeeder:
 *   php artisan db:seed --class=DemoDataSeeder
 *
 * Every demo employee logs in with password: password
 */
class DemoDataSeeder extends Seeder
{
    private array $firstNames = ['Rahim', 'Karim', 'Nusrat', 'Farhana', 'Tanvir', 'Sabbir', 'Mehedi', 'Sumaiya', 'Arif', 'Jannat', 'Rakib', 'Tania', 'Imran', 'Mitu', 'Shakil', 'Rumana', 'Hasan', 'Lamia', 'Sohel', 'Puja', 'Fahim', 'Nadia', 'Rifat', 'Sadia', 'Asif', 'Moushumi', 'Zahid', 'Afroza', 'Nayeem', 'Sharmin'];

    private array $lastNames = ['Ahmed', 'Hossain', 'Islam', 'Rahman', 'Chowdhury', 'Akter', 'Khan', 'Uddin', 'Sarkar', 'Das', 'Begum', 'Mia', 'Roy', 'Haque', 'Karim'];

    /** department => [designations, kpi template key, salary range] */
    private array $departments = [
        'Sales' => [['Telesales Executive', 'Senior Telesales Executive', 'Sales Team Lead'], 'telesales', [15000, 35000]],
        'HR' => [['HR Executive', 'Recruitment Officer'], 'hr_hiring', [20000, 40000]],
        'Marketing' => [['Social Media Executive', 'Content Writer', 'Graphic Designer'], 'messaging', [18000, 45000]],
        'Operations' => [['Delivery Coordinator', 'Courier Executive'], 'courier', [14000, 28000]],
        'IT' => [['Web Developer', 'Laravel Developer', 'QA Engineer'], 'manager_assessment', [30000, 80000]],
    ];

    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->error('DemoDataSeeder creates fake employees with a known password and must not run in production.');

            return;
        }

        mt_srand(20261214); // repeatable data
        $password = Hash::make('password');
        $today = Carbon::today();

        // Global email template used by "Send Mail"
        DB::table('email_templates')->updateOrInsert(['key' => 'employee_mail'], [
            'subject' => 'Message from HR - {company}',
            'body' => "Dear {name},\n\nThis is a message from the HR team.\n\nRegards,\nHR Department",
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('system_settings')->updateOrInsert(['key' => 'app_name'], ['value' => 'BluHRM', 'created_at' => now(), 'updated_at' => now()]);

        $superAdminId = User::where('email', 'admin@whexsoft.com')->value('id');
        $empCounter = 0;

        foreach (Company::orderBy('id')->get() as $ci => $company) {
            $prefix = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $company->name), 0, 2));
            $slug = strtolower(preg_replace('/[^A-Za-z0-9]/', '', $company->name));
            $admin = User::where('company_id', $company->id)->role('Company Admin')->first();
            $adminId = $admin?->id ?? $superAdminId;

            $company->update(['domain' => $slug . '.test']);

            // ---------- Shifts ----------
            $morning = $this->upsertGetId('shifts', ['company_id' => $company->id, 'name' => 'Morning Shift'], [
                'in_time' => '09:00:00', 'out_time' => '18:00:00', 'grace_minutes' => 10, 'is_active' => 1, 'description' => 'Regular office hours',
            ]);
            $evening = $this->upsertGetId('shifts', ['company_id' => $company->id, 'name' => 'Evening Shift'], [
                'in_time' => '14:00:00', 'out_time' => '22:00:00', 'grace_minutes' => 10, 'is_active' => 1, 'description' => 'Support / sales evening team',
            ]);
            if ($admin) {
                $admin->update(['shift_id' => $morning, 'shift_type' => 'morning', 'emp_id' => $prefix . '-000', 'designation' => 'HR Manager', 'department' => 'HR', 'phone' => '01700' . str_pad((string) ($ci * 1000), 6, '0', STR_PAD_LEFT)]);
            }

            // ---------- Departments ----------
            foreach (array_keys($this->departments) as $dept) {
                $deptId = $this->upsertGetId('departments', ['company_id' => $company->id, 'name' => $dept, 'parent_id' => null], []);
                if ($dept === 'Sales') {
                    $this->upsertGetId('departments', ['company_id' => $company->id, 'name' => 'Telesales', 'parent_id' => $deptId], []);
                    $this->upsertGetId('departments', ['company_id' => $company->id, 'name' => 'Corporate Sales', 'parent_id' => $deptId], []);
                }
            }

            // ---------- Positions ----------
            foreach (['Web Developer', 'Graphic Designer', 'Telesales Executive', 'HR Executive', 'Content Writer'] as $title) {
                $this->upsertGetId('positions', ['company_id' => $company->id, 'title' => $title], ['questions' => json_encode([]), 'is_active' => 1]);
            }

            // ---------- Company questions ----------
            foreach ([
                ['What is the capital of Bangladesh?', ['Dhaka', 'Chattogram', 'Sylhet', 'Khulna'], 'iq', null],
                ['How do you handle an angry customer on a call?', ['Stay calm and listen', 'Hang up', 'Argue', 'Transfer immediately'], 'departmental', 'Telesales Executive'],
                ['Which tag is used for the largest heading in HTML?', ['<h1>', '<h6>', '<head>', '<title>'], 'departmental', 'Web Developer'],
            ] as [$text, $options, $cat, $dept]) {
                $this->upsertGetId('questions', ['company_id' => $company->id, 'question_text' => $text], ['type' => 'mcq', 'options' => json_encode($options), 'category' => $cat, 'department' => $dept]);
            }

            // ---------- KPI defaults ----------
            app(KpiService::class)->ensureDefaults($company->id);
            $templates = KpiTemplate::where('company_id', $company->id)->get()->keyBy('key');

            // ---------- Employees ----------
            $employees = collect();
            $deptNames = array_keys($this->departments);
            for ($i = 1; $i <= 12; $i++) {
                $empCounter++;
                $dept = $deptNames[($i - 1) % count($deptNames)];
                [$designations, $tplKey, [$minSal, $maxSal]] = $this->departments[$dept];
                $first = $this->firstNames[($empCounter - 1) % count($this->firstNames)];
                $last = $this->lastNames[mt_rand(0, count($this->lastNames) - 1)];
                $status = $i === 11 ? 'fired' : ($i === 12 ? 'resigned' : 'active');
                $isEvening = $dept === 'Sales' && $i % 2 === 0;
                $empId = sprintf('%s-%03d', $prefix, $i);

                $user = User::updateOrCreate(
                    ['email' => strtolower($first . '.' . $last . $empCounter) . '@' . $slug . '.test'],
                    [
                        'name' => "$first $last",
                        'password' => $password,
                        'company_id' => $company->id,
                        'emp_id' => $empId,
                        'phone' => '017' . str_pad((string) mt_rand(10000000, 99999999), 8, '0'),
                        'designation' => $designations[mt_rand(0, count($designations) - 1)],
                        'department' => $dept,
                        'basic_salary' => round(mt_rand($minSal, $maxSal) / 500) * 500,
                        'joining_date' => $today->copy()->subDays(mt_rand(60, 900))->toDateString(),
                        'shift_id' => $isEvening ? $evening : $morning,
                        'shift_type' => $isEvening ? 'evening' : 'morning',
                        'tipsoi_identifier' => $empId,
                        'rfid' => (string) mt_rand(1000000000, 9999999999),
                        'kpi_template_id' => $templates[$tplKey]->id ?? null,
                        'is_active' => $status === 'active',
                        'employment_status' => $status,
                    ]
                );
                $user->forceFill(['email_verified_at' => now()])->save();
                $user->syncRoles(['Employee']);
                $employees->push($user);
            }

            $active = $employees->where('employment_status', 'active')->values();

            // ---------- Attendance (1 Nov -> today, Friday off) ----------
            $start = $today->copy()->subMonthNoOverflow()->startOfMonth();
            $rows = [];
            foreach ($employees as $emp) {
                $shiftIn = $emp->shift_type === 'evening' ? '14:00' : '09:00';
                $shiftOut = $emp->shift_type === 'evening' ? '22:00' : '18:00';
                $until = $emp->employment_status === 'active' ? $today : $today->copy()->subDays(20);
                foreach (CarbonPeriod::create($start, $until) as $day) {
                    if ($day->isFriday() || mt_rand(1, 100) <= 6) {
                        continue; // weekly off / absent
                    }
                    $roll = mt_rand(1, 100);
                    $lateMins = $roll <= 15 ? mt_rand(11, 75) : mt_rand(-20, 9);
                    $in = Carbon::parse($day->toDateString() . ' ' . $shiftIn)->addMinutes($lateMins)->addSeconds(mt_rand(0, 59));
                    $isToday = $day->isSameDay($today);
                    $out = $isToday ? null : Carbon::parse($day->toDateString() . ' ' . $shiftOut)->addMinutes(mt_rand(-25, 60));
                    $isLate = $lateMins > 10;
                    $rows[] = [
                        'uid' => (string) Str::uuid(),
                        'company_id' => $company->id,
                        'user_id' => $emp->id,
                        'person_identifier' => $emp->tipsoi_identifier,
                        'date' => $day->toDateString(),
                        'check_in' => $in->format('H:i:s'),
                        'check_out' => $out?->format('H:i:s'),
                        'ip_address' => '192.168.1.' . mt_rand(2, 250),
                        'late_reason' => $isLate && mt_rand(0, 1) ? collect(['Traffic jam', 'Bus was late', 'Rain', 'Doctor appointment'])->random() : null,
                        'is_late_approved' => $isLate && mt_rand(1, 100) <= 30 ? 1 : 0,
                        'working_minutes' => $out ? $in->diffInMinutes($out) : null,
                        'status' => $isLate ? 'late' : 'present',
                        'device_identifier' => mt_rand(0, 1) ? 'TIPSOI-' . $prefix . '-01' : 'web',
                        'punch_type' => null,
                        'logged_time' => $in->toDateTimeString(),
                        'sync_time' => $in->toDateTimeString(),
                        'created_at' => $in->toDateTimeString(),
                        'updated_at' => ($out ?? $in)->toDateTimeString(),
                    ];
                }
            }
            DB::table('attendances')->where('company_id', $company->id)->delete();
            foreach (array_chunk($rows, 500) as $chunk) {
                DB::table('attendances')->insert($chunk);
            }

            // ---------- Leaves ----------
            DB::table('leaves')->where('company_id', $company->id)->delete();
            foreach ($active->random(min(7, $active->count())) as $k => $emp) {
                $s = $today->copy()->subDays(mt_rand(-10, 35));
                DB::table('leaves')->insert([
                    'company_id' => $company->id, 'user_id' => $emp->id,
                    'leave_type' => collect(['Sick Leave', 'Casual Leave', 'Annual Leave', 'Emergency Leave'])->random(),
                    'start_date' => $s->toDateString(), 'end_date' => $s->copy()->addDays(mt_rand(0, 2))->toDateString(),
                    'reason' => collect(['Fever and cold', 'Family program', 'Personal work', 'Medical checkup', 'Village visit'])->random(),
                    'status' => $s->isFuture() ? 'pending' : collect(['approved', 'approved', 'rejected', 'pending'])->random(),
                    'created_at' => $s->copy()->subDays(2), 'updated_at' => now(),
                ]);
            }

            // ---------- Payroll (last month) ----------
            $lastMonth = $today->copy()->subMonthNoOverflow();
            foreach ($active as $emp) {
                $days = $lastMonth->daysInMonth;
                $basic = (float) $emp->basic_salary;
                $present = DB::table('attendances')->where('user_id', $emp->id)->whereYear('date', $lastMonth->year)->whereMonth('date', $lastMonth->month)->count();
                $late = DB::table('attendances')->where('user_id', $emp->id)->whereYear('date', $lastMonth->year)->whereMonth('date', $lastMonth->month)->where('status', 'late')->count();
                $fridays = collect(CarbonPeriod::create($lastMonth->copy()->startOfMonth(), $lastMonth->copy()->endOfMonth()))->filter->isFriday()->count();
                $absent = max(0, $days - $fridays - $present);
                $received = round($basic / $days * ($days - $absent), 2);
                $bonus = $absent === 0 ? 2000 : 0;
                $fine = $late >= 3 ? round($basic / $days * intdiv($late, 3), 2) : 0;
                DB::table('payrolls')->updateOrInsert(
                    ['user_id' => $emp->id, 'month_year' => $lastMonth->format('Y-m')],
                    [
                        'company_id' => $company->id, 'day_count' => $days, 'active_days' => $present, 'late_days' => $late,
                        'absent_days' => $absent, 'basic_salary' => $basic, 'received_basic_salary' => $received,
                        'attendance_bonus' => $bonus, 'normal_fine' => $fine, 'payment_address' => mt_rand(0, 1) ? 'Cash' : 'bKash',
                        'net_salary' => max(0, $received + $bonus - $fine), 'created_at' => now(), 'updated_at' => now(),
                    ]
                );
            }

            // ---------- Tasks & work updates ----------
            DB::table('work_updates')->where('company_id', $company->id)->delete();
            DB::table('tasks')->where('company_id', $company->id)->delete();
            $taskTitles = ['Prepare monthly sales report', 'Call pending leads list', 'Update product catalogue', 'Design Facebook campaign banner', 'Fix checkout page bug', 'Interview 5 candidates', 'Reconcile courier COD', 'Write blog post on new offer', 'Clean up CRM duplicates', 'Train new joiners'];
            foreach ($active as $emp) {
                foreach (range(1, mt_rand(3, 5)) as $t) {
                    $status = collect(['pending', 'in_progress', 'submitted', 'reviewed', 'reviewed'])->random();
                    $created = $today->copy()->subDays(mt_rand(1, 40));
                    $reviewed = $status === 'reviewed';
                    $taskId = DB::table('tasks')->insertGetId([
                        'company_id' => $company->id, 'assigned_to' => $emp->id, 'created_by' => $t === 1 ? $emp->id : $adminId,
                        'title' => $taskTitles[mt_rand(0, count($taskTitles) - 1)], 'description' => 'Demo task generated for testing.',
                        'priority' => collect(['low', 'medium', 'high'])->random(), 'source' => $t === 1 ? 'self' : 'assigned',
                        'due_date' => $created->copy()->addDays(mt_rand(2, 10))->toDateString(), 'status' => $status,
                        'progress' => match ($status) { 'pending' => 0, 'in_progress' => mt_rand(10, 90), default => 100 },
                        'submitted_at' => in_array($status, ['submitted', 'reviewed']) ? $created->copy()->addDays(2) : null,
                        'submission_note' => in_array($status, ['submitted', 'reviewed']) ? 'Done, please check.' : null,
                        'rating' => $reviewed ? mt_rand(2, 5) : null, 'review_note' => $reviewed ? 'Good work.' : null,
                        'reviewed_at' => $reviewed ? $created->copy()->addDays(3) : null, 'reviewed_by' => $reviewed ? $adminId : null,
                        'created_at' => $created, 'updated_at' => $created,
                    ]);
                    if ($status !== 'pending') {
                        DB::table('work_updates')->insert([
                            'company_id' => $company->id, 'user_id' => $emp->id, 'task_id' => $taskId,
                            'date' => $created->copy()->addDay()->toDateString(), 'content' => 'Worked on this task and made progress.',
                            'progress' => mt_rand(20, 100), 'created_at' => $created, 'updated_at' => $created,
                        ]);
                    }
                }
            }

            // ---------- KPI daily reports & monthly reviews ----------
            DB::table('kpi_daily_reports')->where('company_id', $company->id)->delete();
            foreach ($active as $emp) {
                $tpl = $templates->firstWhere('id', $emp->kpi_template_id);
                if (! $tpl) {
                    continue;
                }
                if ($tpl->input_mode === 'daily_report') {
                    foreach (CarbonPeriod::create($today->copy()->subDays(30), $today->copy()->subDay()) as $day) {
                        if ($day->isFriday()) {
                            continue;
                        }
                        DB::table('kpi_daily_reports')->insert([
                            'company_id' => $company->id, 'user_id' => $emp->id, 'kpi_template_id' => $tpl->id,
                            'date' => $day->toDateString(), 'data' => json_encode($this->kpiData($tpl->fields)),
                            'created_at' => $day, 'updated_at' => $day,
                        ]);
                    }
                }
                foreach ([$lastMonth->format('Y-m')] as $month) {
                    $ratingFields = $templates['manager_assessment']->fields ?? [];
                    DB::table('kpi_monthly_reviews')->updateOrInsert(
                        ['company_id' => $company->id, 'user_id' => $emp->id, 'month' => $month],
                        ['ratings' => json_encode(collect($ratingFields)->mapWithKeys(fn ($f) => [$f['key'] => mt_rand(2, 5)])->all()),
                         'note' => 'Monthly review (demo).', 'on_leave' => 0, 'reviewed_by' => $adminId, 'created_at' => now(), 'updated_at' => now()]
                    );
                }
            }

            // ---------- Referral links ----------
            foreach ($active->take(2) as $emp) {
                DB::table('application_referral_links')->updateOrInsert(
                    ['slug' => Str::slug($emp->name) . '-' . $emp->id],
                    ['company_id' => $company->id, 'user_id' => $emp->id, 'person_name' => $emp->name, 'role_label' => $emp->designation, 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()]
                );
            }

            // ---------- Candidates ----------
            foreach (range(1, 8) as $c) {
                $first = $this->firstNames[mt_rand(0, count($this->firstNames) - 1)];
                $last = $this->lastNames[mt_rand(0, count($this->lastNames) - 1)];
                $candidateId = $this->upsertGetId('candidates', ['email' => strtolower("applicant{$c}.{$slug}@example.test")], [
                    'company_id' => $company->id, 'name' => "$first $last", 'phone' => '018' . mt_rand(10000000, 99999999),
                    'position' => collect(['Web Developer', 'Graphic Designer', 'Telesales Executive', 'HR Executive', 'Content Writer'])->random(),
                    'iq_score' => mt_rand(40, 95), 'department_score' => mt_rand(30, 95),
                    'status' => collect(['Pending', 'Pending', 'Pending', 'Rejected', 'Approved'])->random(),
                ]);
                DB::table('candidate_assessments')->updateOrInsert(['candidate_id' => $candidateId], [
                    'answers' => json_encode(['iq' => ['q1' => '32'], 'departmental' => ['q1' => 'Stay calm and listen']]),
                    'score' => mt_rand(40, 95), 'created_at' => now(), 'updated_at' => now(),
                ]);
            }

            // ---------- Biometric device & logs ----------
            $deviceId = $this->upsertGetId('biometric_devices', ['cloud_id' => 'TIPSOI-' . $prefix . '-01'], [
                'company_id' => $company->id, 'name' => $company->name . ' Main Gate', 'serial_number' => 'SN' . mt_rand(100000, 999999),
                'model_name' => 'Tipsoi F500', 'ip_address' => '192.168.1.' . (200 + $ci), 'location' => 'Main entrance',
                'protocol' => 'websocket', 'is_active' => 1, 'is_online' => $ci === 0 ? 1 : 0,
                'last_seen_at' => now()->subMinutes(mt_rand(1, 120)), 'last_punch_at' => now()->subMinutes(mt_rand(1, 60)),
                'total_users_on_device' => $employees->count(),
            ]);
            DB::table('biometric_logs')->where('biometric_device_id', $deviceId)->delete();
            $todayRows = DB::table('attendances')->where('company_id', $company->id)->where('date', $today->toDateString())->get();
            foreach ($todayRows as $r) {
                DB::table('biometric_logs')->insert([
                    'company_id' => $company->id, 'biometric_device_id' => $deviceId, 'user_id' => $r->user_id,
                    'cloud_id' => 'TIPSOI-' . $prefix . '-01', 'enroll_id' => $r->person_identifier,
                    'punch_time' => $today->toDateString() . ' ' . $r->check_in, 'verify_mode' => 'fingerprint',
                    'in_out_mode' => 'in', 'status' => 'processed', 'message' => 'Check-in recorded',
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }

            $this->command?->info("Seeded demo data for {$company->name}: {$employees->count()} employees, " . count($rows) . ' attendance rows');
        }
    }

    private function kpiData(array $fields): array
    {
        $calls = mt_rand(70, 140);
        $pickups = (int) round($calls * mt_rand(45, 75) / 100);
        $orders = (int) round($pickups * mt_rand(8, 22) / 100);
        $presets = [
            'calls' => $calls, 'pickups' => $pickups, 'orders' => $orders,
            'upsell' => mt_rand(0, 5000), 'sales' => $orders * mt_rand(900, 1800),
        ];

        return collect($fields)->mapWithKeys(fn ($f) => [$f['key'] => $presets[$f['key']] ?? mt_rand(0, 25)])->all();
    }

    /** Insert or update a row matched by $match and return its id. */
    private function upsertGetId(string $table, array $match, array $values): int
    {
        $query = DB::table($table);
        foreach ($match as $col => $val) {
            $val === null ? $query->whereNull($col) : $query->where($col, $val);
        }
        $existing = $query->first();
        if ($existing) {
            if ($values) {
                DB::table($table)->where('id', $existing->id)->update($values + ['updated_at' => now()]);
            }

            return $existing->id;
        }

        return DB::table($table)->insertGetId($match + $values + ['created_at' => now(), 'updated_at' => now()]);
    }
}

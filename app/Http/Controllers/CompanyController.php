<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Company;
use App\Models\WebApplication;
use App\Services\EmployeeWebAppSyncService;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth; // 🟢 Auth ফ্যাসাড ইমপোর্ট করা হলো

class CompanyController extends Controller
{
    public function index()
    {
        $companies = Company::with(['webApplications:id,name,is_active,webhook_url'])
            ->latest()
            ->get();

        return Inertia::render('Admin/Companies/Index', [
            'companies' => $companies
        ]);
    }

    // নতুন কোম্পানি যুক্ত করার ফর্ম দেখাবে
    public function create()
    {
        // Only unassigned web applications can be linked to a new company (exclusive per company)
        $webApplications = WebApplication::whereDoesntHave('companies')
            ->orderBy('name')
            ->get(['id', 'name', 'app_url', 'webhook_url', 'is_active', 'description']);

        return Inertia::render('Admin/Companies/Create', [
            'webApplications' => $webApplications,
        ]);
    }

    // নতুন কোম্পানির ডাটা সেভ করবে
    public function store(Request $request)
    {
        // ভ্যালিডেশন: ইমেইলটি কোম্পানি এবং ইউজার দুই টেবিলেই ইউনিক হতে হবে
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:companies,email|unique:users,email',
            'phone' => 'nullable|string|max:20',
            'web_application_ids' => 'nullable|array',
            'web_application_ids.*' => 'integer|exists:web_applications,id',
        ]);

        $webAppIds = array_values(array_unique(array_map('intval', $request->input('web_application_ids', []))));
        if (! empty($webAppIds)) {
            $alreadyLinked = WebApplication::whereIn('id', $webAppIds)
                ->whereHas('companies')
                ->with('companies:id,name')
                ->get();

            if ($alreadyLinked->isNotEmpty()) {
                $details = $alreadyLinked
                    ->map(fn ($app) => $app->name . ' (' . ($app->companies->first()?->name ?? 'another company') . ')')
                    ->implode(', ');

                return back()->withInput()->withErrors([
                    'web_application_ids' => "Already connected to another company: {$details}. Each web application can only belong to one company.",
                ]);
            }
        }

        // ১. নতুন কোম্পানি তৈরি করা
        $company = Company::create([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'status' => 'active',
        ]);

        // ১.১ সিলেক্ট করা Web Applications লিংক করা
        if (! empty($webAppIds)) {
            $company->webApplications()->sync($webAppIds);
        }

        // ২. কোম্পানির জন্য ডিফল্ট Company Admin ইউজার তৈরি করা
        $user = \App\Models\User::create([
            'company_id' => $company->id,
            'name' => $request->name . ' Admin',
            'email' => $request->email,
            'password' => bcrypt('password123'), // ডিফল্ট পাসওয়ার্ড
            'is_active' => true,
        ]);

        // ৩. ইউজারকে রোল অ্যাসাইন করা
        $user->assignRole('Company Admin');

        // ৩.৫. নতুন কোম্পানির জন্য ডিফল্ট Morning Shift তৈরি করা
        if (\Illuminate\Support\Facades\Schema::hasTable('shifts')) {
            \App\Models\Shift::create([
                'company_id' => $company->id,
                'name' => 'Morning Shift',
                'in_time' => '09:00:00',
                'out_time' => '18:00:00',
                'grace_minutes' => 10,
                'is_active' => true,
                'description' => 'Default working shift',
            ]);
        }

        // ৪. টিক দেওয়া Web Application-গুলোতে কোম্পানি ও Admin লগইন Sync করা
        if (! empty($webAppIds)) {
            app(EmployeeWebAppSyncService::class)->syncCompanyCreated($company, $user, 'password123');
        }

        return redirect()->route('companies.index')->with('success', 'Company and Admin user created successfully!');
    }

    // এডিট পেজ দেখাবে
    public function edit(Company $company)
    {
        // Show ONLY apps already connected to THIS company OR unassigned apps (never another company's apps)
        $webApplications = WebApplication::where(function ($q) use ($company) {
                $q->whereDoesntHave('companies')
                    ->orWhereHas('companies', fn ($cq) => $cq->where('companies.id', $company->id));
            })
            ->orderBy('name')
            ->get(['id', 'name', 'app_url', 'webhook_url', 'is_active', 'description']);

        $selectedWebApplicationIds = $company->webApplications()
            ->pluck('web_applications.id')
            ->map(fn ($id) => (int) $id)
            ->all();

        return Inertia::render('Admin/Companies/Edit', [
            'company' => $company,
            'webApplications' => $webApplications,
            'selectedWebApplicationIds' => $selectedWebApplicationIds,
        ]);
    }

    // ডাটা আপডেট করবে
    public function update(Request $request, Company $company)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:companies,email,' . $company->id,
            'phone' => 'nullable|string|max:20',
            'status' => 'required|in:active,inactive',
            'web_application_ids' => 'nullable|array',
            'web_application_ids.*' => 'integer|exists:web_applications,id',
            'sync_existing_employees' => 'nullable|boolean',
        ]);

        $newIds = array_values(array_unique(array_map('intval', $request->input('web_application_ids', []))));
        if (! empty($newIds)) {
            $takenByOther = WebApplication::whereIn('id', $newIds)
                ->whereHas('companies', fn ($q) => $q->where('companies.id', '!=', $company->id))
                ->with('companies:id,name')
                ->get();

            if ($takenByOther->isNotEmpty()) {
                $details = $takenByOther
                    ->map(fn ($app) => $app->name . ' (' . ($app->companies->first()?->name ?? 'another company') . ')')
                    ->implode(', ');

                return back()->withInput()->withErrors([
                    'web_application_ids' => "Already connected to another company: {$details}. Each web application can only belong to one company.",
                ]);
            }
        }

        $company->update([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'status' => $request->status,
        ]);

        $previousIds = $company->webApplications()
            ->pluck('web_applications.id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $company->webApplications()->sync($newIds);

        $newlyAddedIds = array_values(array_diff($newIds, $previousIds));
        if (! empty($newlyAddedIds)) {
            $newlyAddedApps = WebApplication::whereIn('id', $newlyAddedIds)->get();
            $syncService = app(EmployeeWebAppSyncService::class);

            // Also ensure the company's admin account is synced (with password_hash) to newly linked web apps
            $companyAdmin = \App\Models\User::where('company_id', $company->id)
                ->whereHas('roles', fn ($q) => $q->where('name', 'Company Admin'))
                ->first();
            if ($companyAdmin) {
                $syncService->syncCompanyCreated($company->fresh(), $companyAdmin, null, $newlyAddedApps);
            }

            if ($request->boolean('sync_existing_employees', true)) {
                $syncService->syncCompanyEmployees($company->fresh(), $newlyAddedApps);
            }
        }

        app(EmployeeWebAppSyncService::class)->syncCompanyUpdated($company->fresh());

        return redirect()->route('companies.index')->with('success', 'Company updated successfully!');
    }

    public function syncWebApps(Company $company)
    {
        $activeApps = $company->webApplications()
            ->where('is_active', true)
            ->whereNotNull('webhook_url')
            ->where('webhook_url', '!=', '')
            ->get();

        if ($activeApps->isEmpty()) {
            return back()->with('error', "No active web applications with a Webhook URL are linked to {$company->name}.");
        }

        $results = app(EmployeeWebAppSyncService::class)->syncCompanyEmployees($company, $activeApps);
        $succeeded = collect($results)->where('success', true)->count();
        $failed = collect($results)->where('success', false)->count();

        if ($failed === 0) {
            return back()->with('success', "Synced {$company->name}'s employees to {$succeeded} web application(s).");
        }

        return back()->with('error', "Sync for {$company->name}: {$succeeded} succeeded, {$failed} failed. Check Web Applications Sync Logs.");
    }

    // কোম্পানি ডিলিট করবে
    public function destroy(Company $company)
    {
        app(EmployeeWebAppSyncService::class)->syncCompanyDeleted($company);

        // ঐ কোম্পানির আন্ডারে থাকা ইউজারদেরও ডিলিট বা ইনঅ্যাক্টিভ করা উচিত (আপাতত শুধু কোম্পানি ডিলিট করছি)
        \App\Models\User::where('company_id', $company->id)->delete();
        $company->delete();

        return redirect()->back()->with('success', 'Company deleted successfully!');
    }

    // ==========================================
    // Super Admin: Manage Specific Company
    // ==========================================
 // ==========================================
// Super Admin: Manage Specific Company (Tenant Switching)
// ==========================================
public function manageCompany($id)
{
    /** @var \App\Models\User $user */
    $user = Auth::user(); // 🟢 ডাবল কোলন এবং টাইপ হিন্টিং ব্যবহার করা হলো

    // ১. চেক করা হচ্ছে ইউজার সুপার অ্যাডমিন কি না
    if ($user->hasRole('Super Admin')) {
        
        // ২. 🟢 এখানেই সেশনে active_company_id সেট হয়ে যাচ্ছে!
        session(['active_company_id' => $id]);
        
        // ৩. ড্যাশবোর্ডে রিডাইরেক্ট করা হচ্ছে
        return redirect()->route('dashboard'); 
    }
    
    return redirect()->back()->with('error', 'Unauthorized access.');
}

    // ==========================================
    // Super Admin: Exit Company Management
    // ==========================================
   // মেথড:
public function exitManagement()
{
    if (session()->has('active_company_id')) {
        session()->forget('active_company_id'); // সেশন থেকে মুছে ফেলা
    }
    return redirect()->route('companies.index');
}
}
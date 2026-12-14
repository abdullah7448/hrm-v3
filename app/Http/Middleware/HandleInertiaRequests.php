<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    
    
public function share(Request $request): array
{
    $activeCompany = null;
    if (session()->has('active_company_id')) {
        $activeCompany = \App\Models\Company::find(session('active_company_id'));
    }

    $appLogoPath = \Illuminate\Support\Facades\Schema::hasTable('system_settings')
        ? \App\Models\SystemSetting::getValue('app_logo')
        : null;
    $appName = \Illuminate\Support\Facades\Schema::hasTable('system_settings')
        ? \App\Models\SystemSetting::getValue('app_name', config('app.name', 'BluHRM'))
        : config('app.name', 'BluHRM');

    return [
        ...parent::share($request),
        // Name of the company a candidate is applying to (set by the public apply funnel)
        'funnel_company_name' => fn () => session('company_id')
            ? \App\Models\Company::whereKey(session('company_id'))->value('name')
            : null,
        'system_settings' => [
            'app_name' => $appName,
            'app_logo_url' => $appLogoPath ? '/storage/' . ltrim($appLogoPath, '/') : null,
        ],
        'auth' => [
            'user' => $request->user() ? [
                'id' => $request->user()->id,
                'name' => $request->user()->name,
                'email' => $request->user()->email,
                'company_id' => $request->user()->company_id,
                'photo' => $request->user()->photo ? '/storage/' . ltrim($request->user()->photo, '/') : null,
                'designation' => $request->user()->designation,
                'department' => $request->user()->department,
                'emp_id' => $request->user()->emp_id,
                // এই লাইনটি যুক্ত করতে হবে
                'shift_type' => $request->user()->shift_type,
                'shift_id' => $request->user()->shift_id,
                'shift' => \Illuminate\Support\Facades\Schema::hasTable('shifts')
                    ? \App\Models\Shift::resolveScheduleForUser($request->user())
                    : null,
                'roles' => $request->user()->getRoleNames(), 
            ] : null,
        ],
        'active_company' => $activeCompany ? [
            'id' => $activeCompany->id,
            'name' => $activeCompany->name,
        ] : null,
        'flash' => [
            'success' => fn () => $request->session()->get('success'),
            'error' => fn () => $request->session()->get('error'),
        ],
    ];
}
}



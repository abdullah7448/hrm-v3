<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\WebApplication;
use App\Services\EmployeeWebAppSyncService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class WebApplicationEmployeeApiController extends Controller
{
    public function __construct(
        protected EmployeeWebAppSyncService $syncService
    ) {}

    /**
     * Authenticate external Web Application by its stored API key.
     */
    protected function authenticateWebApp(Request $request): WebApplication
    {
        $apiKey = $request->bearerToken()
            ?: $request->header('X-API-KEY')
            ?: $request->query('api_key');

        if (blank($apiKey)) {
            abort(response()->json([
                'status' => false,
                'message' => 'Missing API key. Provide it via Authorization: Bearer <api_key> or X-API-KEY header.',
            ], 401));
        }

        $webApp = WebApplication::where('api_key', $apiKey)->first();

        if (! $webApp) {
            abort(response()->json([
                'status' => false,
                'message' => 'Invalid Web Application API key.',
            ], 401));
        }

        if (! $webApp->is_active) {
            abort(response()->json([
                'status' => false,
                'message' => 'This Web Application integration is inactive.',
            ], 403));
        }

        // Optional secret check: if api_secret is configured and caller supplies X-API-SECRET, validate it
        if (filled($webApp->api_secret) && $request->hasHeader('X-API-SECRET')) {
            if (! hash_equals($webApp->api_secret, (string) $request->header('X-API-SECRET'))) {
                abort(response()->json([
                    'status' => false,
                    'message' => 'Invalid API secret.',
                ], 401));
            }
        }

        return $webApp;
    }

    /**
     * GET /api/web-app/companies
     * Returns ONLY the companies explicitly linked (ticked) to this Web Application.
     */
    public function companies(Request $request)
    {
        $webApp = $this->authenticateWebApp($request);

        $companies = $webApp->companies()
            ->orderBy('companies.id')
            ->get()
            ->map(fn ($company) => $this->syncService->formatCompany($company))
            ->values();

        return response()->json([
            'status' => true,
            'web_application' => [
                'id' => $webApp->id,
                'name' => $webApp->name,
                'slug' => $webApp->slug,
            ],
            'count' => $companies->count(),
            'companies' => $companies,
        ]);
    }

    /**
     * GET /api/web-app/employees
     * Returns ONLY /employees belonging to companies linked (ticked) to this Web Application.
     */
    public function employees(Request $request)
    {
        $webApp = $this->authenticateWebApp($request);

        $linkedCompanies = $webApp->companies()->get()->keyBy('id');
        $allowedCompanyIds = $linkedCompanies->keys()->all();

        if ($request->filled('company_id')) {
            $requestedCompanyId = (int) $request->input('company_id');
            if (! in_array($requestedCompanyId, $allowedCompanyIds, true)) {
                return response()->json([
                    'status' => false,
                    'message' => 'Access denied: this company is not linked to your web application.',
                ], 403);
            }
            $targetCompanyIds = [$requestedCompanyId];
        } else {
            $targetCompanyIds = $allowedCompanyIds;
        }

        if (empty($targetCompanyIds)) {
            return response()->json([
                'status' => true,
                'web_application' => [
                    'id' => $webApp->id,
                    'name' => $webApp->name,
                    'slug' => $webApp->slug,
                ],
                'count' => 0,
                'employees' => [],
            ]);
        }

        $query = User::whereIn('company_id', $targetCompanyIds)
            ->whereDoesntHave('roles', function ($q) {
                $q->whereIn('name', ['Super Admin', 'Company Admin']);
            });

        if ($request->filled('status') && $request->input('status') !== 'all') {
            $status = $request->input('status');
            if ($status === 'active') {
                $query->where(function ($q) {
                    $q->where('employment_status', 'active')
                      ->orWhereNull('employment_status');
                });
            } else {
                $query->where('employment_status', $status);
            }
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('emp_id', 'like', "%{$search}%");
            });
        }

        if ($request->filled('updated_since')) {
            try {
                $since = Carbon::parse($request->input('updated_since'));
                $query->where('updated_at', '>=', $since);
            } catch (\Throwable $e) {
                return response()->json([
                    'status' => false,
                    'message' => 'Invalid updated_since timestamp format.',
                ], 422);
            }
        }

        $employees = $query->orderBy('id')->get()->map(function (User $employee) use ($linkedCompanies) {
            $formatted = $this->syncService->formatEmployee($employee);
            $company = $linkedCompanies->get($employee->company_id);
            $formatted['company'] = $company ? $this->syncService->formatCompany($company) : null;

            return $formatted;
        })->values();

        return response()->json([
            'status' => true,
            'web_application' => [
                'id' => $webApp->id,
                'name' => $webApp->name,
                'slug' => $webApp->slug,
            ],
            'count' => $employees->count(),
            'employees' => $employees,
        ]);
    }

    /**
     * GET /api/web-app/employees/{id}
     * Returns a single employee ONLY if their company is linked to this Web Application.
     */
    public function showEmployee(Request $request, $id)
    {
        $webApp = $this->authenticateWebApp($request);

        $linkedCompanies = $webApp->companies()->get()->keyBy('id');
        $allowedCompanyIds = $linkedCompanies->keys()->all();

        $employee = User::whereIn('company_id', $allowedCompanyIds)
            ->whereDoesntHave('roles', function ($q) {
                $q->whereIn('name', ['Super Admin', 'Company Admin']);
            })
            ->find($id);

        if (! $employee) {
            return response()->json([
                'status' => false,
                'message' => 'Employee not found or not accessible by this web application.',
            ], 404);
        }

        $formatted = $this->syncService->formatEmployee($employee);
        $company = $linkedCompanies->get($employee->company_id);
        $formatted['company'] = $company ? $this->syncService->formatCompany($company) : null;

        return response()->json([
            'status' => true,
            'web_application' => [
                'id' => $webApp->id,
                'name' => $webApp->name,
                'slug' => $webApp->slug,
            ],
            'employee' => $formatted,
        ]);
    }
}

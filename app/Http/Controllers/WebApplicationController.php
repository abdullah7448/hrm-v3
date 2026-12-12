<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\WebApplication;
use App\Models\WebApplicationSyncLog;
use App\Services\EmployeeWebAppSyncService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class WebApplicationController extends Controller
{
    public function __construct(
        protected EmployeeWebAppSyncService $syncService
    ) {}

    protected function getScopedCompanyId(): ?int
    {
        $activeId = session('active_company_id');

        return $activeId ? (int) $activeId : null;
    }

    protected function authorizeWebApplicationScope(WebApplication $webApplication): void
    {
        $activeCompanyId = $this->getScopedCompanyId();
        if (! $activeCompanyId) {
            return;
        }

        $belongsToActive = $webApplication->companies()
            ->where('companies.id', $activeCompanyId)
            ->exists();

        if (! $belongsToActive) {
            abort(403, 'This Web Application does not belong to the currently selected company.');
        }
    }

    public function index()
    {
        $activeCompanyId = $this->getScopedCompanyId();
        $activeCompanyFilter = $activeCompanyId
            ? Company::find($activeCompanyId, ['id', 'name'])
            : null;

        $query = WebApplication::with(['companies:id,name'])
            ->withCount(['companies', 'syncLogs'])
            ->latest();

        if ($activeCompanyId) {
            $query->whereHas('companies', fn ($q) => $q->where('companies.id', $activeCompanyId));
        }

        $webApplications = $query->get();

        return Inertia::render('Admin/WebApplications/Index', [
            'webApplications' => $webApplications,
            'activeCompanyFilter' => $activeCompanyFilter,
            'appBaseUrl' => rtrim(url('/'), '/'),
        ]);
    }

    public function create()
    {
        return Inertia::render('Admin/WebApplications/Create', [
            'suggestedApiKey' => WebApplication::generateApiKey(),
            'appBaseUrl' => rtrim(url('/'), '/'),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validatePayload($request);
        $validated['slug'] = WebApplication::generateUniqueSlug($validated['name']);
        $validated['custom_headers'] = $this->normalizeCustomHeaders($request->input('custom_headers', []));

        $webApplication = WebApplication::create($validated);

        // If created while managing a specific company, link exclusively to that company
        if ($activeCompanyId = $this->getScopedCompanyId()) {
            $webApplication->companies()->sync([$activeCompanyId]);
        }

        return redirect()
            ->route('web-applications.index')
            ->with('success', 'Web Application added successfully!');
    }

    public function edit(WebApplication $webApplication)
    {
        $this->authorizeWebApplicationScope($webApplication);
        $webApplication->load('companies:id,name');

        return Inertia::render('Admin/WebApplications/Edit', [
            'webApplication' => $webApplication,
            'appBaseUrl' => rtrim(url('/'), '/'),
        ]);
    }

    public function update(Request $request, WebApplication $webApplication)
    {
        $this->authorizeWebApplicationScope($webApplication);
        $validated = $this->validatePayload($request, $webApplication->id);
        if ($validated['name'] !== $webApplication->name) {
            $validated['slug'] = WebApplication::generateUniqueSlug($validated['name'], $webApplication->id);
        }
        $validated['custom_headers'] = $this->normalizeCustomHeaders($request->input('custom_headers', []));

        $webApplication->update($validated);

        return redirect()
            ->route('web-applications.index')
            ->with('success', 'Web Application updated successfully!');
    }

    public function destroy(WebApplication $webApplication)
    {
        $this->authorizeWebApplicationScope($webApplication);
        $name = $webApplication->name;
        $webApplication->delete();

        return redirect()
            ->route('web-applications.index')
            ->with('success', "Web Application '{$name}' deleted successfully!");
    }

    public function toggleStatus(WebApplication $webApplication)
    {
        $this->authorizeWebApplicationScope($webApplication);
        $webApplication->update([
            'is_active' => ! $webApplication->is_active,
        ]);

        $state = $webApplication->is_active ? 'activated' : 'deactivated';

        return back()->with('success', "Web Application '{$webApplication->name}' {$state}.");
    }

    public function testConnection(WebApplication $webApplication)
    {
        $this->authorizeWebApplicationScope($webApplication);
        $result = $this->syncService->testConnection($webApplication);

        if ($result['success']) {
            return back()->with('success', "{$webApplication->name}: {$result['message']}");
        }

        return back()->with('error', "{$webApplication->name} test failed: {$result['message']}");
    }

    public function syncAll(WebApplication $webApplication)
    {
        $this->authorizeWebApplicationScope($webApplication);
        if (! $webApplication->is_active) {
            return back()->with('error', "'{$webApplication->name}' is currently inactive. Activate it first to sync.");
        }

        if (blank($webApplication->webhook_url)) {
            return back()->with('error', "'{$webApplication->name}' does not have a Webhook / Sync Endpoint URL configured.");
        }

        $companies = $webApplication->companies()->get();

        if ($companies->isEmpty()) {
            return back()->with('error', "No companies are linked to '{$webApplication->name}' yet.");
        }

        $succeeded = 0;
        $failed = 0;

        foreach ($companies as $company) {
            $results = $this->syncService->syncCompanyEmployees($company, collect([$webApplication]));
            foreach ($results as $res) {
                if ($res['success']) {
                    $succeeded++;
                } else {
                    $failed++;
                }
            }
        }

        if ($failed === 0) {
            return back()->with('success', "Synced {$succeeded} linked company(s)' employees to '{$webApplication->name}'.");
        }

        return back()->with('error', "Sync finished for '{$webApplication->name}': {$succeeded} succeeded, {$failed} failed. Check Sync Logs for details.");
    }

    public function logs(Request $request, WebApplication $webApplication)
    {
        $this->authorizeWebApplicationScope($webApplication);
        $query = $webApplication->syncLogs()
            ->with(['company:id,name', 'user:id,name,email,emp_id'])
            ->latest();

        if ($request->filled('status') && in_array($request->status, ['success', 'failed'], true)) {
            $query->where('status', $request->status);
        }

        if ($request->filled('event')) {
            $query->where('event', $request->event);
        }

        if ($request->filled('company_id')) {
            $query->where('company_id', (int) $request->company_id);
        }

        $logs = $query->limit(150)->get();
        $companies = $webApplication->companies()->get(['companies.id', 'companies.name']);

        return Inertia::render('Admin/WebApplications/Logs', [
            'webApplication' => $webApplication,
            'logs' => $logs,
            'companies' => $companies,
            'filters' => $request->only(['status', 'event', 'company_id']),
        ]);
    }

    public function retryLog(WebApplicationSyncLog $log)
    {
        if ($log->webApplication) {
            $this->authorizeWebApplicationScope($log->webApplication);
        }
        $result = $this->syncService->retryLog($log);

        if (! empty($result['success'])) {
            return back()->with('success', 'Retry succeeded: ' . $result['message']);
        }

        return back()->with('error', 'Retry failed: ' . ($result['message'] ?? 'Unknown error'));
    }

    protected function validatePayload(Request $request, ?int $ignoreId = null): array
    {
        $uniqueRule = 'unique:web_applications,api_key' . ($ignoreId ? ',' . $ignoreId : '');

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'app_url' => 'nullable|url|max:500',
            'webhook_url' => 'nullable|url|max:500',
            'http_method' => 'required|in:POST,PUT,PATCH',
            'api_key' => ['required', 'string', 'max:255', $uniqueRule],
            'api_secret' => 'nullable|string|max:255',
            'auth_type' => 'required|in:bearer,x_api_key,body_token,basic',
            'auth_header_name' => 'nullable|string|max:100',
            'custom_headers' => 'nullable|array',
            'custom_headers.*.key' => 'nullable|string|max:100',
            'custom_headers.*.value' => 'nullable|string|max:500',
            'timeout_seconds' => 'nullable|integer|min:3|max:60',
            'sync_on_create' => 'boolean',
            'sync_on_update' => 'boolean',
            'sync_on_delete' => 'boolean',
            'is_active' => 'boolean',
            'description' => 'nullable|string|max:2000',
        ]);

        $validated['auth_header_name'] = trim((string) ($validated['auth_header_name'] ?? '')) ?: ($validated['auth_type'] === 'body_token' ? 'api_key' : 'X-API-KEY');
        $validated['timeout_seconds'] = (int) ($validated['timeout_seconds'] ?? 15);
        $validated['sync_on_create'] = (bool) ($validated['sync_on_create'] ?? true);
        $validated['sync_on_update'] = (bool) ($validated['sync_on_update'] ?? true);
        $validated['sync_on_delete'] = (bool) ($validated['sync_on_delete'] ?? true);
        $validated['is_active'] = (bool) ($validated['is_active'] ?? true);

        return $validated;
    }

    protected function normalizeCustomHeaders($headers): array
    {
        if (! is_array($headers)) {
            return [];
        }

        $normalized = [];
        foreach ($headers as $item) {
            if (is_array($item) && ! empty(trim((string) ($item['key'] ?? '')))) {
                $normalized[] = [
                    'key' => trim((string) $item['key']),
                    'value' => (string) ($item['value'] ?? ''),
                ];
            }
        }

        return $normalized;
    }
}

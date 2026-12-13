<?php

namespace App\Services;

use App\Models\Company;
use App\Models\User;
use App\Models\WebApplication;
use App\Models\WebApplicationSyncLog;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class EmployeeWebAppSyncService
{
    public function isSyncableEmployee(User $user): bool
    {
        if (empty($user->company_id)) {
            return false;
        }

        return ! $user->hasAnyRole(['Super Admin', 'Company Admin']);
    }

    public function formatCompany(Company $company): array
    {
        return [
            'id' => $company->id,
            'name' => $company->name,
            'email' => $company->email,
            'phone' => $company->phone,
            'domain' => $company->domain,
            'status' => $company->status,
        ];
    }

    public function formatEmployee(User $employee, ?string $plainPassword = null): array
    {
        $data = [
            'id' => $employee->id,
            'company_id' => $employee->company_id,
            'emp_id' => $employee->emp_id,
            'name' => $employee->name,
            'email' => $employee->email,
            'password_hash' => $employee->getAuthPassword(),
            'phone' => $employee->phone,
            'designation' => $employee->designation,
            'department' => $employee->department,
            'basic_salary' => $employee->basic_salary !== null ? (float) $employee->basic_salary : null,
            'shift_type' => $employee->shift_type,
            'joining_date' => $employee->joining_date,
            'is_active' => (bool) $employee->is_active,
            'employment_status' => $employee->employment_status ?: 'active',
            'tipsoi_identifier' => $employee->tipsoi_identifier,
            'rfid' => $employee->rfid,
            'photo_url' => $this->publicFileUrl($employee->photo),
            'resume_url' => $this->publicFileUrl($employee->resume_path),
            'nid_url' => $this->publicFileUrl($employee->nid_path),
            'certificate_url' => $this->publicFileUrl($employee->certificate_path),
            'iq_pdf_url' => $this->publicFileUrl($employee->iq_pdf_path),
            'deed_paper_url' => $this->publicFileUrl($employee->deed_paper_path),
            'created_at' => $employee->created_at?->toIso8601String(),
            'updated_at' => $employee->updated_at?->toIso8601String(),
        ];

        if ($plainPassword !== null && $plainPassword !== '') {
            $data['password'] = $plainPassword;
        }

        return $data;
    }

    public function getCompanyEmployees(Company $company): Collection
    {
        return User::where('company_id', $company->id)
            ->whereDoesntHave('roles', function ($q) {
                $q->whereIn('name', ['Super Admin', 'Company Admin']);
            })
            ->orderBy('id')
            ->get();
    }

    public function syncEmployeeCreated(User $employee, ?string $plainPassword = null): array
    {
        if (! $this->isSyncableEmployee($employee)) {
            return [];
        }

        return $this->dispatchEmployeeEvent($employee, 'employee.created', [], $plainPassword);
    }

    public function syncEmployeeUpdated(User $employee, array $previous = [], ?string $plainPassword = null): array
    {
        if (! $this->isSyncableEmployee($employee)) {
            return [];
        }

        return $this->dispatchEmployeeEvent($employee, 'employee.updated', $previous, $plainPassword);
    }

    public function syncUserPasswordUpdated(User $user, ?string $plainPassword = null): array
    {
        if ($this->isSyncableEmployee($user)) {
            return $this->syncEmployeeUpdated($user, ['password_changed' => true], $plainPassword);
        }

        if ($user->company_id && $user->hasRole('Company Admin')) {
            $company = Company::find($user->company_id);
            if ($company) {
                return $this->syncCompanyCreated($company, $user, $plainPassword);
            }
        }

        return [];
    }

    public function syncEmployeeStatusUpdated(User $employee, ?string $previousStatus = null): array
    {
        if (! $this->isSyncableEmployee($employee)) {
            return [];
        }

        $extra = $previousStatus !== null ? ['previous_status' => $previousStatus] : [];

        return $this->dispatchEmployeeEvent($employee, 'employee.status_updated', $extra);
    }

    public function syncEmployeeDeleted(User $employee): array
    {
        if (! $this->isSyncableEmployee($employee)) {
            return [];
        }

        return $this->dispatchEmployeeEvent($employee, 'employee.deleted');
    }

    public function syncCompanyCreated(Company $company, User $adminUser, ?string $plainPassword = 'password123', ?Collection $specificApps = null): array
    {
        $apps = $specificApps
            ? $specificApps->filter(fn (WebApplication $app) => $app->is_active && filled($app->webhook_url))
            : $company->webApplications()
                ->where('is_active', true)
                ->whereNotNull('webhook_url')
                ->where('webhook_url', '!=', '')
                ->get();

        if ($apps->isEmpty()) {
            return [];
        }

        $results = [];

        $adminPayload = [
            'id' => $adminUser->id,
            'company_id' => $company->id,
            'name' => $adminUser->name,
            'email' => $adminUser->email,
            'password_hash' => $adminUser->getAuthPassword(),
            'role' => 'Company Admin',
            'is_active' => (bool) $adminUser->is_active,
        ];
        if ($plainPassword !== null && $plainPassword !== '') {
            $adminPayload['password'] = $plainPassword;
        }

        foreach ($apps as $app) {
            $payload = [
                'event' => 'company.created',
                'timestamp' => now()->toIso8601String(),
                'source' => config('app.name', 'BluHRM'),
                'web_application' => [
                    'id' => $app->id,
                    'name' => $app->name,
                    'slug' => $app->slug,
                ],
                'company' => $this->formatCompany($company),
                'admin_user' => $adminPayload,
            ];

            $results[] = $this->sendRequest($app, 'company.created', $payload, $company->id, $adminUser->id);
        }

        return $results;
    }

    public function syncCompanyUpdated(Company $company): array
    {
        $apps = $company->webApplications()
            ->where('is_active', true)
            ->whereNotNull('webhook_url')
            ->where('webhook_url', '!=', '')
            ->get();

        if ($apps->isEmpty()) {
            return [];
        }

        $results = [];

        foreach ($apps as $app) {
            $payload = [
                'event' => 'company.updated',
                'timestamp' => now()->toIso8601String(),
                'source' => config('app.name', 'BluHRM'),
                'web_application' => [
                    'id' => $app->id,
                    'name' => $app->name,
                    'slug' => $app->slug,
                ],
                'company' => $this->formatCompany($company),
            ];

            $results[] = $this->sendRequest($app, 'company.updated', $payload, $company->id, null);
        }

        return $results;
    }

    public function syncCompanyDeleted(Company $company): array
    {
        $apps = $company->webApplications()
            ->where('is_active', true)
            ->whereNotNull('webhook_url')
            ->where('webhook_url', '!=', '')
            ->get();

        if ($apps->isEmpty()) {
            return [];
        }

        $companyData = $this->formatCompany($company);
        $companyData['status'] = 'inactive';
        $companyData['is_deleted'] = true;

        $results = [];

        foreach ($apps as $app) {
            $payload = [
                'event' => 'company.deleted',
                'timestamp' => now()->toIso8601String(),
                'source' => config('app.name', 'BluHRM'),
                'web_application' => [
                    'id' => $app->id,
                    'name' => $app->name,
                    'slug' => $app->slug,
                ],
                'company' => $companyData,
                'action' => 'deactivate_and_revoke_login',
            ];

            $results[] = $this->sendRequest($app, 'company.deleted', $payload, $company->id, null);
        }

        return $results;
    }

    public function syncCompanyEmployees(Company $company, ?Collection $specificApps = null): array
    {
        $apps = $specificApps
            ? $specificApps->filter(fn (WebApplication $app) => $app->is_active && filled($app->webhook_url))
            : $company->webApplications()
                ->where('is_active', true)
                ->whereNotNull('webhook_url')
                ->where('webhook_url', '!=', '')
                ->get();

        if ($apps->isEmpty()) {
            return [];
        }

        $employees = $this->getCompanyEmployees($company)
            ->map(fn (User $emp) => $this->formatEmployee($emp))
            ->values()
            ->all();

        $results = [];

        foreach ($apps as $app) {
            $payload = [
                'event' => 'employees.bulk_sync',
                'timestamp' => now()->toIso8601String(),
                'source' => config('app.name', 'BluHRM'),
                'web_application' => [
                    'id' => $app->id,
                    'name' => $app->name,
                    'slug' => $app->slug,
                ],
                'company' => $this->formatCompany($company),
                'count' => count($employees),
                'employees' => $employees,
            ];

            $results[] = $this->sendRequest($app, 'employees.bulk_sync', $payload, $company->id, null);
        }

        return $results;
    }

    public function testConnection(WebApplication $app): array
    {
        if (blank($app->webhook_url)) {
            return [
                'web_application_id' => $app->id,
                'web_application_name' => $app->name,
                'success' => false,
                'status_code' => null,
                'message' => 'Webhook / Sync Endpoint URL is not configured for this web application.',
            ];
        }

        $payload = [
            'event' => 'connection.test',
            'timestamp' => now()->toIso8601String(),
            'source' => config('app.name', 'BluHRM'),
            'web_application' => [
                'id' => $app->id,
                'name' => $app->name,
                'slug' => $app->slug,
            ],
            'linked_companies_count' => $app->companies()->count(),
            'message' => 'Test ping from ' . config('app.name', 'BluHRM'),
        ];

        return $this->sendRequest($app, 'connection.test', $payload, null, null);
    }

    public function retryLog(WebApplicationSyncLog $log): array
    {
        $app = $log->webApplication;
        if (! $app || blank($app->webhook_url)) {
            return [
                'success' => false,
                'message' => 'Web application or webhook URL is missing.',
            ];
        }

        if ($log->company_id && ! $app->companies()->where('companies.id', $log->company_id)->exists()) {
            return [
                'success' => false,
                'message' => 'Cannot retry: this company is no longer connected to this web application.',
            ];
        }

        $decoded = json_decode($log->request_payload ?? '{}', true);
        if (! is_array($decoded)) {
            $decoded = [];
        }
        $decoded['retried_at'] = now()->toIso8601String();
        $decoded['retry_of_log_id'] = $log->id;

        return $this->sendRequest($app, $log->event, $decoded, $log->company_id, $log->user_id);
    }

    protected function dispatchEmployeeEvent(User $employee, string $event, array $extra = [], ?string $plainPassword = null): array
    {
        $company = $employee->relationLoaded('company')
            ? $employee->company
            : Company::find($employee->company_id);

        if (! $company) {
            return [];
        }

        $toggleColumn = match ($event) {
            'employee.created' => 'sync_on_create',
            'employee.deleted' => 'sync_on_delete',
            default => 'sync_on_update',
        };

        $apps = $company->webApplications()
            ->where('is_active', true)
            ->where($toggleColumn, true)
            ->whereNotNull('webhook_url')
            ->where('webhook_url', '!=', '')
            ->get();

        if ($apps->isEmpty()) {
            return [];
        }

        $employeeData = $this->formatEmployee($employee, $plainPassword);
        $companyData = $this->formatCompany($company);

        $results = [];

        foreach ($apps as $app) {
            $payload = [
                'event' => $event,
                'timestamp' => now()->toIso8601String(),
                'source' => config('app.name', 'BluHRM'),
                'web_application' => [
                    'id' => $app->id,
                    'name' => $app->name,
                    'slug' => $app->slug,
                ],
                'company' => $companyData,
                'employee' => $employeeData,
            ];

            if (! empty($extra)) {
                $payload['meta'] = $extra;
            }

            $results[] = $this->sendRequest($app, $event, $payload, $company->id, $employee->id);
        }

        return $results;
    }

    protected function sendRequest(
        WebApplication $app,
        string $event,
        array $payload,
        ?int $companyId,
        ?int $userId
    ): array {
        $startedAt = microtime(true);
        $method = strtoupper($app->http_method ?: 'POST');
        if (! in_array($method, ['POST', 'PUT', 'PATCH'], true)) {
            $method = 'POST';
        }

        $timeout = max(3, min(60, (int) ($app->timeout_seconds ?: 15)));
        $endpointUrl = $app->webhook_url;

        $logPayload = $this->redactSecretsForLog($payload);
        $requestPayload = $payload;

        $headers = [
            'Accept' => 'application/json',
            'X-HRM-Event' => $event,
            'X-HRM-Source' => config('app.name', 'BluHRM'),
        ];

        if ($companyId) {
            $headers['X-HRM-Company-Id'] = (string) $companyId;
        }

        // Merge custom headers configured on the Web Application
        if (is_array($app->custom_headers)) {
            foreach ($app->custom_headers as $key => $value) {
                if (is_array($value) && isset($value['key'])) {
                    $headerKey = trim((string) $value['key']);
                    if ($headerKey !== '') {
                        $headers[$headerKey] = (string) ($value['value'] ?? '');
                    }
                } elseif (is_string($key) && trim($key) !== '') {
                    $headers[trim($key)] = (string) $value;
                }
            }
        }

        $authType = $app->auth_type ?: 'bearer';
        if ($authType === 'x_api_key') {
            $headerName = trim((string) ($app->auth_header_name ?: 'X-API-KEY'));
            $headers[$headerName] = $app->api_key;
        } elseif ($authType === 'body_token') {
            $fieldName = trim((string) ($app->auth_header_name ?: 'api_key'));
            $requestPayload[$fieldName] = $app->api_key;
            $logPayload[$fieldName] = '***REDACTED***';
        }

        if (filled($app->api_secret) && $authType !== 'basic') {
            $headers['X-API-SECRET'] = $app->api_secret;
            $jsonForSig = json_encode($requestPayload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            $headers['X-HRM-Signature'] = 'sha256=' . hash_hmac('sha256', (string) $jsonForSig, $app->api_secret);
        }

        $statusCode = null;
        $responseBody = null;
        $isSuccess = false;
        $errorMessage = null;

        try {
            $http = Http::timeout($timeout)->asJson()->withHeaders($headers);

            if ($authType === 'bearer') {
                $http = $http->withToken($app->api_key);
            } elseif ($authType === 'basic') {
                $http = $http->withBasicAuth($app->api_key, (string) ($app->api_secret ?? ''));
            }

            $response = match ($method) {
                'PUT' => $http->put($endpointUrl, $requestPayload),
                'PATCH' => $http->patch($endpointUrl, $requestPayload),
                default => $http->post($endpointUrl, $requestPayload),
            };

            $statusCode = $response->status();
            $responseBody = mb_substr($response->body(), 0, 10000);
            $isSuccess = $response->successful();

            if (! $isSuccess) {
                $errorMessage = "HTTP {$statusCode}: " . mb_substr($response->body(), 0, 500);
                Log::warning("WebApplication sync failed [{$app->name}] ({$event}): {$errorMessage}");
            }
        } catch (\Throwable $e) {
            $errorMessage = $e->getMessage();
            Log::error("WebApplication sync exception [{$app->name}] ({$event}): {$errorMessage}");
        }

        $durationMs = (int) round((microtime(true) - $startedAt) * 1000);

        $log = WebApplicationSyncLog::create([
            'web_application_id' => $app->id,
            'company_id' => $companyId,
            'user_id' => $userId,
            'event' => $event,
            'endpoint_url' => $endpointUrl,
            'http_method' => $method,
            'request_payload' => json_encode($logPayload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'response_status' => $statusCode,
            'response_body' => $responseBody,
            'status' => $isSuccess ? 'success' : 'failed',
            'error_message' => $errorMessage,
            'duration_ms' => $durationMs,
        ]);

        $app->forceFill([
            'last_synced_at' => now(),
            'last_sync_status' => $isSuccess ? 'success' : 'failed',
            'last_sync_error' => $isSuccess ? null : $errorMessage,
        ])->save();

        return [
            'web_application_id' => $app->id,
            'web_application_name' => $app->name,
            'success' => $isSuccess,
            'status_code' => $statusCode,
            'duration_ms' => $durationMs,
            'message' => $isSuccess
                ? "Synced successfully (HTTP {$statusCode})."
                : ($errorMessage ?: 'Sync failed.'),
            'log_id' => $log->id,
        ];
    }

    protected function redactSecretsForLog(array $payload): array
    {
        if (isset($payload['admin_user']['password'])) {
            $payload['admin_user']['password'] = '***REDACTED***';
        }
        if (isset($payload['employee']['password'])) {
            $payload['employee']['password'] = '***REDACTED***';
        }
        if (isset($payload['employees']) && is_array($payload['employees'])) {
            foreach ($payload['employees'] as $idx => $emp) {
                if (is_array($emp) && isset($emp['password'])) {
                    $payload['employees'][$idx]['password'] = '***REDACTED***';
                }
            }
        }

        return $payload;
    }

    protected function publicFileUrl(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        return url('storage/' . ltrim($path, '/'));
    }
}

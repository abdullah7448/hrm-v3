<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ApplicationReferralLink;
use App\Models\Candidate;
use App\Models\Question;
use App\Models\User;
use App\Services\EmployeeWebAppSyncService;
use Inertia\Inertia;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CandidateController extends Controller
{
    public function index(Request $request)
    {
        // Base Controller theke dynamic company ID neya holo
        $companyId = $this->getActiveCompanyId();

        $candidates = Candidate::with(['assessment', 'referralLink:id,person_name,role_label,slug'])
            ->where('company_id', $companyId)
            ->latest()
            ->get();

        $referralLinks = ApplicationReferralLink::where('company_id', $companyId)
            ->orderBy('person_name')
            ->get(['id', 'person_name', 'role_label', 'slug', 'is_active']);

        // Template ebong company-r proshnogulo Merge kora
        $globalIQ = Question::getGlobalIQQuestions();
        $companyQuestions = Question::where('company_id', $companyId)->get()->toArray();
        $questions = array_merge($globalIQ, $companyQuestions);

        return Inertia::render('Admin/Candidates/Index', [
            'candidates' => $candidates,
            'questions' => $questions,
            'referralLinks' => $referralLinks,
            'initialSource' => (string) $request->query('source', ''),
        ]);
    }

    public function approve(Candidate $candidate)
    {
        // Security check: Onno company-r candidate-ke jeno approve korte na pare
        $companyId = $this->getActiveCompanyId();
        if ($candidate->company_id !== $companyId) {
            abort(403);
        }

        // 1. Candidate-er status update kora
        $candidate->update(['status' => 'Approved']);

        // 🟢 Unique Random EMP ID ebong Tipsoi Identifier toiri kora
        do {
            $randomNumber = rand(100000, 999999);
            $randomEmpId = 'EMP-' . $randomNumber;
            $randomTipsoiId = (string) $randomNumber; // Tipsoi machine/API-er jonno unique random number
        } while (
            User::where('emp_id', $randomEmpId)
                ->orWhere('tipsoi_identifier', $randomTipsoiId)
                ->exists()
        );

        // 2. Notun Employee account toiri kora (Users table-e)
        $employee = User::firstOrCreate(
            ['email' => $candidate->email], // Email check korbe age theke ache kina
            [
                'name'              => $candidate->name,
                'company_id'        => $companyId,
                'phone'             => $candidate->phone,
                'emp_id'            => $randomEmpId,
                'tipsoi_identifier' => $randomTipsoiId,
                'designation'       => $candidate->position ?? 'Employee',
                'shift_type'        => 'morning',
                'resume_path'       => $candidate->resume_path,
                'nid_path'          => $candidate->nid_path,
                'certificate_path'  => $candidate->certificate_path,
                'password'          => Hash::make('password123'), // Default password
                'is_active'         => true,
            ]
        );

        // Jodi user age thekei thake kintu tar tipsoi_identifier ba emp_id faka thake, tahole random ID bosiye dewa hobe
        $updateNeeded = [];
        if (empty($employee->emp_id)) {
            $updateNeeded['emp_id'] = $randomEmpId;
        }
        if (empty($employee->tipsoi_identifier)) {
            $updateNeeded['tipsoi_identifier'] = $randomTipsoiId;
        }
        if (empty($employee->designation) && $candidate->position) {
            $updateNeeded['designation'] = $candidate->position;
        }
        if (!empty($updateNeeded)) {
            $employee->update($updateNeeded);
        }

        // 3. Take Employee role diye dewa
        $employee->assignRole('Employee');

        $syncService = app(EmployeeWebAppSyncService::class);
        if ($employee->wasRecentlyCreated) {
            $syncService->syncEmployeeCreated($employee->fresh(), 'password123');
        } else {
            $syncService->syncEmployeeUpdated($employee->fresh(), [], 'password123');
        }

        // 🟢 4. Tipsoi API Sync (Jate machine-eo sathe sathe sync hoye jay)
        try {
            $baseUrl = config('services.tipsoi.base_url');
            $apiToken = config('services.tipsoi.api_token');

            if ($baseUrl && $apiToken) {
                $apiPayload = [
                    'api_token'                  => $apiToken,
                    'identifier'                 => $employee->tipsoi_identifier ?: $employee->emp_id,
                    'person_id_3rd_party_device' => $employee->emp_id,
                    'name'                       => $employee->name,
                    'primary_display_text'       => 'Welcome',
                    'secondary_display_text'     => substr($employee->name, 0, 10),
                    'rfid'                       => $employee->rfid ?? ''
                ];

                $response = Http::asMultipart()->post("{$baseUrl}/people", $apiPayload);

                if ($response->failed()) {
                    Log::error('Tipsoi Candidate Approve API Error Response: ' . $response->body());
                }
            }
        } catch (\Exception $e) {
            Log::error("Tipsoi API Candidate Approve Exception: " . $e->getMessage());
        }

        return redirect()->back()->with('success', "Candidate approved as Employee (Tipsoi ID: {$employee->tipsoi_identifier})!");
    }

    // ==========================================
    // Update Candidate Status (Interview, Reject, etc.)
    // ==========================================
    public function updateStatus(Request $request, Candidate $candidate)
    {
        // Security check
        $companyId = $this->getActiveCompanyId();
        if ($candidate->company_id !== $companyId) {
            abort(403);
        }

        $request->validate([
            'status' => 'required|string'
        ]);

        $candidate->update(['status' => $request->status]);

        return back()->with('success', 'Candidate status updated successfully!');
    }
}
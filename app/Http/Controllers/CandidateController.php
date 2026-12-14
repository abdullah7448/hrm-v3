<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ApplicationReferralLink;
use App\Models\Candidate;
use App\Models\Question;
use App\Models\User;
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

        // 1-3. Create a NEW employee account with a random temporary password.
        // Refuses when the email already belongs to any account (prevents account takeover).
        try {
            [$employee, $temporaryPassword] = app(\App\Services\CandidateApprovalService::class)->approve($candidate, $companyId);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return redirect()->back()->with('error', $e->getMessage());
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

        return redirect()->back()->with('success', "Candidate approved as Employee (Tipsoi ID: {$employee->tipsoi_identifier}). Login: {$employee->email} / temporary password: {$temporaryPassword} — share it privately and ask them to change it.");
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

        // "Approved" is only reachable through approve(), which actually creates the employee.
        $request->validate([
            'status' => 'required|string|in:Applied,Pending,Call for Interview,Hold,Rejected'
        ]);

        $candidate->update(['status' => $request->status]);

        return back()->with('success', 'Candidate status updated successfully!');
    }
}
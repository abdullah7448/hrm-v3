<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ApplicationReferralLink;
use App\Models\Company;
use App\Models\Candidate;
use App\Models\Question;
use App\Models\CandidateAssessment;
use Inertia\Inertia;
use App\Support\SecureDocuments;
use Illuminate\Support\Facades\Storage;

class CandidateFunnelController extends Controller
{
    // ==========================================
    // Helper: আগের উত্তর না মুছে নতুনগুলো যোগ করা
    // ==========================================
    private function saveAnswersToDB($candidateId, $newAnswers)
    {
        $assessment = CandidateAssessment::firstOrCreate(
            ['candidate_id' => $candidateId],
            ['answers' => json_encode([])] 
        );
        
        $existingAnswers = $assessment->answers ? json_decode($assessment->answers, true) : [];
        $mergedAnswers = array_merge($existingAnswers, $newAnswers ?? []);
        
        $assessment->update(['answers' => json_encode($mergedAnswers)]);
    }

    // ==========================================
    // Helper: Redirect to Specific Company Apply Page
    // ==========================================
    private function redirectToApplyPage()
    {
        if (session()->has('company_slug')) {
            return redirect()->route('candidate.apply.show', session('company_slug'));
        }
        return redirect()->back(); 
    }

    private function resolveReferralLink(int $companyId, ?string $refSlug): ?ApplicationReferralLink
    {
        $slug = trim((string) $refSlug);
        if ($slug === '') {
            return null;
        }

        return ApplicationReferralLink::where('company_id', $companyId)
            ->where('slug', $slug)
            ->where('is_active', true)
            ->first();
    }

    public function showRegister(Request $request, $company_name, ?string $ref = null)
    {
        // 🟢 Updated: শুধু ড্যাশ (-) কে স্পেসে রূপান্তর করে খুঁজবে, কিন্তু অরিজিনাল নামটাই সেশনে রাখবে
        $searchName = str_replace('-', ' ', $company_name);

        $company = \App\Models\Company::whereRaw('LOWER(name) = ?', [strtolower($searchName)])
            ->firstOrFail();
            
        $company_id = $company->id;

        // Dynamic Referral Link Resolution (supports /apply/{company}/{ref} or ?ref=...)
        $refSlug = $ref ?: $request->query('ref');
        $referralLink = $this->resolveReferralLink($company_id, $refSlug);

        // 🟢 সেশনে অরিজিনাল $company_name ও referral link সেভ থাকবে
        session(['company_slug' => $company_name]);
        session(['company_id' => $company_id]);
        if ($referralLink) {
            session([
                'referral_link_id' => $referralLink->id,
                'referral_link_slug' => $referralLink->slug,
            ]);
        } elseif ($refSlug === null || $refSlug === '') {
            session()->forget(['referral_link_id', 'referral_link_slug']);
        }

        if (session()->has('candidate_id')) {
            $candidate = \App\Models\Candidate::find(session('candidate_id'));
            if ($candidate && $candidate->company_id == $company_id) {
                return redirect()->route('candidate.success');
            }
            session()->forget('candidate_id'); 
        }

        $positions = \App\Models\Position::where('company_id', $company_id)->where('is_active', true)->pluck('title');

        return Inertia::render('Funnel/Register', [
            'company' => $company,
            'departments' => $positions,
            'referralLink' => $referralLink ? [
                'id' => $referralLink->id,
                'person_name' => $referralLink->person_name,
                'role_label' => $referralLink->role_label,
                'slug' => $referralLink->slug,
            ] : null,
        ]);
    }

    public function processRegister(Request $request, $company_name, ?string $ref = null)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:20',
            'position' => 'required|string',
            'ref' => 'nullable|string|max:120',
        ]);

        // 🟢 Updated: ড্যাশ (-) কে স্পেসে রূপান্তর করে খুঁজবে
        $searchName = str_replace('-', ' ', $company_name);

        $company = \App\Models\Company::whereRaw('LOWER(name) = ?', [strtolower($searchName)])
            ->firstOrFail();
            
        $company_id = $company->id;

        $existingCandidate = \App\Models\Candidate::where('company_id', $company_id)
                                      ->where('email', $request->email)
                                      ->first();

        // Never log a visitor into someone else's application just because they know the email.
        if ($existingCandidate) {
            return back()->withErrors([
                'email' => 'An application with this email already exists. Our HR team will contact you.',
            ])->withInput($request->only('name', 'phone', 'position'));
        }

        // Position must be one this company is actually hiring for.
        $openPositions = \App\Models\Position::where('company_id', $company_id)->where('is_active', true)->pluck('title')->all();
        if (! empty($openPositions) && ! in_array($request->position, $openPositions, true)) {
            return back()->withErrors(['position' => 'Please choose a valid position.']);
        }

        if (session()->has('candidate_id')) {
            session()->forget('candidate_id');
        }

        // Resolve Referral Link from route param, request payload/query, or session
        $refSlug = $ref ?: ($request->input('ref') ?: $request->query('ref'));
        $referralLink = $this->resolveReferralLink($company_id, $refSlug);

        if (! $referralLink && session()->has('referral_link_id')) {
            $referralLink = ApplicationReferralLink::where('company_id', $company_id)
                ->where('id', session('referral_link_id'))
                ->where('is_active', true)
                ->first();
        }

        $candidate = \App\Models\Candidate::create([
            'company_id' => $company_id,
            'referral_link_id' => $referralLink?->id,
            'referred_by_name' => $referralLink?->person_name,
            'referred_by_slug' => $referralLink?->slug,
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'position' => $request->position,
            'status' => 'Applied',
        ]);

        session(['candidate_id' => $candidate->id]);

        return redirect()->route('candidate.iq'); 
    }

    // ==========================================
    // STEP 2: IQ Test (Global + Company Specific)
    // ==========================================
    public function showIQ()
    {
        $candidateId = session('candidate_id');
        
        // আপনার আগের লজিক অনুযায়ী রিডাইরেক্ট
        if (!$candidateId) {
            return redirect()->route('home')->with('error', 'Session expired. Please register again.');
        }

        $candidate = \App\Models\Candidate::find($candidateId);
        if (!$candidate) {
            return redirect()->route('home');
        }

        $companyId = $candidate->company_id;
        $position = $candidate->position;

        // ১. গ্লোবাল IQ প্রশ্ন আনা
        $globalIQ = \App\Models\Question::getGlobalIQQuestions();

        // ২. কাস্টম IQ প্রশ্ন (যেগুলো শুধু ক্যান্ডিডেটের পজিশনের জন্য বা 'All' এর জন্য)
        $companyQuestions = \App\Models\Question::where('company_id', $companyId)
            ->where('category', 'iq')
            ->where(function($query) use ($position) {
                $query->where('department', $position)
                      ->orWhere('department', 'All');
            })
            ->get()
            ->toArray();

        // ৩. মার্জ করা
        $questions = array_merge($globalIQ, $companyQuestions);

        return Inertia::render('Funnel/Assessment', [
            'questions' => $questions,
            'step_title' => 'Phase 1: IQ Assessment',
            'next_route' => route('candidate.process_iq')
        ]);
    }

    public function processIQ(Request $request)
    {
        $candidateId = session('candidate_id');
        if (!$candidateId) return $this->redirectToApplyPage();

        $this->saveAnswersToDB($candidateId, $this->validatedAnswers($request));
        return redirect()->route('candidate.departmental');
    }

    /** Answers are a flat map of question id => short answer text. */
    private function validatedAnswers(Request $request): array
    {
        $validated = $request->validate([
            'answers' => 'nullable|array|max:200',
            'answers.*' => 'nullable|string|max:2000',
        ]);

        return $validated['answers'] ?? [];
    }

    // ==========================================
    // STEP 3: Departmental Test (Position Specific)
    // ==========================================
    public function showDepartmental()
    {
        $candidateId = session('candidate_id');
        if (!$candidateId) return $this->redirectToApplyPage();

        $candidate = Candidate::findOrFail($candidateId);

        $questions = Question::where('company_id', $candidate->company_id)
            ->where('department', $candidate->position)
            ->where('category', 'departmental')->get();

        return Inertia::render('Funnel/Assessment', [
            'questions' => $questions,
            'step_title' => 'Phase 2: Departmental Assessment',
            'next_route' => route('candidate.process_departmental')
        ]);
    }

    public function processDepartmental(Request $request)
    {
        $candidateId = session('candidate_id');
        if (!$candidateId) return $this->redirectToApplyPage();

        $this->saveAnswersToDB($candidateId, $this->validatedAnswers($request));
        return redirect()->route('candidate.documents'); 
    }

    // ==========================================
    // STEP 4: Documents Upload
    // ==========================================
    public function showDocuments()
    {
        if (!session('candidate_id')) return $this->redirectToApplyPage();
        return Inertia::render('Funnel/Documents');
    }

    public function processDocuments(Request $request)
    {
        $candidateId = session('candidate_id');
        if (!$candidateId) return $this->redirectToApplyPage();

        $request->validate([
            'resume' => 'nullable|file|mimes:pdf,doc,docx|max:5120',
            'nid' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'certificate' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        $candidate = Candidate::findOrFail($candidateId);
        $data = [];

        // Personal documents go to PRIVATE storage; old files are removed when replaced.
        foreach (['resume' => ['resume_path', 'documents/resumes'], 'nid' => ['nid_path', 'documents/nids'], 'certificate' => ['certificate_path', 'documents/certificates']] as $input => [$column, $dir]) {
            if ($request->hasFile($input)) {
                SecureDocuments::delete($candidate->{$column});
                $data[$column] = SecureDocuments::store($request->file($input), $dir);
            }
        }

        $candidate->update($data);

        return redirect()->route('candidate.rules'); 
    }

    // ==========================================
    // STEP 5: Office Rules
    // ==========================================
    public function showRules()
    {
        $candidateId = session('candidate_id');
        if (!$candidateId) return $this->redirectToApplyPage();
        
        return Inertia::render('Funnel/Rules');
    }

    public function processRules(Request $request)
    {
        return redirect()->route('candidate.success'); 
    }

    // ==========================================
    // Final: Success Page
    // ==========================================
    public function success()
    {
        $candidateId = session('candidate_id');
        
        if (!$candidateId) {
            return $this->redirectToApplyPage();
        }

        $candidate = Candidate::findOrFail($candidateId);

        // Only what the status page needs — never phone, email or document paths.
        return Inertia::render('Funnel/Success', [
            'candidate' => $candidate->only(['name', 'position', 'status']),
        ]);
    }
}
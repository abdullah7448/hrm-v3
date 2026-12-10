<?php

namespace App\Http\Controllers;

use App\Models\ApplicationReferralLink;
use App\Models\Company;
use App\Models\Position;
use App\Models\Question;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PositionController extends Controller
{
    // ১. পজিশন লিস্ট ও Dynamic Referral Application Links দেখানোর জন্য
    public function index()
    {
        $companyId = $this->getActiveCompanyId();
        $company = Company::findOrFail($companyId);

        $positions = Position::where('company_id', $companyId)->latest()->get();

        $globalIQ = Question::getGlobalIQQuestions();
        $companyQuestions = Question::where('company_id', $companyId)->get()->toArray();
        $questions = array_merge($globalIQ, $companyQuestions);

        $companySlug = str_replace(' ', '-', strtolower($company->name));
        $applyUrl = url('/apply/' . $companySlug);

        $referralLinks = ApplicationReferralLink::where('company_id', $companyId)
            ->with('user:id,name,designation')
            ->withCount('candidates')
            ->latest()
            ->get()
            ->map(function (ApplicationReferralLink $link) use ($applyUrl) {
                return [
                    'id' => $link->id,
                    'user_id' => $link->user_id,
                    'person_name' => $link->person_name,
                    'role_label' => $link->role_label,
                    'slug' => $link->slug,
                    'is_active' => (bool) $link->is_active,
                    'candidates_count' => (int) $link->candidates_count,
                    'url' => rtrim($applyUrl, '/') . '/' . $link->slug,
                ];
            });

        $staffList = User::where('company_id', $companyId)
            ->where(function ($q) {
                $q->where('employment_status', 'active')
                    ->orWhereNull('employment_status');
            })
            ->orderBy('name')
            ->get(['id', 'name', 'designation', 'department']);

        return Inertia::render('Admin/Positions/Index', [
            'positions' => $positions,
            'questions' => $questions,
            'applyUrl' => $applyUrl,
            'referralLinks' => $referralLinks,
            'staffList' => $staffList,
        ]);
    }

    // ২. নতুন পজিশন তৈরি করার জন্য
    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
        ]);

        $companyId = $this->getActiveCompanyId();

        Position::create([
            'company_id' => $companyId,
            'title' => $request->title,
            'is_active' => true,
        ]);

        return redirect()->back()->with('success', 'Position created successfully!');
    }

    // ৩. পজিশন Active/Inactive করার জন্য
    public function update(Request $request, Position $position)
    {
        $companyId = $this->getActiveCompanyId();

        if ($position->company_id !== $companyId) {
            abort(403);
        }

        $position->update([
            'is_active' => $request->is_active,
        ]);

        return redirect()->back()->with('success', 'Position status updated!');
    }

    // ৪. নির্দিষ্ট ব্যক্তির জন্য Dynamic Public Application Link তৈরি করা
    public function storeReferralLink(Request $request)
    {
        $companyId = $this->getActiveCompanyId();

        $validated = $request->validate([
            'user_id' => 'nullable|integer|exists:users,id',
            'person_name' => 'required|string|max:120',
            'role_label' => 'nullable|string|max:100',
        ]);

        $userId = null;
        if (! empty($validated['user_id'])) {
            $belongs = User::where('id', $validated['user_id'])
                ->where('company_id', $companyId)
                ->exists();
            if ($belongs) {
                $userId = (int) $validated['user_id'];
            }
        }

        $personName = trim($validated['person_name']);
        $roleLabel = filled($validated['role_label'] ?? null) ? trim($validated['role_label']) : null;
        $slugSource = $roleLabel && ! str_starts_with(strtolower($personName), strtolower($roleLabel))
            ? "{$roleLabel} {$personName}"
            : $personName;

        ApplicationReferralLink::create([
            'company_id' => $companyId,
            'user_id' => $userId,
            'person_name' => $personName,
            'role_label' => $roleLabel,
            'slug' => ApplicationReferralLink::generateUniqueSlug((int) $companyId, $slugSource),
            'is_active' => true,
        ]);

        return redirect()->back()->with('success', "Dynamic application link generated for {$personName}!");
    }

    // ৫. Referral Link Active/Inactive টগল করা
    public function toggleReferralLink(ApplicationReferralLink $referralLink)
    {
        $companyId = $this->getActiveCompanyId();
        if ((int) $referralLink->company_id !== (int) $companyId) {
            abort(403);
        }

        $referralLink->update([
            'is_active' => ! $referralLink->is_active,
        ]);

        return redirect()->back()->with('success', "Link for {$referralLink->person_name} " . ($referralLink->is_active ? 'activated.' : 'paused.'));
    }

    // ৬. Referral Link ডিলিট করা (আগের ক্যান্ডিডেটদের লিড রেকর্ড সুরক্ষিত থাকবে)
    public function destroyReferralLink(ApplicationReferralLink $referralLink)
    {
        $companyId = $this->getActiveCompanyId();
        if ((int) $referralLink->company_id !== (int) $companyId) {
            abort(403);
        }

        $name = $referralLink->person_name;
        $referralLink->delete();

        return redirect()->back()->with('success', "Application link for {$name} removed.");
    }
}
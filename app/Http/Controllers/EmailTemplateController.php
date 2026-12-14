<?php

namespace App\Http\Controllers;

use App\Models\EmailTemplate;
use Illuminate\Http\Request;
use Inertia\Inertia;

/**
 * Each company edits only its own template. A Super Admin who is not managing a company
 * edits the platform default that companies without their own template fall back to.
 */
class EmailTemplateController extends Controller
{
    public function index()
    {
        $companyId = $this->editableCompanyId();

        $template = EmailTemplate::forCompany($companyId) ?? new EmailTemplate([
            'key' => 'employee_mail',
            'subject' => EmailTemplate::DEFAULT_SUBJECT,
            'body' => EmailTemplate::DEFAULT_BODY,
        ]);

        return Inertia::render('Admin/EmailTemplates/Index', [
            'template' => $template->only(['key', 'subject', 'body']),
        ]);
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'subject' => 'required|string|max:255',
            'body' => 'required|string|max:20000',
        ]);

        EmailTemplate::updateOrCreate(
            ['company_id' => $this->editableCompanyId(), 'key' => 'employee_mail'],
            $validated
        );

        return redirect()->back()->with('success', 'Email template updated successfully!');
    }

    private function editableCompanyId(): ?int
    {
        $companyId = $this->getActiveCompanyId();

        // Only a Super Admin may work on the platform-wide default (company_id = NULL).
        abort_if(! $companyId && ! auth()->user()->hasRole('Super Admin'), 403);

        return $companyId;
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\EmailTemplate;
use Illuminate\Http\Request;
use Inertia\Inertia;

class EmailTemplateController extends Controller
{
    public function index()
    {
        $template = EmailTemplate::firstOrCreate(
            ['key' => 'employee_mail'],
            [
                'subject' => 'Important Notice',
                'body' => "Hello {name},\n\nThis is a notification from the HR team.\n\nBest regards.",
            ]
        );

        return Inertia::render('Admin/EmailTemplates/Index', [
            'template' => $template,
        ]);
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'subject' => 'required|string|max:255',
            'body' => 'required|string',
        ]);

        EmailTemplate::updateOrCreate(
            ['key' => 'employee_mail'],
            $validated
        );

        return redirect()->back()->with('success', 'Email template updated successfully!');
    }
}

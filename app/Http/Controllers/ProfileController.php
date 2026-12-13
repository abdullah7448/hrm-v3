<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Services\EmployeeWebAppSyncService;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): Response
    {
        $user = $request->user();
        $company = $user->company_id ? \App\Models\Company::find($user->company_id) : null;

        return Inertia::render('Profile/Edit', [
            'mustVerifyEmail' => $user instanceof MustVerifyEmail,
            'status' => session('status'),
            'profileDetails' => [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'emp_id' => $user->emp_id,
                'designation' => $user->designation,
                'department' => $user->department,
                'shift_type' => $user->shift_type,
                'joining_date' => $user->joining_date,
                'employment_status' => $user->employment_status ?: 'active',
                'is_active' => (bool) $user->is_active,
                'company_name' => $company?->name,
                'photo_url' => $user->photo ? '/storage/' . ltrim($user->photo, '/') : null,
                'roles' => $user->getRoleNames(),
                'documents' => [
                    ['label' => 'Profile Photo', 'url' => $user->photo ? '/storage/' . ltrim($user->photo, '/') : null],
                    ['label' => 'Resume / CV', 'url' => $user->resume_path ? '/storage/' . ltrim($user->resume_path, '/') : null],
                    ['label' => 'National ID (NID)', 'url' => $user->nid_path ? '/storage/' . ltrim($user->nid_path, '/') : null],
                    ['label' => 'Certificate', 'url' => $user->certificate_path ? '/storage/' . ltrim($user->certificate_path, '/') : null],
                    ['label' => 'Deed Paper', 'url' => $user->deed_paper_path ? '/storage/' . ltrim($user->deed_paper_path, '/') : null],
                    ['label' => 'IQ Assessment', 'url' => $user->iq_pdf_path ? '/storage/' . ltrim($user->iq_pdf_path, '/') : null],
                ],
            ],
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $previous = [
            'email' => $user->email,
            'emp_id' => $user->emp_id,
        ];

        $user->fill($request->validated());

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        app(EmployeeWebAppSyncService::class)->syncEmployeeUpdated($user->fresh(), $previous);

        return Redirect::route('profile.edit');
    }


    /**
     * Update the user's password.
     */

    public function updatePassword(\Illuminate\Http\Request $request)
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()], // confirmed মানে password_confirmation এর সাথে মিলতে হবে
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        app(EmployeeWebAppSyncService::class)->syncUserPasswordUpdated(
            $request->user()->fresh(),
            $validated['password']
        );

        return back()->with('success', 'Password updated successfully!');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        // Employees are not allowed to permanently delete their own account.
        abort_unless($request->user()->is_admin, 403, 'Account deletion is disabled for employees.');

        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}

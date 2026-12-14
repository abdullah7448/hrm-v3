<?php

namespace App\Http\Controllers;

use App\Models\Candidate;
use App\Models\User;
use App\Support\SecureDocuments;
use Illuminate\Support\Facades\Auth;

class DocumentController extends Controller
{
    /** Logged-in access: the employee themself, an admin of the same company, or a Super Admin. */
    public function employee(User $user, string $field)
    {
        $column = SecureDocuments::EMPLOYEE_FIELDS[$field] ?? abort(404);
        $viewer = Auth::user();

        $allowed = $viewer->id === $user->id
            || $viewer->hasRole('Super Admin')
            || ($viewer->hasRole('Company Admin') && (int) $viewer->company_id === (int) $user->company_id);

        abort_unless($allowed, 403);

        return SecureDocuments::response($user->{$column});
    }

    public function candidate(Candidate $candidate, string $field)
    {
        $column = SecureDocuments::CANDIDATE_FIELDS[$field] ?? abort(404);
        $viewer = Auth::user();

        $allowed = $viewer->hasRole('Super Admin')
            || ($viewer->hasRole('Company Admin') && (int) $viewer->company_id === (int) $candidate->company_id);

        abort_unless($allowed, 403);

        return SecureDocuments::response($candidate->{$column});
    }
}

<?php

namespace App\Services;

use App\Models\Candidate;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Turns an approved job candidate into a NEW employee account.
 *
 * The candidate's email comes from a public form, so it must never be used to pick up an
 * account that already exists (that would hand a stranger the Employee role on, and expose
 * somebody else's account — possibly in another company).
 */
class CandidateApprovalService
{
    /**
     * @return array{0: User, 1: string} the new employee and its one-time temporary password
     *
     * @throws ValidationException when an account with the candidate's email already exists
     */
    public function approve(Candidate $candidate, int $companyId): array
    {
        if (User::where('email', $candidate->email)->exists()) {
            throw ValidationException::withMessages([
                'email' => "An account with {$candidate->email} already exists. Approve was cancelled; add this person manually if they should be an employee.",
            ]);
        }

        $temporaryPassword = self::temporaryPassword();

        $employee = DB::transaction(function () use ($candidate, $companyId, $temporaryPassword) {
            do {
                $randomNumber = random_int(100000, 999999);
                $empId = 'EMP-' . $randomNumber;
                $tipsoiId = (string) $randomNumber;
            } while (User::where('emp_id', $empId)->orWhere('tipsoi_identifier', $tipsoiId)->exists());

            $employee = User::create([
                'name' => $candidate->name,
                'email' => $candidate->email,
                'company_id' => $companyId,
                'phone' => $candidate->phone,
                'emp_id' => $empId,
                'tipsoi_identifier' => $tipsoiId,
                'designation' => $candidate->position ?: 'Employee',
                'shift_type' => 'morning',
                'resume_path' => $candidate->resume_path,
                'nid_path' => $candidate->nid_path,
                'certificate_path' => $candidate->certificate_path,
                'password' => Hash::make($temporaryPassword),
                'is_active' => true,
                'employment_status' => 'active',
            ]);
            $employee->assignRole('Employee');

            $candidate->update(['status' => 'Approved']);

            return $employee;
        });

        return [$employee, $temporaryPassword];
    }

    /** Random, readable temporary password (shown once to the admin who created the account). */
    public static function temporaryPassword(): string
    {
        return Str::password(12, symbols: false);
    }
}

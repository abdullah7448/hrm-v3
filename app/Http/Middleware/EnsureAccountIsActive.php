<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        $companyInactive = ! $user->hasRole('Super Admin')
            && $user->company_id
            && $user->company
            && $user->company->status !== 'active';

        if (! $user->isFrozen() && ! $companyInactive) {
            return $next($request);
        }

        $message = $companyInactive
            ? 'Your company account is not active. Please contact the administrator.'
            : sprintf(
                'Your account has been frozen (%s). Please contact HR.',
                in_array($user->employment_status, ['fired', 'resigned'], true) ? ucfirst($user->employment_status) : 'Frozen'
            );

        // Session-less (JSON) request: just refuse.
        if (! $request->hasSession()) {
            return response()->json(['status' => false, 'message' => $message], 403);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->withErrors(['email' => $message]);
    }
}

<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;

abstract class Controller
{
    // 🟢 গ্লোবাল হেল্পার মেথড: সুপার অ্যাডমিন ইমপারসনেশন এবং রেগুলার অ্যাডমিনের জন্য
    protected function getActiveCompanyId(): ?int
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user) return null;

        $companyId = ($user->hasRole('Super Admin') && session()->has('active_company_id'))
            ? session('active_company_id')
            : $user->company_id;

        // Always an int: session values are strings and strict (!==) checks against model ids must match.
        return $companyId !== null ? (int) $companyId : null;
    }
}

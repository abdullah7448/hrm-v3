<?php

namespace App\Http\Controllers;

use App\Models\SystemSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class SystemSettingController extends Controller
{
    public function index()
    {
        $logoPath = SystemSetting::getValue('app_logo');
        $appName = SystemSetting::getValue('app_name', config('app.name', 'BluHRM'));

        return Inertia::render('Admin/Settings/Index', [
            'settings' => [
                'app_name' => $appName,
                'app_logo_url' => $logoPath ? '/storage/' . ltrim($logoPath, '/') : null,
            ],
        ]);
    }

    public function update(Request $request)
    {
        $request->validate([
            'app_name' => 'nullable|string|max:100',
            'logo' => 'nullable|image|mimes:png,jpg,jpeg,webp,svg|max:2048',
            'remove_logo' => 'nullable|boolean',
        ]);

        if ($request->filled('app_name')) {
            SystemSetting::setValue('app_name', trim($request->input('app_name')));
        }

        $currentLogo = SystemSetting::getValue('app_logo');

        if ($request->boolean('remove_logo')) {
            if ($currentLogo && Storage::disk('public')->exists($currentLogo)) {
                Storage::disk('public')->delete($currentLogo);
            }
            SystemSetting::setValue('app_logo', null);
        } elseif ($request->hasFile('logo')) {
            if ($currentLogo && Storage::disk('public')->exists($currentLogo)) {
                Storage::disk('public')->delete($currentLogo);
            }
            $path = $request->file('logo')->store('system', 'public');
            SystemSetting::setValue('app_logo', $path);
        }

        return back()->with('success', 'System settings updated successfully!');
    }
}

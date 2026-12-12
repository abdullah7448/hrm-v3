<?php

namespace App\Http\Controllers;

use App\Models\Shift;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ShiftController extends Controller
{
    public function index()
    {
        $companyId = $this->getActiveCompanyId();

        $shifts = Shift::where('company_id', $companyId)
            ->withCount('employees')
            ->orderByDesc('is_active')
            ->orderBy('in_time')
            ->get();

        return Inertia::render('Admin/Shifts/Index', [
            'shifts' => $shifts,
        ]);
    }

    public function store(Request $request)
    {
        $companyId = $this->getActiveCompanyId();

        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'in_time' => ['required', 'regex:/^\d{1,2}:\d{2}(:\d{2})?$/'],
            'out_time' => ['required', 'regex:/^\d{1,2}:\d{2}(:\d{2})?$/'],
            'grace_minutes' => 'required|integer|min:0|max:180',
            'description' => 'nullable|string|max:255',
            'is_active' => 'sometimes|boolean',
        ]);

        Shift::create([
            'company_id' => $companyId,
            'name' => trim($validated['name']),
            'in_time' => Shift::normalizeTimeString($validated['in_time']),
            'out_time' => Shift::normalizeTimeString($validated['out_time']),
            'grace_minutes' => (int) $validated['grace_minutes'],
            'description' => isset($validated['description']) ? trim((string) $validated['description']) : null,
            'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : true,
        ]);

        return back()->with('success', 'Shift created successfully.');
    }

    public function update(Request $request, Shift $shift)
    {
        $companyId = $this->getActiveCompanyId();
        if ((int) $shift->company_id !== (int) $companyId) {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'in_time' => ['required', 'regex:/^\d{1,2}:\d{2}(:\d{2})?$/'],
            'out_time' => ['required', 'regex:/^\d{1,2}:\d{2}(:\d{2})?$/'],
            'grace_minutes' => 'required|integer|min:0|max:180',
            'description' => 'nullable|string|max:255',
            'is_active' => 'sometimes|boolean',
        ]);

        $shift->update([
            'name' => trim($validated['name']),
            'in_time' => Shift::normalizeTimeString($validated['in_time']),
            'out_time' => Shift::normalizeTimeString($validated['out_time']),
            'grace_minutes' => (int) $validated['grace_minutes'],
            'description' => isset($validated['description']) ? trim((string) $validated['description']) : null,
            'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : $shift->is_active,
        ]);

        // Keep legacy shift_type in sync for employees assigned to this shift
        $shift->employees()->update([
            'shift_type' => Shift::inferLegacyShiftType($shift->fresh()),
        ]);

        return back()->with('success', 'Shift updated successfully.');
    }

    public function toggle(Shift $shift)
    {
        $companyId = $this->getActiveCompanyId();
        if ((int) $shift->company_id !== (int) $companyId) {
            abort(403, 'Unauthorized action.');
        }

        $shift->update(['is_active' => ! $shift->is_active]);

        return back()->with('success', 'Shift status updated.');
    }

    public function destroy(Shift $shift)
    {
        $companyId = $this->getActiveCompanyId();
        if ((int) $shift->company_id !== (int) $companyId) {
            abort(403, 'Unauthorized action.');
        }

        $shift->delete();

        return back()->with('success', 'Shift deleted successfully.');
    }
}

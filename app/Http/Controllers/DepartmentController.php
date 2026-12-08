<?php

namespace App\Http\Controllers;

use App\Models\Department;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DepartmentController extends Controller
{
    // ১. List all Departments & Sub-departments
    public function index()
    {
        $companyId = $this->getActiveCompanyId(); // 🟢 Fixed: Get ID from Base Controller

        $departments = Department::with('subDepartments')
            ->where('company_id', $companyId)
            ->whereNull('parent_id')
            ->get();

        return Inertia::render('Admin/Departments/Index', [
            'departments' => $departments
        ]);
    }

    // ২. Create new Department / Sub-department
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'parent_id' => 'nullable|exists:departments,id' 
        ]);
        
        $companyId = $this->getActiveCompanyId(); // 🟢 Fixed

        Department::create([
            'name' => $request->name,
            'parent_id' => $request->parent_id,
            'company_id' => $companyId
        ]);
        
        return back()->with('success', 'Department created successfully.');
    }

    // ৩. Update Department
    public function update(Request $request, Department $department)
    {
        $companyId = $this->getActiveCompanyId(); // 🟢 Fixed

        if ($department->company_id !== $companyId) {
            abort(403, 'Unauthorized action.');
        }
        
        $request->validate(['name' => 'required|string|max:255']);
        
        $department->update(['name' => $request->name]);
        
        return back()->with('success', 'Department updated successfully.');
    }

    // ৪. Delete Department
    public function destroy(Department $department)
    {
        $companyId = $this->getActiveCompanyId(); // 🟢 Fixed

        if ($department->company_id !== $companyId) {
            abort(403, 'Unauthorized action.');
        }
        
        // Delete all sub-departments first
        Department::where('parent_id', $department->id)->delete();
        $department->delete();
        
        return back()->with('success', 'Department deleted successfully.');
    }
}
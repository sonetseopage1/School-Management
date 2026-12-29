<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Student;
use App\Models\User;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Super admin: create branches and their managers, and switch which branch the portal shows. */
class BranchController extends Controller
{
    public function index(): View
    {
        $branches = Branch::query()
            ->with('managers')
            ->orderBy('id')
            ->get();

        $students = Student::withoutGlobalScopes()->where('status', 'active')->selectRaw('branch_id, count(*) c')->groupBy('branch_id')->pluck('c', 'branch_id');
        $staff = User::query()->whereIn('role', ['teacher', 'accounts'])->selectRaw('branch_id, count(*) c')->groupBy('branch_id')->pluck('c', 'branch_id');
        $classes = DB::table('school_classes')->selectRaw('branch_id, count(*) c')->groupBy('branch_id')->pluck('c', 'branch_id');

        return view('admin.branches.index', compact('branches', 'students', 'staff', 'classes'));
    }

    public function create(): View
    {
        return view('admin.branches.form', ['branch' => new Branch(['is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $manager = $request->validate([
            'manager_name' => 'nullable|string|max:120',
            'manager_email' => ['nullable', 'email', 'max:150', 'unique:users,email'],
            'manager_phone' => ['nullable', 'string', 'max:30', 'unique:users,phone'],
            'manager_password' => 'nullable|string|min:6',
        ]);

        $branch = Branch::create($data);

        if (filled($manager['manager_name'] ?? null)) {
            $request->validate([
                'manager_email' => 'required_without:manager_phone',
                'manager_password' => 'required',
            ], ['manager_email.required_without' => __('Provide an email or a phone number to log in.')]);

            User::create([
                'name' => $manager['manager_name'],
                'email' => $manager['manager_email'] ?? null,
                'phone' => $manager['manager_phone'] ?? null,
                'password' => $manager['manager_password'],
                'role' => 'branch_manager',
                'branch_id' => $branch->id,
                'is_active' => true,
            ]);
        }

        return redirect()->route('app.branches.index')->with('ok', __('Branch added.'));
    }

    public function edit(Branch $branch): View
    {
        return view('admin.branches.form', compact('branch'));
    }

    public function update(Request $request, Branch $branch): RedirectResponse
    {
        $branch->update($this->validated($request, $branch));

        return redirect()->route('app.branches.index')->with('ok', __('Saved.'));
    }

    public function destroy(Branch $branch): RedirectResponse
    {
        $hasData = User::where('branch_id', $branch->id)->exists()
            || DB::table('school_classes')->where('branch_id', $branch->id)->exists()
            || DB::table('students')->where('branch_id', $branch->id)->exists();

        if ($hasData || $branch->id === Branch::mainId()) {
            return back()->with('warn', __('This branch still has people or classes (or is the main branch), so it cannot be deleted. Deactivate it instead.'));
        }

        $branch->delete();

        return redirect()->route('app.branches.index')->with('ok', __('Deleted.'));
    }

    /** Super admin: look at one branch (or all of them) across the whole portal. */
    public function switch(Request $request): RedirectResponse
    {
        $id = $request->input('branch');
        if ($id && Branch::whereKey($id)->exists()) {
            session([BranchContext::SESSION_KEY => (int) $id]);
        } else {
            session()->forget(BranchContext::SESSION_KEY);
        }

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Branch $branch = null): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'name_bn' => 'nullable|string|max:150',
            'code' => ['required', 'string', 'max:20', 'alpha_dash', Rule::unique('branches', 'code')->ignore($branch?->id)],
            'address' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:150',
        ]);
        $data['code'] = strtoupper($data['code']);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}

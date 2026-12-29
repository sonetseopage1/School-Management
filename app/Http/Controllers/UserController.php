<?php

namespace App\Http\Controllers;

use App\Models\TeacherProfile;
use App\Models\User;
use App\Support\BranchContext;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Super admin and branch managers: manage staff and guardian accounts (branch managers only inside their branch). */
class UserController extends Controller
{
    private const SUPER_MANAGED = ['teacher', 'accounts', 'guardian', 'branch_manager', 'admin'];

    private const BRANCH_MANAGED = ['teacher', 'accounts', 'guardian'];

    /** Roles the logged-in person may create and edit. */
    private function managed(): array
    {
        return auth()->user()->isSuperAdmin() ? self::SUPER_MANAGED : self::BRANCH_MANAGED;
    }

    /** A branch manager may only reach accounts of their own branch (and never admins or other managers). */
    private function authorizeAccount(User $user): void
    {
        $me = auth()->user();
        if ($me->isSuperAdmin()) {
            return;
        }
        abort_unless(in_array($user->role, self::BRANCH_MANAGED, true) && (int) $user->branch_id === (int) $me->branch_id, 404);
    }

    public function index(Request $request)
    {
        $role = in_array($request->query('role'), $this->managed()) ? $request->query('role') : 'teacher';
        $users = User::where('role', $role)->inMyBranches()->with('branch')
            ->when($request->query('q'), fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('name_bn', 'like', "%$s%")->orWhere('phone', 'like', "%$s%")->orWhere('email', 'like', "%$s%")))
            ->with($role === 'teacher' ? 'profile' : ($role === 'guardian' ? 'children' : []))
            ->orderBy('name')->paginate(20)->withQueryString();

        return view('admin.users.index', ['users' => $users, 'role' => $role, 'roles' => $this->managed()]);
    }

    public function create(Request $request)
    {
        $role = in_array($request->query('role'), $this->managed()) ? $request->query('role') : 'teacher';

        $branchId = $request->query('branch', BranchContext::picked()?->id ?? auth()->user()->branch_id);

        return view('admin.users.form', [
            'user' => new User(['role' => $role, 'is_active' => true, 'branch_id' => $branchId]),
            'profile' => new TeacherProfile(['show_public' => true]),
            'branches' => BranchContext::choices(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['password'] = $request->validate(['password' => 'required|string|min:6'])['password'];
        if ($request->hasFile('avatar')) {
            $data['avatar'] = store_upload($request->file('avatar'), 'avatars');
        }
        $data['branch_id'] = $this->branchFor($request, $data['role']);
        $user = User::create($data);
        $this->saveProfile($request, $user);

        return redirect()->route('app.users.index', ['role' => $user->role])->with('ok', __('Saved.'));
    }

    public function edit(User $user)
    {
        $this->authorizeAccount($user);

        return view('admin.users.form', [
            'user' => $user,
            'profile' => $user->profile ?? new TeacherProfile(['show_public' => true]),
            'branches' => BranchContext::choices(),
        ]);
    }

    public function update(Request $request, User $user)
    {
        $this->authorizeAccount($user);
        $data = $this->validated($request, $user);
        if ($request->user()->isSuperAdmin() && $user->role !== 'admin') {
            $data['branch_id'] = $this->branchFor($request, $user->role);
        }
        if ($request->filled('password')) {
            $data['password'] = $request->validate(['password' => 'string|min:6'])['password'];
        }
        if ($request->hasFile('avatar')) {
            delete_upload($user->avatar);
            $data['avatar'] = store_upload($request->file('avatar'), 'avatars');
        }
        $user->update($data);
        $this->saveProfile($request, $user);

        return redirect()->route('app.users.index', ['role' => $user->role])->with('ok', __('Saved.'));
    }

    public function destroy(Request $request, User $user)
    {
        $this->authorizeAccount($user);
        abort_if($user->id === $request->user()->id, 422, __('You cannot delete your own account.'));
        delete_upload($user->avatar);
        $user->delete();

        return back()->with('ok', __('Deleted.'));
    }

    /** Branch of a new/edited account: picked by the super admin, forced to their own branch for a manager. */
    private function branchFor(Request $request, string $role): ?int
    {
        if ($role === 'admin') {
            return null;
        }

        $me = $request->user();
        if (! $me->isSuperAdmin()) {
            return (int) $me->branch_id;
        }

        $request->validate(['branch_id' => 'required|exists:branches,id'], ['branch_id.required' => __('Choose a branch for this account.')]);

        return (int) $request->input('branch_id');
    }

    private function validated(Request $request, ?User $user = null): array
    {
        $data = $request->validate([
            'role' => [$user ? 'prohibited' : 'required', Rule::in($this->managed())],
            'name' => 'required|string|max:120',
            'name_bn' => 'nullable|string|max:120',
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user?->id)],
            'phone' => ['nullable', 'string', 'max:30', Rule::unique('users', 'phone')->ignore($user?->id)],
            'avatar' => 'nullable|image|max:3072',
        ]);
        $request->validate(['email' => 'required_without:phone'], ['email.required_without' => __('Provide an email or a phone number to log in.')]);
        $data['is_active'] = $request->boolean('is_active');
        unset($data['avatar']);

        return $data;
    }

    private function saveProfile(Request $request, User $user): void
    {
        if ($user->role !== 'teacher') {
            return;
        }
        $p = $request->validate([
            'designation' => 'nullable|string|max:120',
            'designation_bn' => 'nullable|string|max:120',
            'qualification' => 'nullable|string|max:200',
            'qualification_bn' => 'nullable|string|max:200',
            'specialty' => 'nullable|string|max:150',
            'specialty_bn' => 'nullable|string|max:150',
            'experience_years' => 'nullable|integer|min:0|max:60',
            'bio' => 'nullable|string|max:2000',
            'bio_bn' => 'nullable|string|max:2000',
            'sort_order' => 'nullable|integer|min:0',
        ]);
        $p['experience_years'] = $p['experience_years'] ?? 0;
        $p['sort_order'] = $p['sort_order'] ?? 0;
        $p['show_public'] = $request->boolean('show_public');
        TeacherProfile::updateOrCreate(['user_id' => $user->id], $p);
    }
}

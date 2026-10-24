<?php

namespace App\Http\Controllers;

use App\Models\TeacherProfile;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Admin: manage staff and guardian accounts. */
class UserController extends Controller
{
    private const MANAGED = ['teacher', 'accounts', 'guardian', 'admin'];

    public function index(Request $request)
    {
        $role = in_array($request->query('role'), self::MANAGED) ? $request->query('role') : 'teacher';
        $users = User::where('role', $role)
            ->when($request->query('q'), fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('name_bn', 'like', "%$s%")->orWhere('phone', 'like', "%$s%")->orWhere('email', 'like', "%$s%")))
            ->with($role === 'teacher' ? 'profile' : ($role === 'guardian' ? 'children' : []))
            ->orderBy('name')->paginate(20)->withQueryString();

        return view('admin.users.index', ['users' => $users, 'role' => $role, 'roles' => self::MANAGED]);
    }

    public function create(Request $request)
    {
        $role = in_array($request->query('role'), self::MANAGED) ? $request->query('role') : 'teacher';

        return view('admin.users.form', ['user' => new User(['role' => $role, 'is_active' => true]), 'profile' => new TeacherProfile(['show_public' => true])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['password'] = $request->validate(['password' => 'required|string|min:6'])['password'];
        if ($request->hasFile('avatar')) {
            $data['avatar'] = store_upload($request->file('avatar'), 'avatars');
        }
        $user = User::create($data);
        $this->saveProfile($request, $user);

        return redirect()->route('app.users.index', ['role' => $user->role])->with('ok', __('Saved.'));
    }

    public function edit(User $user)
    {
        return view('admin.users.form', ['user' => $user, 'profile' => $user->profile ?? new TeacherProfile(['show_public' => true])]);
    }

    public function update(Request $request, User $user)
    {
        $data = $this->validated($request, $user);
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
        abort_if($user->id === $request->user()->id, 422, __('You cannot delete your own account.'));
        delete_upload($user->avatar);
        $user->delete();

        return back()->with('ok', __('Deleted.'));
    }

    private function validated(Request $request, ?User $user = null): array
    {
        $data = $request->validate([
            'role' => [$user ? 'prohibited' : 'required', Rule::in(self::MANAGED)],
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

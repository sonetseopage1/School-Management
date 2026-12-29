<?php

namespace App\Models;

use App\Models\Concerns\Translates;
use App\Support\BranchContext;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable, Translates;

    protected $guarded = [];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'is_active' => 'boolean'];
    }

    public const ROLES = ['admin', 'branch_manager', 'accounts', 'teacher', 'guardian', 'student'];

    /**
     * A branch manager passes every "admin" check (inside their own branch, where data is scoped);
     * only the super admin passes "super".
     */
    public function hasRole(string ...$roles): bool
    {
        if (in_array('super', $roles, true)) {
            return $this->role === 'admin';
        }

        return in_array($this->role, $roles, true)
            || ($this->role === 'branch_manager' && in_array('admin', $roles, true));
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isStaff(): bool
    {
        return $this->hasRole('admin', 'accounts', 'teacher');
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * Branch ids whose data this person may see: null for the super admin (every branch, or the one picked in
     * the switcher), their own branch for branch staff, and their children's branches for a guardian.
     *
     * @return array<int, int>|null
     */
    public function branchIds(): ?array
    {
        if ($this->role === 'admin') {
            $picked = session(BranchContext::SESSION_KEY);

            return $picked ? [(int) $picked] : null;
        }

        if (in_array($this->role, ['branch_manager', 'teacher', 'accounts'], true)) {
            return [(int) $this->branch_id];
        }

        return $this->familyStudents()->pluck('branch_id')->filter()->unique()->values()->map(fn ($id) => (int) $id)->all();
    }

    /** People of the branches the given viewer works in (everyone for the super admin with no branch picked). */
    public function scopeInMyBranches($query, ?User $viewer = null)
    {
        $ids = ($viewer ?? auth()->user())?->branchIds();

        return $ids === null ? $query : $query->whereIn($query->getModel()->qualifyColumn('branch_id'), $ids);
    }

    public function profile()
    {
        return $this->hasOne(TeacherProfile::class);
    }

    /** Children linked to a guardian account. */
    public function children()
    {
        return $this->hasMany(Student::class, 'guardian_id');
    }

    /** Student record for a student login. */
    public function student()
    {
        return $this->hasOne(Student::class, 'user_id');
    }

    /** Students this family account may view (guardian: children, student: self). */
    public function familyStudents()
    {
        if ($this->role === 'guardian') {
            return $this->children()->with(['schoolClass', 'section'])->get();
        }
        if ($this->role === 'student') {
            return Student::with(['schoolClass', 'section'])->where('user_id', $this->id)->get();
        }

        return collect();
    }

    /** Pick the child being viewed from the family's students (defaults to the first). */
    public function pickStudent($id = null): ?Student
    {
        $list = $this->familyStudents();

        return $list->firstWhere('id', (int) $id) ?? $list->first();
    }

    public function displayName(): string
    {
        return $this->t('name') ?: $this->name;
    }

    public function avatarUrl(): string
    {
        return media($this->avatar) ?? 'https://ui-avatars.com/api/?background=4667F5&color=fff&bold=true&name='.urlencode($this->name);
    }

    public function roleLabel(): string
    {
        return self::roleName($this->role);
    }

    public static function roleName(string $role): string
    {
        return match ($role) {
            'admin' => __('Super Admin'),
            'branch_manager' => __('Branch Manager'),
            default => __(ucfirst($role)),
        };
    }

    public function unreadMessages(): int
    {
        return Message::where('recipient_id', $this->id)->whereNull('read_at')->count();
    }
}

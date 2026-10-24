<?php

namespace App\Models;

use App\Models\Concerns\Translates;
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

    public const ROLES = ['admin', 'accounts', 'teacher', 'guardian', 'student'];

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isStaff(): bool
    {
        return $this->hasRole('admin', 'accounts', 'teacher');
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
        return __(ucfirst($this->role));
    }

    public function unreadMessages(): int
    {
        return Message::where('recipient_id', $this->id)->whereNull('read_at')->count();
    }
}

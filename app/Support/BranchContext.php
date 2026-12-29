<?php

namespace App\Support;

use App\Models\Branch;
use App\Models\User;

/**
 * Which branch the current request works inside.
 *
 * - branch manager, teacher, accounts: always their own branch (0 when they have none, so they see nothing)
 * - super admin: the branch picked in the switcher, or null for "all branches"
 * - guardians, students and visitors: not limited here (they only reach their own family's data)
 */
class BranchContext
{
    public const SESSION_KEY = 'branch_filter';

    /** Roles locked to one branch. */
    private const BRANCH_ROLES = ['branch_manager', 'teacher', 'accounts'];

    public static function id(): ?int
    {
        $user = auth()->user();
        if (! $user instanceof User) {
            return null;
        }

        if (in_array($user->role, self::BRANCH_ROLES, true)) {
            return (int) $user->branch_id;
        }

        if ($user->role === 'admin') {
            $picked = session(self::SESSION_KEY);

            return $picked ? (int) $picked : null;
        }

        return null;
    }

    /** Branch the super admin has picked in the switcher (null: all branches). */
    public static function picked(): ?Branch
    {
        $id = session(self::SESSION_KEY);

        return $id ? Branch::find($id) : null;
    }

    /** True when the logged-in person must choose a branch before creating branch-owned data. */
    public static function mustChoose(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->role === 'admin' && self::id() === null;
    }

    /** Branches the logged-in user can pick from in forms: all for the super admin, their own otherwise. */
    public static function choices()
    {
        $user = auth()->user();
        $query = Branch::query()->where('is_active', true)->orderBy('name');

        return $user instanceof User && $user->role === 'admin'
            ? $query->get()
            : $query->whereKey((int) $user?->branch_id)->get();
    }
}

<?php

namespace App\Policies;

use App\Models\EnumStatus;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class EnumStatusPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        if ($user->hasPermissionTo('read mstEnumStatus')) {
            return true;
        }
        return false;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, EnumStatus $enumStatus): bool
    {
        if ($user->hasPermissionTo('read mstEnumStatus')) {
            return true;
        }
        return false;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        if ($user->hasPermissionTo('create mstEnumStatus')) {
            return true;
        }
        return false;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, EnumStatus $enumStatus): bool
    {
        if ($user->hasPermissionTo('update mstEnumStatus')) {
            return true;
        }
        return false;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, EnumStatus $enumStatus): bool
    {
        if ($user->hasPermissionTo('delete mstEnumStatus')) {
            return true;
        }
        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, EnumStatus $enumStatus): bool
    {
        return true;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, EnumStatus $enumStatus): bool
    {
        return true;
    }
}

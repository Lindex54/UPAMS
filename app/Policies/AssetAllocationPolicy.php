<?php

namespace App\Policies;

use App\Models\AssetAllocation;
use App\Models\User;

class AssetAllocationPolicy
{
    /** @var list<string> */
    private const VIEWING_ROLES = [
        'System Administrator',
        'University Management',
        'University Property / Estates Manager',
        'Campus Property Officer',
        'Finance Officer',
    ];

    /** @var list<string> */
    private const MANAGING_ROLES = [
        'System Administrator',
        'University Property / Estates Manager',
        'Campus Property Officer',
    ];

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->is_active && in_array($user->role?->name, self::VIEWING_ROLES, true);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, AssetAllocation $assetAllocation): bool
    {
        return $this->viewAny($user);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->is_active && in_array($user->role?->name, self::MANAGING_ROLES, true);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, AssetAllocation $assetAllocation): bool
    {
        return $this->create($user) && $assetAllocation->isActive();
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, AssetAllocation $assetAllocation): bool
    {
        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, AssetAllocation $assetAllocation): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, AssetAllocation $assetAllocation): bool
    {
        return false;
    }
}

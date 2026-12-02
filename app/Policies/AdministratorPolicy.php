<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Every panel user is an administrator today, so every ability is granted to
 * an authenticated user. A guest never reaches a policy method: the User
 * parameter is not nullable. Roles, when they come, are introduced here, in
 * isAdministrator(). Filament checks the abilities below, the relation
 * abilities included; a missing method would deny.
 *
 * Restrictions that do not depend on the user stay where they are: resources
 * without create or edit pages, RestrictedDeleteAction, no force delete of
 * links.
 */
abstract class AdministratorPolicy
{
    public function associate(User $user, ?Model $model = null): bool
    {
        return $this->isAdministrator($user);
    }

    public function associateAny(User $user): bool
    {
        return $this->isAdministrator($user);
    }

    public function attach(User $user, ?Model $model = null): bool
    {
        return $this->isAdministrator($user);
    }

    public function attachAny(User $user): bool
    {
        return $this->isAdministrator($user);
    }

    public function create(User $user): bool
    {
        return $this->isAdministrator($user);
    }

    public function delete(User $user, Model $model): bool
    {
        return $this->isAdministrator($user);
    }

    public function deleteAny(User $user): bool
    {
        return $this->isAdministrator($user);
    }

    public function detach(User $user, ?Model $model = null): bool
    {
        return $this->isAdministrator($user);
    }

    public function detachAny(User $user): bool
    {
        return $this->isAdministrator($user);
    }

    public function dissociate(User $user, ?Model $model = null): bool
    {
        return $this->isAdministrator($user);
    }

    public function dissociateAny(User $user): bool
    {
        return $this->isAdministrator($user);
    }

    public function forceDelete(User $user, Model $model): bool
    {
        return $this->isAdministrator($user);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $this->isAdministrator($user);
    }

    public function reorder(User $user): bool
    {
        return $this->isAdministrator($user);
    }

    public function replicate(User $user, Model $model): bool
    {
        return $this->isAdministrator($user);
    }

    public function restore(User $user, Model $model): bool
    {
        return $this->isAdministrator($user);
    }

    public function restoreAny(User $user): bool
    {
        return $this->isAdministrator($user);
    }

    public function update(User $user, Model $model): bool
    {
        return $this->isAdministrator($user);
    }

    public function view(User $user, Model $model): bool
    {
        return $this->isAdministrator($user);
    }

    public function viewAny(User $user): bool
    {
        return $this->isAdministrator($user);
    }

    protected function isAdministrator(User $user): bool
    {
        return true;
    }
}

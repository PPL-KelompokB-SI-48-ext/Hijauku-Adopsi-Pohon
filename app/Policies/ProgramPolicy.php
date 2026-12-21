<?php

namespace App\Policies;

use App\Models\Program;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class ProgramPolicy extends ManagerOnlyPolicy
{
    protected function managerRestrictedAbilities(): array
    {
        return ['update', 'delete', 'restore', 'forceDelete', 'activate', 'complete', 'archive'];
    }

    public function viewAny(User $user): bool
    {
        return $user->isManager();
    }

    public function view(User $user, Model $model): bool
    {
        return $model instanceof Program && $user->isManager();
    }

    public function create(User $user, ?Model $model = null): bool
    {
        return $user->isManager();
    }

    public function update(User $user, Model $model): bool
    {
        return $user->isManager() && $model instanceof Program && in_array($model->status, ['draft', 'active'], true);
    }

    public function delete(User $user, Model $model): bool
    {
        return $user->isManager() && $model instanceof Program && $model->status === 'draft' && ! ($model->sites_exists ?? $model->sites()->exists());
    }

    public function activate(User $user, Model $model): bool
    {
        return $model instanceof Program && $user->isManager();
    }

    public function complete(User $user, Model $model): bool
    {
        return $model instanceof Program && $user->isManager();
    }

    public function archive(User $user, Model $model): bool
    {
        return $model instanceof Program && $user->isManager();
    }
}

<?php

namespace App\Policies;

use App\Models\Plot;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class PlotPolicy extends ManagerOnlyPolicy
{
    protected function managerRestrictedAbilities(): array
    {
        return ['update', 'delete', 'close'];
    }

    public function viewAny(User $user): bool
    {
        return $user->isManager();
    }

    public function view(User $user, Model $model): bool
    {
        return $model instanceof Plot && $user->isManager();
    }

    public function create(User $user, ?Model $model = null): bool
    {
        return $user->isManager();
    }

    public function update(User $user, Model $model): bool
    {
        return $user->isManager() && $model instanceof Plot && $model->status === 'open';
    }

    public function delete(User $user, Model $model): bool
    {
        return $user->isManager() && $model instanceof Plot && $this->update($user, $model) && ! $model->inUse();
    }

    public function close(User $user, Plot $plot): bool
    {
        return $user->isManager();
    }
}

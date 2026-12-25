<?php

declare(strict_types=1);

namespace Atendwa\Reporting\Concerns;

use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Database\Eloquent\Model;

trait UsesPolicySetup
{
    public function viewAny(Authorizable $user): bool
    {
        return $user->can($this->permission('ViewAny'));
    }

    public function view(Authorizable $user, Model $model): bool
    {
        return $user->can($this->permission('View')) && filled($model->getKey());
    }

    public function create(Authorizable $user): bool
    {
        return $user->can($this->permission('Create'));
    }

    public function update(Authorizable $user, Model $model): bool
    {
        return $user->can($this->permission('Update'));
    }

    public function delete(Authorizable $user, Model $model): bool
    {
        return $user->can($this->permission('Delete'));
    }

    public function deleteAny(Authorizable $user): bool
    {
        return $user->can($this->permission('DeleteAny'));
    }

    public function forceDelete(Authorizable $user, Model $model): bool
    {
        return $user->can($this->permission('ForceDelete'));
    }

    public function forceDeleteAny(Authorizable $user): bool
    {
        return $user->can($this->permission('ForceDeleteAny'));
    }

    public function restore(Authorizable $user, Model $model): bool
    {
        return $user->can($this->permission('Restore'));
    }

    public function restoreAny(Authorizable $user): bool
    {
        return $user->can($this->permission('RestoreAny'));
    }

    public function replicate(Authorizable $user, Model $model): bool
    {
        return $user->can($this->permission('Replicate'));
    }

    public function custom(Authorizable $user, string $ability): bool
    {
        return $user->can($this->permission($ability));
    }

    protected function permission(string $prefix): string
    {
        $resource = str_replace('Resource', '', class_basename($this->resource));

        return $prefix . config()->string('filament-shield.permissions.separator', ':') . $resource;
    }
}

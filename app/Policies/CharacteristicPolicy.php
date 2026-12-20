<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Characteristic;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class CharacteristicPolicy
{
    use HandlesAuthorization;

    protected function getGuard(): ?string
    {
        return Filament::getCurrentPanel()?->getAuthGuard();
    }

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:Characteristic', $this->getGuard());
    }

    public function view(AuthUser $authUser, Characteristic $characteristic): bool
    {
        return $authUser->can('View:Characteristic', $this->getGuard());
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:Characteristic', $this->getGuard());
    }

    public function update(AuthUser $authUser, Characteristic $characteristic): bool
    {
        return $authUser->can('Update:Characteristic', $this->getGuard());
    }

    public function delete(AuthUser $authUser, Characteristic $characteristic): bool
    {
        return $authUser->can('Delete:Characteristic', $this->getGuard());
    }

    public function restore(AuthUser $authUser, Characteristic $characteristic): bool
    {
        return $authUser->can('Restore:Characteristic', $this->getGuard());
    }

    public function forceDelete(AuthUser $authUser, Characteristic $characteristic): bool
    {
        return $authUser->can('ForceDelete:Characteristic', $this->getGuard());
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:Characteristic', $this->getGuard());
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:Characteristic', $this->getGuard());
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:Characteristic', $this->getGuard());
    }

    public function replicate(AuthUser $authUser, Characteristic $characteristic): bool
    {
        return $authUser->can('Replicate:Characteristic', $this->getGuard());
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:Characteristic', $this->getGuard());
    }
}

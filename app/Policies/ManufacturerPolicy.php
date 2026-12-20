<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Manufacturer;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class ManufacturerPolicy
{
    use HandlesAuthorization;

    protected function getGuard(): ?string
    {
        return Filament::getCurrentPanel()?->getAuthGuard();
    }

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:Manufacturer', $this->getGuard());
    }

    public function view(AuthUser $authUser, Manufacturer $manufacturer): bool
    {
        return $authUser->can('View:Manufacturer', $this->getGuard());
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:Manufacturer', $this->getGuard());
    }

    public function update(AuthUser $authUser, Manufacturer $manufacturer): bool
    {
        return $authUser->can('Update:Manufacturer', $this->getGuard());
    }

    public function delete(AuthUser $authUser, Manufacturer $manufacturer): bool
    {
        return $authUser->can('Delete:Manufacturer', $this->getGuard());
    }

    public function restore(AuthUser $authUser, Manufacturer $manufacturer): bool
    {
        return $authUser->can('Restore:Manufacturer', $this->getGuard());
    }

    public function forceDelete(AuthUser $authUser, Manufacturer $manufacturer): bool
    {
        return $authUser->can('ForceDelete:Manufacturer', $this->getGuard());
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:Manufacturer', $this->getGuard());
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:Manufacturer', $this->getGuard());
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:Manufacturer', $this->getGuard());
    }

    public function replicate(AuthUser $authUser, Manufacturer $manufacturer): bool
    {
        return $authUser->can('Replicate:Manufacturer', $this->getGuard());
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:Manufacturer', $this->getGuard());
    }
}

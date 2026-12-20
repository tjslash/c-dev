<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Measure;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class MeasurePolicy
{
    use HandlesAuthorization;

    protected function getGuard(): ?string
    {
        return Filament::getCurrentPanel()?->getAuthGuard();
    }

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:Measure', $this->getGuard());
    }

    public function view(AuthUser $authUser, Measure $measure): bool
    {
        return $authUser->can('View:Measure', $this->getGuard());
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:Measure', $this->getGuard());
    }

    public function update(AuthUser $authUser, Measure $measure): bool
    {
        return $authUser->can('Update:Measure', $this->getGuard());
    }

    public function delete(AuthUser $authUser, Measure $measure): bool
    {
        return $authUser->can('Delete:Measure', $this->getGuard());
    }

    public function restore(AuthUser $authUser, Measure $measure): bool
    {
        return $authUser->can('Restore:Measure', $this->getGuard());
    }

    public function forceDelete(AuthUser $authUser, Measure $measure): bool
    {
        return $authUser->can('ForceDelete:Measure', $this->getGuard());
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:Measure', $this->getGuard());
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:Measure', $this->getGuard());
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:Measure', $this->getGuard());
    }

    public function replicate(AuthUser $authUser, Measure $measure): bool
    {
        return $authUser->can('Replicate:Measure', $this->getGuard());
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:Measure', $this->getGuard());
    }
}

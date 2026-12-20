<?php

namespace App\Policies;

use App\Models\ProductVariant;
use App\Models\User;

class ProductVariantPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:Product');
    }

    public function view(User $user, ProductVariant $productVariant): bool
    {
        return $user->can('View:Product');
    }

    public function create(User $user): bool
    {
        return $user->can('Create:Product');
    }

    public function update(User $user, ProductVariant $productVariant): bool
    {
        return $user->can('Update:Product');
    }

    public function delete(User $user, ProductVariant $productVariant): bool
    {
        return $user->can('Delete:Product');
    }

    public function restore(User $user, ProductVariant $productVariant): bool
    {
        return $user->can('Restore:Product');
    }

    public function forceDelete(User $user, ProductVariant $productVariant): bool
    {
        return $user->can('ForceDelete:Product');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:Product');
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:Product');
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:Product');
    }
}

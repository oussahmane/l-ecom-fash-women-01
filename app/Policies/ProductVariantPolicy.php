<?php

namespace App\Policies;

use App\Models\ProductVariant;
use App\Models\User;

class ProductVariantPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('products.manage');
    }

    public function view(User $user, ProductVariant $variant): bool
    {
        return $user->can('products.manage');
    }

    public function create(User $user): bool
    {
        return $user->can('products.manage');
    }

    public function update(User $user, ProductVariant $variant): bool
    {
        return $user->can('products.manage');
    }

    public function delete(User $user, ProductVariant $variant): bool
    {
        return $user->can('products.manage');
    }
}

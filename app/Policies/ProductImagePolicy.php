<?php

namespace App\Policies;

use App\Models\ProductImage;
use App\Models\User;

class ProductImagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('products.manage');
    }

    public function view(User $user, ProductImage $image): bool
    {
        return $user->can('products.manage');
    }

    public function create(User $user): bool
    {
        return $user->can('products.manage');
    }

    public function update(User $user, ProductImage $image): bool
    {
        return $user->can('products.manage');
    }

    public function delete(User $user, ProductImage $image): bool
    {
        return $user->can('products.manage');
    }
}

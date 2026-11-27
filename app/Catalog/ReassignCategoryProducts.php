<?php

namespace App\Catalog;

use App\Models\Category;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ReassignCategoryProducts
{
    public function delete(Category $category, ?int $targetId): void
    {
        DB::transaction(function () use ($category, $targetId): void {
            $hasProducts = $category->products()->withTrashed()->exists();

            if ($hasProducts) {
                $target = Category::query()
                    ->whereKey($targetId)
                    ->whereKeyNot($category->id)
                    ->first();

                if ($target === null) {
                    throw ValidationException::withMessages([
                        'reassign_to' => __('admin.categories.reassign_required'),
                    ]);
                }

                $category->products()->withTrashed()->update([
                    'category_id' => $target->id,
                ]);
            }

            $category->delete();
        });
    }
}

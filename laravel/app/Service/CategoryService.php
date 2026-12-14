<?php

namespace App\Services;

use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class CategoryService
{
    public function listForUser(User $user, ?string $type = null): Collection
    {
        return Category::availableFor($user->id)
            ->when(
                in_array($type, ['income', 'expense'], true),
                fn ($q) => $q->where('type', $type)
            )
            ->orderBy('type')
            ->orderByRaw('user_id IS NOT NULL') // Predefined first, then custom
            ->orderBy('name')
            ->get();
    }

    public function createForUser(User $user, array $data): Category
    {
        return $user->categories()->create($data);
    }

    public function getForUser(User $user, Category $category): Category
    {
        abort_if(
            ! $category->isPredefined() && $category->user_id !== $user->id,
            403,
            'Unauthorized access to this category.'
        );

        return $category;
    }

    public function update(Category $category, array $data): Category
    {
        $category->update($data);

        return $category->refresh();
    }

    public function deleteForUser(User $user, Category $category): void
    {
        abort_if(
            $category->isPredefined(),
            403,
            'Predefined categories cannot be deleted.'
        );

        abort_if(
            $category->user_id !== $user->id,
            403,
            'Unauthorized access to this category.'
        );

        $category->delete();
    }
}

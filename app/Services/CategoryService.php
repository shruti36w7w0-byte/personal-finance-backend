<?php

namespace App\Services;

use App\Models\Category;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;

class CategoryService
{
    /**
     * Get categories of logged-in user.
     */
    public function getCategories(): LengthAwarePaginator
    {
        $userId = auth()->id();
        $perPage = (int) request('per_page', 100);

        return Category::query()
            ->where('user_id', $userId)
            ->latest()
            ->paginate($perPage);
    }

    /**
     * Create category.
     */
    public function create(array $data): Category
    {
        $category = Category::create([
            'user_id' => auth()->id(),
            'name' => $data['name'],
            'type' => $data['type'],
            'status' => $data['status'] ?? 'active',
        ]);

        $this->clearCache();

        return $category;
    }

    /**
     * Update category.
     */
    public function update(Category $category, array $data): Category
    {
        $category->update([
            'name' => $data['name'],
            'type' => $data['type'],
            'status' => $data['status'] ?? $category->status,
        ]);

        $this->clearCache();

        return $category->fresh();
    }

    /**
     * Delete category.
     */
    public function delete(Category $category): void
    {
        $category->delete();

        $this->clearCache();
    }

    /**
     * Clear user's category cache.
     */
    private function clearCache(): void
    {
        $userId = auth()->id();

        Cache::forget(
            "user:{$userId}:categories:active"
        );
    }
}

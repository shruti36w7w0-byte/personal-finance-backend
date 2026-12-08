<?php

namespace App\Http\Controllers;

use App\Http\Requests\CategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use App\Services\CategoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function __construct(
        private CategoryService $categoryService
    ) {
    }

    /**
     * GET /api/categories
     */
    public function index(): JsonResponse
    {
        try {

            $categories = $this->categoryService->getCategories();

            return response()->json([
                'success' => true,
                'message' => 'Categories fetched successfully.',
                'data' => CategoryResource::collection($categories),
                'pagination' => [
                    'current_page' => $categories->currentPage(),
                    'last_page' => $categories->lastPage(),
                    'per_page' => $categories->perPage(),
                    'total' => $categories->total(),
                ],
            ]);

        } catch (\Throwable $e) {

            return response()->json([
                'success' => false,
                'message' => 'Unable to fetch categories.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * POST /api/categories
     */
    public function store(CategoryRequest $request): JsonResponse
    {
        try {

            $category = $this->categoryService->create(
                $request->validated()
            );

            return response()->json([
                'success' => true,
                'message' => 'Category created successfully.',
                'data' => new CategoryResource($category),
            ], 201);

        } catch (\Throwable $e) {

            return response()->json([
                'success' => false,
                'message' => 'Unable to create category.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * PUT /api/categories/{secure_id}
     */
    public function update(
        CategoryRequest $request,
        Category $category
    ): JsonResponse {
        $this->authorize('update', $category);

        try {

            $category = $this->categoryService->update(
                $category,
                $request->validated()
            );

            return response()->json([
                'success' => true,
                'message' => 'Category updated successfully.',
                'data' => new CategoryResource($category),
            ]);

        } catch (\Throwable $e) {

            return response()->json([
                'success' => false,
                'message' => 'Unable to update category.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * DELETE /api/categories/{secure_id}
     */
    public function destroy(Category $category): JsonResponse
    {
        $this->authorize('delete', $category);

        try {

            $this->categoryService->delete($category);

            return response()->json([
                'success' => true,
                'message' => 'Category deleted successfully.',
            ]);

        } catch (\Throwable $e) {

            return response()->json([
                'success' => false,
                'message' => 'Unable to delete category.',
            ], 500);
        }
    }
}
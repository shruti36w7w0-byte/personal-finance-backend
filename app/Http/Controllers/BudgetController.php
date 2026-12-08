<?php

namespace App\Http\Controllers;

use App\Http\Requests\BudgetRequest;
use App\Http\Resources\BudgetResource;
use App\Models\Budget;
use App\Services\BudgetService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BudgetController extends Controller
{
    public function __construct(
        private BudgetService $budgetService
    ) {
    }

    /**
     * Get all budgets.
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $budgets = $this->budgetService->index(
                $request->user()->id
            );

            return response()->json([
                'success' => true,
                'message' => 'Budgets fetched successfully.',
                'data' => BudgetResource::collection($budgets),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Unable to fetch budgets.',
            ], 500);
        }
    }

    /**
     * Create budget.
     */
    public function store(BudgetRequest $request): JsonResponse
    {
        try {
            $budget = $this->budgetService->create(
                $request->validated(),
                $request->user()->id
            );

            return response()->json([
                'success' => true,
                'message' => 'Budget created successfully.',
                'data' => new BudgetResource($budget),
            ], 201);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Unable to create budget.',
            ], 500);
        }
    }

    /**
     * Update budget.
     */
    public function update(
        BudgetRequest $request,
        Budget $budget
    ): JsonResponse {
        try {
            if ($budget->user_id !== $request->user()->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized access.',
                ], 403);
            }

            $budget = $this->budgetService->update(
                $budget,
                $request->validated(),
                $request->user()->id
            );

            return response()->json([
                'success' => true,
                'message' => 'Budget updated successfully.',
                'data' => new BudgetResource($budget),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Unable to update budget.',
            ], 500);
        }
    }

    /**
     * Delete budget.
     */
    public function destroy(
        Request $request,
        Budget $budget
    ): JsonResponse {
        try {
            if ($budget->user_id !== $request->user()->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized access.',
                ], 403);
            }

            $this->budgetService->delete($budget);

            return response()->json([
                'success' => true,
                'message' => 'Budget deleted successfully.',
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Unable to delete budget.',
            ], 500);
        }
    }
}
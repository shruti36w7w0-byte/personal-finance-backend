<?php

namespace App\Services;

use App\Models\Budget;
use App\Models\Transaction;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class BudgetService
{
    /**
     * Get budgets for logged-in user.
     */
public function index(int $userId)
{
    $cacheKey = "user:{$userId}:budgets";

    return Cache::remember(
        $cacheKey,
        now()->addMinutes(10),
        function () use ($userId) {
            return Budget::with('category')
                ->where('user_id', $userId)
                ->orderByDesc('year')
                ->orderByDesc('month')
                ->get();
        }
    );
}
    /**
     * Create a budget.
     */
    public function create(array $data, int $userId): Budget
    {
        return DB::transaction(function () use ($data, $userId) {
            $budget = Budget::create([
                'user_id' => $userId,
                'category_id' => $data['category_id'],
                'amount' => $data['amount'],
                'month' => $data['month'],
                'year' => $data['year'],
            ]);

            $this->clearCache($userId, (int) $budget->month, (int) $budget->year);

            return $budget->load('category');
        });
    }

    /**
     * Update a budget.
     */
    public function update(
        Budget $budget,
        array $data,
        int $userId
    ): Budget {
        return DB::transaction(function () use ($budget, $data, $userId) {
            $oldMonth = (int) $budget->month;
            $oldYear = (int) $budget->year;

            $budget->update([
                'category_id' => $data['category_id'],
                'amount' => $data['amount'],
                'month' => $data['month'],
                'year' => $data['year'],
            ]);

            $this->clearCache($userId, $oldMonth, $oldYear);
            if ($oldMonth !== (int) $budget->month || $oldYear !== (int) $budget->year) {
                $this->clearCache($userId, (int) $budget->month, (int) $budget->year);
            }

            return $budget->fresh('category');
        });
    }

    /**
     * Delete a budget.
     */
    public function delete(Budget $budget): void
    {
        $userId = $budget->user_id;
        $month = (int) $budget->month;
        $year = (int) $budget->year;

        $budget->delete();

        $this->clearCache($userId, $month, $year);
    }

    /**
     * Calculate budget information.
     */
    public function calculateStatus(Budget $budget): array
    {
        $actual = Transaction::where('user_id', $budget->user_id)
            ->where('category_id', $budget->category_id)
            ->where('type', 'expense')
            ->whereMonth('transaction_date', $budget->month)
            ->whereYear('transaction_date', $budget->year)
            ->sum('amount');

        $budgetAmount = (float) $budget->amount;
        $actualAmount = (float) $actual;

        $remaining = $budgetAmount - $actualAmount;

        $usagePercentage = $budgetAmount > 0
            ? ($actualAmount / $budgetAmount) * 100
            : 0;

        if ($usagePercentage > 100) {
            $status = 'Exceeded';
        } elseif ($usagePercentage >= 75) {
            $status = 'Warning';
        } else {
            $status = 'Safe';
        }

        return [
            'budget_amount' => $budgetAmount,
            'actual_amount' => $actualAmount,
            'remaining_amount' => $remaining,
            'usage_percentage' => round($usagePercentage, 2),
            'status' => $status,
        ];
    }

    /**
     * Clear budget-related cache.
     */
    private function clearCache(int $userId, int $month, int $year): void
    {
        Cache::forget("user:{$userId}:budgets");
        Cache::forget("user:{$userId}:dashboard:{$year}:{$month}");
        Cache::forget("user:{$userId}:statistics:{$year}:{$month}");
    }
}
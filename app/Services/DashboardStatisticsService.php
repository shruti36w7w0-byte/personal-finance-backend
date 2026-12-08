<?php

namespace App\Services;

use App\Models\Budget;
use App\Models\Transaction;
use Illuminate\Support\Facades\Cache;

class DashboardStatisticsService
{
    /**
     * Get chart-ready dashboard statistics.
     */
    public function getStatistics(
        int $userId,
        int $month,
        int $year
    ): array {
        $cacheKey = "user:{$userId}:statistics:{$year}:{$month}";

        return Cache::remember(
            $cacheKey,
            now()->addMinutes(10),
            function () use ($userId, $month, $year) {
                return [
                    'income_vs_expense_trend' =>
                        $this->incomeVsExpenseTrend(
                            $userId,
                            $month,
                            $year
                        ),

                    'expense_by_category' =>
                        $this->expenseByCategory(
                            $userId,
                            $month,
                            $year
                        ),

                    'budget_vs_actual' =>
                        $this->budgetVsActual(
                            $userId,
                            $month,
                            $year
                        ),

                    'payment_mode_distribution' =>
                        $this->paymentModeDistribution(
                            $userId,
                            $month,
                            $year
                        ),
                ];
            }
        );
    }

    /**
     * Income vs Expense trend.
     */
    private function incomeVsExpenseTrend(
        int $userId,
        int $month,
        int $year
    ) {
        return Transaction::query()
            ->where('user_id', $userId)
            ->whereMonth('transaction_date', $month)
            ->whereYear('transaction_date', $year)
            ->selectRaw('DAY(transaction_date) as day')
            ->selectRaw(
                "SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) as income"
            )
            ->selectRaw(
                "SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) as expense"
            )
            ->groupByRaw('DAY(transaction_date)')
            ->orderBy('day')
            ->get();
    }

    /**
     * Expense by category.
     */
    private function expenseByCategory(
        int $userId,
        int $month,
        int $year
    ) {
        return Transaction::query()
            ->where('transactions.user_id', $userId)
            ->where('transactions.type', 'expense')
            ->whereMonth(
                'transactions.transaction_date',
                $month
            )
            ->whereYear(
                'transactions.transaction_date',
                $year
            )
            ->join(
                'categories',
                'transactions.category_id',
                '=',
                'categories.id'
            )
            ->selectRaw('categories.name as category')
            ->selectRaw('SUM(transactions.amount) as total')
            ->groupBy(
                'categories.id',
                'categories.name'
            )
            ->orderByDesc('total')
            ->get();
    }

    /**
     * Budget vs actual.
     */
    private function budgetVsActual(
        int $userId,
        int $month,
        int $year
    ) {
        $budgets = Budget::with('category')
            ->where('user_id', $userId)
            ->where('month', $month)
            ->where('year', $year)
            ->get();

        /*
         * Get all actual expenses in one query
         * instead of running one query for every budget.
         */
        $actuals = Transaction::query()
            ->where('user_id', $userId)
            ->where('type', 'expense')
            ->whereMonth('transaction_date', $month)
            ->whereYear('transaction_date', $year)
            ->selectRaw(
                'category_id, SUM(amount) as actual'
            )
            ->groupBy('category_id')
            ->pluck('actual', 'category_id');

        return $budgets->map(function ($budget) use ($actuals) {

            $actual = $actuals->get(
                $budget->category_id,
                0
            );

            return [
                'category' => $budget->category?->name,
                'budget' => (float) $budget->amount,
                'actual' => (float) $actual,
            ];
        })->values();
    }

    /**
     * Payment mode distribution.
     */
    private function paymentModeDistribution(
        int $userId,
        int $month,
        int $year
    ) {
        return Transaction::query()
            ->where('user_id', $userId)
            ->where('type', 'expense')
            ->whereMonth('transaction_date', $month)
            ->whereYear('transaction_date', $year)
            ->selectRaw(
                'payment_mode, SUM(amount) as total'
            )
            ->groupBy('payment_mode')
            ->orderByDesc('total')
            ->get();
    }
}

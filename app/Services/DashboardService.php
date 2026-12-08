<?php

namespace App\Services;

use App\Http\Resources\TransactionResource;
use App\Models\Budget;
use App\Models\Transaction;
use Illuminate\Support\Facades\Cache;

class DashboardService
{
    /**
     * Get dashboard summary.
     */
    public function getDashboard(
        int $userId,
        int $month,
        int $year
    ): array {
        $cacheKey = "user:{$userId}:dashboard:{$year}:{$month}";

        return Cache::remember(
            $cacheKey,
            now()->addMinutes(10),
            function () use ($userId, $month, $year) {

                $transactions = Transaction::where('user_id', $userId)
                    ->whereMonth('transaction_date', $month)
                    ->whereYear('transaction_date', $year);

                $totalIncome = (clone $transactions)
                    ->where('type', 'income')
                    ->sum('amount');

                $totalExpense = (clone $transactions)
                    ->where('type', 'expense')
                    ->sum('amount');

                $balance = $totalIncome - $totalExpense;

                $savingsPercentage = $totalIncome > 0
                    ? (($totalIncome - $totalExpense) / $totalIncome) * 100
                    : 0;

                $topCategories = Transaction::query()
                    ->where('transactions.user_id', $userId)
                    ->where('transactions.type', 'expense')
                    ->whereMonth('transactions.transaction_date', $month)
                    ->whereYear('transactions.transaction_date', $year)
                    ->join(
                        'categories',
                        'transactions.category_id',
                        '=',
                        'categories.id'
                    )
                    ->selectRaw(
                        'categories.name as category, SUM(transactions.amount) as total'
                    )
                    ->groupBy('categories.id', 'categories.name')
                    ->orderByDesc('total')
                    ->limit(5)
                    ->get();

                $recentTransactions = Transaction::with('category')
                    ->where('user_id', $userId)
                    ->whereMonth('transaction_date', $month)
                    ->whereYear('transaction_date', $year)
                    ->latest('transaction_date')
                    ->limit(5)
                    ->get();

                $budgets = Budget::with('category')
                    ->where('user_id', $userId)
                    ->where('month', $month)
                    ->where('year', $year)
                    ->get();

                $budgetUtilization = $budgets->map(function ($budget) {
                    $actual = Transaction::where(
                            'user_id',
                            $budget->user_id
                        )
                        ->where(
                            'category_id',
                            $budget->category_id
                        )
                        ->where('type', 'expense')
                        ->whereMonth(
                            'transaction_date',
                            $budget->month
                        )
                        ->whereYear(
                            'transaction_date',
                            $budget->year
                        )
                        ->sum('amount');

                    $budgetAmount = (float) $budget->amount;
                    $actualAmount = (float) $actual;

                    $usagePercentage = $budgetAmount > 0
                        ? ($actualAmount / $budgetAmount) * 100
                        : 0;

                    return [
                        'category' => $budget->category?->name,
                        'budget_amount' => $budgetAmount,
                        'actual_amount' => $actualAmount,
                        'remaining_amount' =>
                            $budgetAmount - $actualAmount,
                        'usage_percentage' =>
                            round($usagePercentage, 2),
                    ];
                });

                $highestSpendingCategory = $topCategories->first();

                $paymentSummary = Transaction::query()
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
                    ->selectRaw(
                        'payment_mode, SUM(amount) as total'
                    )
                    ->groupBy('payment_mode')
                    ->orderByDesc('total')
                    ->get();

                $financialHealth = $this->getFinancialHealth(
                    $totalIncome,
                    $totalExpense,
                    $savingsPercentage
                );

                return [
                    'period' => [
                        'month' => $month,
                        'year' => $year,
                    ],

                    'summary' => [
                        'total_income' => (float) $totalIncome,
                        'total_expense' => (float) $totalExpense,
                        'balance' => (float) $balance,
                        'savings_percentage' =>
                            round($savingsPercentage, 2),
                    ],

                    'top_categories' => $topCategories,

                    'recent_transactions' => TransactionResource::collection($recentTransactions)->resolve(),

                    'budget_utilization' => $budgetUtilization,

                    'highest_spending_category' =>
                        $highestSpendingCategory,

                    'payment_summary' => $paymentSummary,

                    'financial_health' => $financialHealth,
                ];
            }
        );
    }

    /**
     * Calculate financial health.
     */
    private function getFinancialHealth(
        float $income,
        float $expense,
        float $savingsPercentage
    ): string {
        if ($income <= 0) {
            return 'No Income';
        }

        if ($expense > $income) {
            return 'Poor';
        }

        if ($savingsPercentage >= 30) {
            return 'Excellent';
        }

        if ($savingsPercentage >= 15) {
            return 'Good';
        }

        return 'Needs Attention';
    }
}

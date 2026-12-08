<?php

namespace App\Services;

use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

class TransactionService
{
    /**
     * Get logged-in user's transactions.
     */
    public function getTransactions(array $filters = []): LengthAwarePaginator
    {
        $userId = auth()->id();

        $query = Transaction::query()
            ->where('user_id', $userId)
            ->with('category:id,name,type')
            ->latest('transaction_date');

        // Filter by type
        if (!empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        // Filter by category
        if (!empty($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        // Filter by payment mode
        if (!empty($filters['payment_mode'])) {
            $query->where('payment_mode', $filters['payment_mode']);
        }

        // Filter by minimum amount
        if (!empty($filters['min_amount'])) {
            $query->where('amount', '>=', $filters['min_amount']);
        }

        // Filter by maximum amount
        if (!empty($filters['max_amount'])) {
            $query->where('amount', '<=', $filters['max_amount']);
        }

        // Filter by start date
        if (!empty($filters['from_date'])) {
            $query->whereDate(
                'transaction_date',
                '>=',
                $filters['from_date']
            );
        }

        // Filter by end date
        if (!empty($filters['to_date'])) {
            $query->whereDate(
                'transaction_date',
                '<=',
                $filters['to_date']
            );
        }

        // Keyword search
        if (!empty($filters['keyword'])) {
            $keyword = $filters['keyword'];

            $query->where(function ($q) use ($keyword) {
                $q->where(
                    'description',
                    'LIKE',
                    "%{$keyword}%"
                );
            });
        }

        return $query->paginate(
            $filters['per_page'] ?? 10
        );
    }

    /**
     * Create transaction.
     */
    public function create(array $data): Transaction
    {
        $transaction = new Transaction();

        $transaction->user_id = auth()->id();
        $transaction->category_id = $data['category_id'];
        $transaction->type = $data['type'];
        $transaction->amount = $data['amount'];
        $transaction->transaction_date = $data['transaction_date'];
        $transaction->description = $data['description'] ?? null;
        $transaction->payment_mode = $data['payment_mode'];

        // Encrypt sensitive notes
        if (!empty($data['notes'])) {
            $transaction->encrypted_notes = Crypt::encryptString(
                $data['notes']
            );
        }

        $transaction->tags = $data['tags'] ?? null;

        $transaction->save();

        $this->clearCacheForDate($transaction->transaction_date);

        return $transaction->load(
            'category:id,name,type'
        );
    }

    /**
     * Get single transaction.
     */
    public function find(Transaction $transaction): Transaction
    {
        return $transaction->load(
            'category:id,name,type'
        );
    }

    /**
     * Update transaction.
     */
    public function update(
        Transaction $transaction,
        array $data
    ): Transaction {
        $oldDate = $transaction->transaction_date;

        $transaction->category_id = $data['category_id'];
        $transaction->type = $data['type'];
        $transaction->amount = $data['amount'];
        $transaction->transaction_date = $data['transaction_date'];
        $transaction->description = $data['description'] ?? null;
        $transaction->payment_mode = $data['payment_mode'];
        $transaction->tags = $data['tags'] ?? null;

        // Update encrypted notes
        if (array_key_exists('notes', $data)) {

            if (!empty($data['notes'])) {
                $transaction->encrypted_notes =
                    Crypt::encryptString($data['notes']);
            } else {
                $transaction->encrypted_notes = null;
            }
        }

        $transaction->save();

        $this->clearCacheForDate($oldDate);
        $this->clearCacheForDate($transaction->transaction_date);

        return $transaction->fresh(
            'category:id,name,type'
        );
    }

    /**
     * Delete transaction.
     */
    public function delete(Transaction $transaction): void
    {
        $date = $transaction->transaction_date;

        $transaction->delete();

        $this->clearCacheForDate($date);
    }

    /**
     * Clear transaction, dashboard and statistics cache for the given date's month.
     */
    private function clearCacheForDate($date): void
    {
        $userId = auth()->id();
        $parsed = Carbon::parse($date);
        $year = $parsed->year;
        $month = $parsed->month;

        Cache::forget("user:{$userId}:transactions");
        Cache::forget("user:{$userId}:dashboard:{$year}:{$month}");
        Cache::forget("user:{$userId}:statistics:{$year}:{$month}");
    }
}

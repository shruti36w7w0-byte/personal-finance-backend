<?php
namespace App\Http\Controllers;
use App\Http\Requests\TransactionRequest;
use App\Http\Resources\TransactionResource;
use App\Models\Transaction;
use App\Services\TransactionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    public function __construct(
        private TransactionService $transactionService
    ) {
    }

    /**
     * GET /api/transactions
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $filters = $request->only([
                'type',
                'category_id',
                'payment_mode',
                'min_amount',
                'max_amount',
                'from_date',
                'to_date',
                'keyword',
                'per_page',
            ]);

            $transactions = $this->transactionService
                ->getTransactions($filters);

            return response()->json([
                'success' => true,
                'message' => 'Transactions fetched successfully.',
                'data' => TransactionResource::collection($transactions),
                'pagination' => [
                    'current_page' => $transactions->currentPage(),
                    'last_page' => $transactions->lastPage(),
                    'per_page' => $transactions->perPage(),
                    'total' => $transactions->total(),
                ],
            ]);

        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Unable to fetch transactions.',
            ], 500);
        }
    }

    /**
     * POST /api/transactions
     */
    public function store(TransactionRequest $request): JsonResponse
    {
        try {
            $transaction = $this->transactionService->create(
                $request->validated()
            );

            return response()->json([
                'success' => true,
                'message' => 'Transaction created successfully.',
                'data' => new TransactionResource($transaction),
            ], 201);

        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Unable to create transaction.',
            ], 500);
        }
    }

    /**
     * GET /api/transactions/{transaction}
     */
    public function show(Transaction $transaction): JsonResponse
    {
        $this->authorize('view', $transaction);

        try {
            $transaction = $this->transactionService
                ->find($transaction);

            return response()->json([
                'success' => true,
                'message' => 'Transaction fetched successfully.',
                'data' => new TransactionResource($transaction),
            ]);

        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Unable to fetch transaction.',
            ], 500);
        }
    }

    /**
     * PUT /api/transactions/{transaction}
     */
    public function update(
        TransactionRequest $request,
        Transaction $transaction
    ): JsonResponse {
        $this->authorize('update', $transaction);

        try {
            $transaction = $this->transactionService->update(
                $transaction,
                $request->validated()
            );

            return response()->json([
                'success' => true,
                'message' => 'Transaction updated successfully.',
                'data' => new TransactionResource($transaction),
            ]);

        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Unable to update transaction.',
            ], 500);
        }
    }

    /**
     * DELETE /api/transactions/{transaction}
     */
    public function destroy(Transaction $transaction): JsonResponse
    {
        $this->authorize('delete', $transaction);

        try {
            $this->transactionService->delete($transaction);

            return response()->json([
                'success' => true,
                'message' => 'Transaction deleted successfully.',
            ]);

        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Unable to delete transaction.',
            ], 500);
        }
    }
}
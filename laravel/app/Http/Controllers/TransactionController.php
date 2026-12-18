<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTransactionRequest;
use App\Http\Requests\TransactionIndexRequest;
use App\Http\Requests\UpdateTransactionRequest;
use App\Http\Resources\TransactionResource;
use App\Models\Transaction;
use App\Services\TransactionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    public function __construct(
        private readonly TransactionService $transactionService
    ) {}

    public function index(TransactionIndexRequest $request): JsonResponse
    {
        $transactions = $this->transactionService->listForUser(
            $request->user(),
            $request->validated()
        );

        return TransactionResource::collection($transactions)->response();
    }

    public function store(StoreTransactionRequest $request): JsonResponse
    {
        $transaction = $this->transactionService->createForUser(
            $request->user(),
            $request->validated()
        );

        return response()->json([
            'message' => 'Transaction created successfully.',
            'data' => new TransactionResource($transaction),
        ], 201);
    }

    public function show(Request $request, Transaction $transaction): JsonResponse
    {
        $transaction = $this->transactionService->getForUser($request->user(), $transaction);

        return response()->json([
            'data' => new TransactionResource($transaction),
        ]);
    }

    public function update(UpdateTransactionRequest $request, Transaction $transaction): JsonResponse
    {
        $transaction = $this->transactionService->update($transaction, $request->validated());

        return response()->json([
            'message' => 'Transaction updated successfully.',
            'data' => new TransactionResource($transaction),
        ]);
    }

    public function destroy(Request $request, Transaction $transaction): JsonResponse
    {
        $this->transactionService->deleteForUser($request->user(), $transaction);

        return response()->json([
            'message' => 'Transaction deleted successfully.',
        ]);
    }
}

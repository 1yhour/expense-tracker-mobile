<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class TransactionService
{
    public function listForUser(User $user, array $filters = []): LengthAwarePaginator
    {
        return Transaction::forUser($user->id)
            ->with('category')
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->search($search))
            ->when($filters['type'] ?? null, fn ($query, $type) => $query->ofType($type))
            ->when($filters['category_id'] ?? null, fn ($query, $categoryId) => $query->where('category_id', $categoryId))
            ->inDateRange($filters['date_from'] ?? null, $filters['date_to'] ?? null)
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate((int) ($filters['per_page'] ?? 20))
            ->withQueryString();
    }

    public function createForUser(User $user, array $data): Transaction
    {
        return $user->transactions()
            ->create($data)
            ->load('category');
    }

    public function getForUser(User $user, Transaction $transaction): Transaction
    {
        abort_if(
            $transaction->user_id !== $user->id,
            403,
            'Unauthorized access to this transaction.'
        );

        return $transaction->load('category');
    }

    public function update(Transaction $transaction, array $data): Transaction
    {
        $transaction->update($data);

        return $transaction->load('category');
    }

    public function deleteForUser(User $user, Transaction $transaction): void
    {
        abort_if(
            $transaction->user_id !== $user->id,
            403,
            'Unauthorized access to this transaction.'
        );

        $transaction->delete();
    }
}

<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class TransactionService
{
    public function listForUser(User $user): Collection
    {
        return Transaction::forUser($user->id)
            ->with('category')
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->get();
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
